<?php
/**
 * Offline NDCDB lots for a bounding box (GeoServer WFS → GeoJSON).
 */
require __DIR__ . '/_bootstrap.php';
require_auth();

$south = isset($_GET['south']) ? (float)$_GET['south'] : null;
$west = isset($_GET['west']) ? (float)$_GET['west'] : null;
$north = isset($_GET['north']) ? (float)$_GET['north'] : null;
$east = isset($_GET['east']) ? (float)$_GET['east'] : null;
$limit = min(4000, max(50, (int)($_GET['limit'] ?? 3000)));

if ($south === null || $west === null || $north === null || $east === null) {
    json_out(['ok' => false, 'error' => 'bbox diperlukan'], 422);
}
if ($south >= $north || $west >= $east) {
    json_out(['ok' => false, 'error' => 'bbox tidak sah'], 422);
}

$padLat = ($north - $south) * 0.08;
$padLng = ($east - $west) * 0.08;
$south -= $padLat;
$north += $padLat;
$west -= $padLng;
$east += $padLng;

$wms = (string)(cfg()['geoserver_wms'] ?? 'http://127.0.0.1/geoserver/MDBG/wms');
$ows = preg_replace('#/wms/?$#i', '/ows', $wms) ?: 'http://127.0.0.1/geoserver/MDBG/ows';
$ows = str_replace('175.139.242.50', '127.0.0.1', $ows);
$layer = cfg()['wms_layers']['lot_ndcdb'] ?? 'MDBG:LOT_NDCDB_MDBG';

$url = $ows
    . '?service=WFS&version=1.1.0&request=GetFeature'
    . '&typeName=' . rawurlencode($layer)
    . '&outputFormat=' . rawurlencode('application/json')
    . '&srsName=EPSG:4326'
    . '&bbox=' . rawurlencode($west . ',' . $south . ',' . $east . ',' . $north . ',EPSG:4326')
    . '&maxFeatures=' . $limit;

$ctx = stream_context_create([
    'http' => ['timeout' => 45, 'ignore_errors' => true],
    'ssl' => ['verify_peer' => false, 'verify_peer_name' => false],
]);
$raw = @file_get_contents($url, false, $ctx);
if ($raw === false) {
    json_out(['ok' => false, 'error' => 'Gagal muat lot NDCDB', 'geojson' => null], 502);
}

$decoded = json_decode($raw, true);
if (!is_array($decoded) || ($decoded['type'] ?? '') !== 'FeatureCollection') {
    json_out(['ok' => false, 'error' => 'GeoJSON NDCDB tidak sah', 'geojson' => null], 502);
}

$slim = [
    'type' => 'FeatureCollection',
    'features' => [],
];
foreach ($decoded['features'] ?? [] as $feat) {
    if (!is_array($feat)) {
        continue;
    }
    $props = $feat['properties'] ?? [];
    $slim['features'][] = [
        'type' => 'Feature',
        'geometry' => $feat['geometry'] ?? null,
        'properties' => [
            'LOT' => $props['LOT'] ?? null,
            'UPI' => $props['UPI'] ?? null,
        ],
    ];
}

json_out([
    'ok' => true,
    'count' => count($slim['features']),
    'bounds' => compact('south', 'west', 'north', 'east'),
    'geojson' => $slim,
]);

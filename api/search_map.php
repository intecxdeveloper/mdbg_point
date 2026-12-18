<?php
/**
 * Map search: taman / kawasan, jalan, GIS accounts, plus OSM places.
 */
require __DIR__ . '/_bootstrap.php';
require_auth();

$module = ($_GET['module'] ?? 'taksiran') === 'license' ? 'license' : 'taksiran';
$q = trim((string)($_GET['q'] ?? ''));
if (mb_strlen($q) < 2) {
    json_out(['ok' => true, 'results' => []]);
}

$pdo = db();
$like = '%' . $q . '%';
$isAccountish = (bool)preg_match('/[0-9]{3,}/', $q);
$results = [];
$seen = [];

$push = static function (array $item) use (&$results, &$seen): void {
    $lat = isset($item['lat']) ? (float)$item['lat'] : 0;
    $lng = isset($item['lng']) ? (float)$item['lng'] : 0;
    if ($lat === 0.0 && $lng === 0.0) {
        return;
    }
    if ($lat < 0.5 || $lat > 8 || $lng < 99 || $lng > 105) {
        return;
    }
    $key = ($item['kind'] ?? '') . '|' . mb_strtolower((string)($item['title'] ?? '')) . '|' . round($lat, 5) . '|' . round($lng, 5);
    if (isset($seen[$key])) {
        return;
    }
    $seen[$key] = true;
    $item['lat'] = $lat;
    $item['lng'] = $lng;
    $results[] = $item;
};

$coordSql = "lat IS NOT NULL AND long IS NOT NULL
    AND lat::text ~ '^-?[0-9]+(\\.[0-9]+)?$'
    AND long::text ~ '^-?[0-9]+(\\.[0-9]+)?$'";

try {
    if ($module === 'license') {
        $stmt = $pdo->prepare(
            "SELECT TRIM(COALESCE(NULLIF(TRIM(lok_syrkt), ''), NULLIF(TRIM(kwsn_syrkt), ''), 'LAIN-LAIN')) AS title,
                    COUNT(*) AS total,
                    AVG(lat::double precision) AS lat,
                    AVG(long::double precision) AS lng,
                    MIN(lat::double precision) AS south,
                    MIN(long::double precision) AS west,
                    MAX(lat::double precision) AS north,
                    MAX(long::double precision) AS east
             FROM lesen.pelesenan_shp
             WHERE $coordSql
               AND (lok_syrkt ILIKE :like OR kwsn_syrkt ILIKE :like)
             GROUP BY 1
             ORDER BY total DESC
             LIMIT 8"
        );
        $stmt->execute(['like' => $like]);
        foreach ($stmt->fetchAll() as $row) {
            $push([
                'kind' => 'taman',
                'title' => $row['title'],
                'subtitle' => ((int)$row['total']) . ' titik GIS',
                'lat' => $row['lat'],
                'lng' => $row['lng'],
                'zoom' => 16,
                'bounds' => [
                    'south' => (float)$row['south'],
                    'west' => (float)$row['west'],
                    'north' => (float)$row['north'],
                    'east' => (float)$row['east'],
                ],
            ]);
        }

        $stmt = $pdo->prepare(
            "SELECT no_akaun, nam_syrkt AS nama, almt_syrkt AS alamat, kwsn_syrkt AS kawasan,
                    lat::double precision AS lat, long::double precision AS lng
             FROM lesen.pelesenan_shp
             WHERE $coordSql
               AND (no_akaun ILIKE :like OR nam_syrkt ILIKE :like OR almt_syrkt ILIKE :like
                    OR lok_syrkt ILIKE :like OR kwsn_syrkt ILIKE :like)
             ORDER BY no_akaun
             LIMIT 10"
        );
        $stmt->execute(['like' => $like]);
        foreach ($stmt->fetchAll() as $row) {
            $push([
                'kind' => 'akaun',
                'title' => $row['no_akaun'],
                'subtitle' => trim(($row['nama'] ?: '-') . ' · ' . ($row['alamat'] ?: ($row['kawasan'] ?: '-'))),
                'lat' => $row['lat'],
                'lng' => $row['lng'],
                'zoom' => 18,
                'no_akaun' => $row['no_akaun'],
            ]);
        }
    } else {
        $stmt = $pdo->prepare(
            "SELECT TRIM(kwsn_hrt) AS title,
                    COUNT(*) AS total,
                    AVG(lat::double precision) AS lat,
                    AVG(long::double precision) AS lng,
                    MIN(lat::double precision) AS south,
                    MIN(long::double precision) AS west,
                    MAX(lat::double precision) AS north,
                    MAX(long::double precision) AS east
             FROM assessment.penilaian_shp
             WHERE $coordSql
               AND kwsn_hrt IS NOT NULL AND TRIM(kwsn_hrt) <> ''
               AND kwsn_hrt ILIKE :like
             GROUP BY 1
             ORDER BY total DESC
             LIMIT 8"
        );
        $stmt->execute(['like' => $like]);
        foreach ($stmt->fetchAll() as $row) {
            $push([
                'kind' => 'taman',
                'title' => $row['title'],
                'subtitle' => ((int)$row['total']) . ' titik GIS',
                'lat' => $row['lat'],
                'lng' => $row['lng'],
                'zoom' => 16,
                'bounds' => [
                    'south' => (float)$row['south'],
                    'west' => (float)$row['west'],
                    'north' => (float)$row['north'],
                    'east' => (float)$row['east'],
                ],
            ]);
        }

        $stmt = $pdo->prepare(
            "SELECT TRIM(jln_hrt) AS title,
                    COUNT(*) AS total,
                    AVG(lat::double precision) AS lat,
                    AVG(long::double precision) AS lng,
                    MIN(lat::double precision) AS south,
                    MIN(long::double precision) AS west,
                    MAX(lat::double precision) AS north,
                    MAX(long::double precision) AS east
             FROM assessment.penilaian_shp
             WHERE $coordSql
               AND jln_hrt IS NOT NULL AND TRIM(jln_hrt) <> ''
               AND jln_hrt ILIKE :like
             GROUP BY 1
             ORDER BY total DESC
             LIMIT 6"
        );
        $stmt->execute(['like' => $like]);
        foreach ($stmt->fetchAll() as $row) {
            $push([
                'kind' => 'jalan',
                'title' => $row['title'],
                'subtitle' => ((int)$row['total']) . ' alamat GIS',
                'lat' => $row['lat'],
                'lng' => $row['lng'],
                'zoom' => 17,
                'bounds' => [
                    'south' => (float)$row['south'],
                    'west' => (float)$row['west'],
                    'north' => (float)$row['north'],
                    'east' => (float)$row['east'],
                ],
            ]);
        }

        $stmt = $pdo->prepare(
            "SELECT no_akaun, nam_pmlk AS nama,
                    CONCAT_WS(', ', NULLIF(almt_hrt,''), NULLIF(jln_hrt,''), NULLIF(kwsn_hrt,'')) AS alamat,
                    lat::double precision AS lat, long::double precision AS lng
             FROM assessment.penilaian_shp
             WHERE $coordSql
               AND (no_akaun ILIKE :like OR nam_pmlk ILIKE :like OR almt_hrt ILIKE :like
                    OR jln_hrt ILIKE :like OR kwsn_hrt ILIKE :like)
             ORDER BY no_akaun
             LIMIT 10"
        );
        $stmt->execute(['like' => $like]);
        foreach ($stmt->fetchAll() as $row) {
            $nama = ($row['nama'] && strtoupper((string)$row['nama']) !== 'NULL') ? $row['nama'] : '-';
            $push([
                'kind' => 'akaun',
                'title' => $row['no_akaun'],
                'subtitle' => trim($nama . ' · ' . ($row['alamat'] ?: '-')),
                'lat' => $row['lat'],
                'lng' => $row['lng'],
                'zoom' => 18,
                'no_akaun' => $row['no_akaun'],
            ]);
        }
    }
} catch (Throwable $e) {
    json_out(['ok' => false, 'error' => 'Gagal carian peta', 'results' => []], 500);
}

$needPlaces = !$isAccountish && count(array_filter($results, static fn ($r) => ($r['kind'] ?? '') !== 'akaun')) < 3;
if ($needPlaces) {
    foreach (nominatim_places($q) as $place) {
        $push($place);
    }
}

json_out(['ok' => true, 'results' => array_slice($results, 0, 20)]);

function nominatim_places(string $q): array
{
    $params = http_build_query([
        'format' => 'jsonv2',
        'limit' => 5,
        'q' => $q . ', Perak, Malaysia',
        'countrycodes' => 'my',
        'viewbox' => '100.55,4.05,101.55,4.95',
        'bounded' => 0,
        'addressdetails' => 0,
    ]);
    $ctx = stream_context_create([
        'http' => [
            'timeout' => 6,
            'header' => "User-Agent: MDBG-Point/1.0 (field PWA)\r\nAccept: application/json\r\n",
            'ignore_errors' => true,
        ],
        'ssl' => ['verify_peer' => false, 'verify_peer_name' => false],
    ]);
    $raw = @file_get_contents('https://nominatim.openstreetmap.org/search?' . $params, false, $ctx);
    if ($raw === false) {
        return [];
    }
    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) {
        return [];
    }
    $out = [];
    foreach ($decoded as $row) {
        if (empty($row['lat']) || empty($row['lon'])) {
            continue;
        }
        $bbox = $row['boundingbox'] ?? null;
        $item = [
            'kind' => 'tempat',
            'title' => $row['display_name'] ?? $q,
            'subtitle' => $row['type'] ?? 'OSM',
            'lat' => (float)$row['lat'],
            'lng' => (float)$row['lon'],
            'zoom' => 16,
        ];
        if (is_array($bbox) && count($bbox) >= 4) {
            $item['bounds'] = [
                'south' => (float)$bbox[0],
                'north' => (float)$bbox[1],
                'west' => (float)$bbox[2],
                'east' => (float)$bbox[3],
            ];
        }
        $out[] = $item;
    }
    return $out;
}

<?php
require __DIR__ . '/_bootstrap.php';
require_auth();

$module = ($_GET['module'] ?? 'taksiran') === 'license' ? 'license' : 'taksiran';
$lat = isset($_GET['lat']) ? (float)$_GET['lat'] : null;
$lng = isset($_GET['lng']) ? (float)$_GET['lng'] : null;
$radius = min(2000, max(50, (int)($_GET['radius'] ?? 500)));
$exclude = trim((string)($_GET['exclude'] ?? ''));

if ($lat === null || $lng === null) {
    json_out(['ok' => false, 'error' => 'lat/lng diperlukan'], 422);
}

$pdo = db();
$table = $module === 'license' ? 'lesen.pelesenan_shp' : 'assessment.penilaian_shp';
$nameCol = $module === 'license' ? 'nam_syrkt' : 'nam_pmlk';

$sql = "SELECT no_akaun, {$nameCol} AS nama, lat::float AS lat, long::float AS lng,
               ST_Distance(geom::geography, ST_SetSRID(ST_MakePoint(:lng, :lat), 4326)::geography) AS meters
        FROM {$table}
        WHERE geom IS NOT NULL
          AND ST_DWithin(geom::geography, ST_SetSRID(ST_MakePoint(:lng, :lat), 4326)::geography, :radius)
        ORDER BY meters
        LIMIT 80";
$stmt = $pdo->prepare($sql);
$stmt->execute([
    'lng' => $lng,
    'lat' => $lat,
    'radius' => $radius,
]);

$exDigits = $exclude !== '' ? normalize_akaun_digits($exclude) : null;
$points = [];
foreach ($stmt->fetchAll() as $row) {
    if ($exDigits && normalize_akaun_digits((string)$row['no_akaun']) === $exDigits) {
        continue;
    }
    $points[] = [
        'no_akaun' => $row['no_akaun'],
        'nama' => $row['nama'] ?: '-',
        'lat' => (float)$row['lat'],
        'lng' => (float)$row['lng'],
        'meters' => round((float)$row['meters']),
    ];
}

json_out(['ok' => true, 'module' => $module, 'radius' => $radius, 'points' => $points]);

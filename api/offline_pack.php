<?php
require __DIR__ . '/_bootstrap.php';
require_auth();

$module = ($_GET['module'] ?? 'taksiran') === 'license' ? 'license' : 'taksiran';
$area = trim((string)($_GET['area'] ?? ''));
if ($area === '') {
    json_out(['ok' => false, 'error' => 'area diperlukan'], 422);
}

$pdo = db();
$pack = [
    'module' => $module,
    'area' => $area,
    'generated_at' => date('c'),
    'accounts' => [],
    'bounds' => null,
];

if ($module === 'license') {
    $stmt = $pdo->prepare(
        "SELECT no_akaun, nam_syrkt AS nama, almt_syrkt AS alamat, kwsn_syrkt AS kawasan, lok_syrkt,
                lat, long, gambar_1
         FROM lesen.pelesenan_shp
         WHERE lok_syrkt ILIKE :a OR kwsn_syrkt ILIKE :a
         ORDER BY no_akaun
         LIMIT 5000"
    );
    $stmt->execute(['a' => '%' . $area . '%']);
    $rows = $stmt->fetchAll();
} else {
    $stmt = $pdo->prepare(
        "SELECT no_akaun, nam_pmlk AS nama,
                CONCAT_WS(', ', NULLIF(almt_hrt,''), NULLIF(jln_hrt,''), NULLIF(kwsn_hrt,'')) AS alamat,
                kwsn_hrt AS kawasan, lat, long, gambar_1
         FROM assessment.penilaian_shp
         WHERE kwsn_hrt ILIKE :a
         ORDER BY no_akaun
         LIMIT 5000"
    );
    $stmt->execute(['a' => '%' . $area . '%']);
    $rows = $stmt->fetchAll();
}

$minLat = $minLng = $maxLat = $maxLng = null;
foreach ($rows as $row) {
    $item = [
        'no_akaun' => $row['no_akaun'],
        'nama' => ($row['nama'] && strtoupper((string)$row['nama']) !== 'NULL') ? $row['nama'] : '-',
        'alamat' => $row['alamat'] ?: '-',
        'kawasan' => $row['kawasan'] ?? $area,
        'lat' => $row['lat'] !== null ? (float)$row['lat'] : null,
        'long' => $row['long'] !== null ? (float)$row['long'] : null,
        'already_pointed' => true,
        'source' => 'gis',
        'gambar_1' => $row['gambar_1'] ?? null,
        'digits' => normalize_akaun_digits((string)$row['no_akaun']),
    ];

    $pack['accounts'][] = $item;
    if ($item['lat'] !== null && $item['long'] !== null) {
        $minLat = $minLat === null ? $item['lat'] : min($minLat, $item['lat']);
        $maxLat = $maxLat === null ? $item['lat'] : max($maxLat, $item['lat']);
        $minLng = $minLng === null ? $item['long'] : min($minLng, $item['long']);
        $maxLng = $maxLng === null ? $item['long'] : max($maxLng, $item['long']);
    }
}

// Also include ePBT-only candidates? Too heavy for full kampung dump.
// Provide GIS pointed set + allow online search for new accounts.

if ($minLat !== null) {
    $pack['bounds'] = [
        'south' => $minLat,
        'west' => $minLng,
        'north' => $maxLat,
        'east' => $maxLng,
    ];
}

$pack['count'] = count($pack['accounts']);
json_out(['ok' => true, 'pack' => $pack]);

<?php
require __DIR__ . '/_bootstrap.php';
require_auth();

$module = ($_GET['module'] ?? 'taksiran') === 'license' ? 'license' : 'taksiran';
$q = trim((string)($_GET['q'] ?? ''));
$area = trim((string)($_GET['area'] ?? ''));
$limit = min(40, max(5, (int)($_GET['limit'] ?? 20)));

if (strlen($q) < 2 && $area === '') {
    json_out(['ok' => true, 'results' => []]);
}

$pdo = db();
$byAkaun = [];

$push = static function (array $item) use (&$byAkaun): void {
    $key = normalize_akaun_digits((string)($item['no_akaun'] ?? ''));
    if ($key === '' || $key === '0') {
        return;
    }
    if (!isset($byAkaun[$key])) {
        $byAkaun[$key] = $item;
        return;
    }
    $cur = $byAkaun[$key];
    if (empty($cur['epbt']) && !empty($item['epbt'])) {
        $cur['epbt'] = $item['epbt'];
        $cur['nama'] = $item['nama'] ?: $cur['nama'];
        $cur['alamat'] = $item['alamat'] ?: $cur['alamat'];
        $cur['source'] = 'epbt';
    }
    if (!empty($item['already_pointed'])) {
        $cur['already_pointed'] = true;
        $cur['lat'] = $item['lat'] ?? $cur['lat'] ?? null;
        $cur['long'] = $item['long'] ?? $cur['long'] ?? null;
        $cur['gis_no_akaun'] = $item['gis_no_akaun'] ?? $cur['gis_no_akaun'] ?? null;
    }
    $byAkaun[$key] = $cur;
};

// 1) Live ePBT lookup — all payment statuses (B/R/T/J), not GIS "status all" only
if (preg_match('/[0-9]{3,}/', $q)) {
    $epbt = fetch_epbt($module, $q);
    if (epbt_record_ok($epbt)) {
        $exists = point_exists($module, (string)$epbt['no_akaun']);
        $push(epbt_to_result($module, $epbt, $exists));
    }
}

// 2) ePBT cached_data (covers extra matches / name search)
foreach (search_epbt_cache($module, $q, $limit) as $epbt) {
    $exists = point_exists($module, (string)$epbt['no_akaun']);
    $push(epbt_to_result($module, $epbt, $exists));
}

// 3) GIS rows — used to flag already-pointed, still shown greyed out
if ($module === 'license') {
    $sql = "SELECT no_akaun, nam_syrkt AS nama, almt_syrkt AS alamat, kwsn_syrkt AS kawasan,
                   lok_syrkt, lat, long, gambar_1
            FROM lesen.pelesenan_shp
            WHERE (:q = '' OR no_akaun ILIKE :like OR nam_syrkt ILIKE :like OR almt_syrkt ILIKE :like)
              AND (:area = '' OR lok_syrkt ILIKE :area_like OR kwsn_syrkt ILIKE :area_like)
            ORDER BY no_akaun
            LIMIT :lim";
} else {
    $sql = "SELECT no_akaun, nam_pmlk AS nama, CONCAT_WS(', ', NULLIF(almt_hrt,''), NULLIF(jln_hrt,''), NULLIF(kwsn_hrt,'')) AS alamat,
                   kwsn_hrt AS kawasan, lat, long, gambar_1
            FROM assessment.penilaian_shp
            WHERE (:q = '' OR no_akaun ILIKE :like OR nam_pmlk ILIKE :like OR almt_hrt ILIKE :like OR jln_hrt ILIKE :like)
              AND (:area = '' OR kwsn_hrt ILIKE :area_like)
            ORDER BY no_akaun
            LIMIT :lim";
}
$stmt = $pdo->prepare($sql);
$stmt->bindValue('q', $q);
$stmt->bindValue('like', '%' . $q . '%');
$stmt->bindValue('area', $area);
$stmt->bindValue('area_like', '%' . $area . '%');
$stmt->bindValue('lim', $limit, PDO::PARAM_INT);
$stmt->execute();

foreach ($stmt->fetchAll() as $row) {
    $push([
        'no_akaun' => $row['no_akaun'],
        'nama' => ($row['nama'] && strtoupper((string)$row['nama']) !== 'NULL') ? $row['nama'] : '-',
        'alamat' => $row['alamat'] ?: '-',
        'kawasan' => $row['kawasan'] ?? ($row['lok_syrkt'] ?? null),
        'lat' => $row['lat'],
        'long' => $row['long'],
        'already_pointed' => true,
        'source' => 'gis',
        'gis_no_akaun' => $row['no_akaun'],
    ]);
}

$results = array_values($byAkaun);
usort($results, static function ($a, $b) {
    $ap = !empty($a['already_pointed']);
    $bp = !empty($b['already_pointed']);
    if ($ap !== $bp) {
        return $ap ? 1 : -1;
    }
    return strnatcasecmp((string)$a['no_akaun'], (string)$b['no_akaun']);
});

json_out(['ok' => true, 'module' => $module, 'results' => array_slice($results, 0, $limit)]);

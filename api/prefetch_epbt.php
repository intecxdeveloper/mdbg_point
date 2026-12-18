<?php
require __DIR__ . '/_bootstrap.php';
require_auth();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(['ok' => false, 'error' => 'POST required'], 405);
}

$body = json_body();
$module = ($body['module'] ?? 'taksiran') === 'license' ? 'license' : 'taksiran';
$accounts = $body['accounts'] ?? [];
if (!is_array($accounts) || count($accounts) === 0) {
    json_out(['ok' => false, 'error' => 'accounts[] diperlukan'], 422);
}

$accounts = array_slice(array_values(array_unique(array_map('strval', $accounts))), 0, 80);
$out = [];
foreach ($accounts as $akaun) {
    $epbt = fetch_epbt($module, $akaun);
    if (epbt_record_ok($epbt)) {
        $exists = point_exists($module, (string)$epbt['no_akaun']);
        $out[] = [
            'no_akaun' => (string)$epbt['no_akaun'],
            'nama' => $epbt['nama_pemilik'] ?? $epbt['nama_syarikat'] ?? '-',
            'alamat' => $epbt['alamat_harta'] ?? $epbt['alamat_premis'] ?? '-',
            'already_pointed' => (bool)$exists,
            'gis_no_akaun' => $exists['no_akaun'] ?? null,
            'lat' => $exists['lat'] ?? null,
            'long' => $exists['long'] ?? null,
            'source' => 'epbt',
            'epbt' => $epbt,
            'digits' => normalize_akaun_digits((string)$epbt['no_akaun']),
        ];
    }
}

json_out(['ok' => true, 'module' => $module, 'accounts' => $out, 'count' => count($out)]);

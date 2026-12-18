<?php
require __DIR__ . '/_bootstrap.php';
require_auth();

$module = ($_GET['module'] ?? 'taksiran') === 'license' ? 'license' : 'taksiran';
$noAkaun = trim((string)($_GET['noakaun'] ?? ''));
if ($noAkaun === '') {
    json_out(['ok' => false, 'error' => 'noakaun diperlukan'], 422);
}

$epbt = fetch_epbt($module, $noAkaun);
if (!epbt_record_ok($epbt)) {
    json_out(['ok' => false, 'error' => $epbt['MESSAGE'] ?? 'Rekod tidak dijumpai', 'epbt' => $epbt], 404);
}

$exists = point_exists($module, (string)($epbt['no_akaun'] ?? $noAkaun));

json_out([
    'ok' => true,
    'module' => $module,
    'epbt' => $epbt,
    'already_pointed' => (bool)$exists,
    'existing' => $exists,
]);

<?php
require __DIR__ . '/_bootstrap.php';
require_auth();

$module = ($_GET['module'] ?? 'taksiran') === 'license' ? 'license' : 'taksiran';
$noAkaun = trim((string)($_GET['noakaun'] ?? ''));
if ($noAkaun === '') {
    json_out(['ok' => false, 'error' => 'noakaun diperlukan'], 422);
}

$row = fetch_gis_point($module, $noAkaun);
if (!$row) {
    json_out(['ok' => false, 'error' => 'Point tidak dijumpai', 'already_pointed' => false], 404);
}

json_out([
    'ok' => true,
    'already_pointed' => true,
    'module' => $module,
    'source' => 'gis',
    'point' => $row,
    'photos' => gis_photos($module, $row),
]);

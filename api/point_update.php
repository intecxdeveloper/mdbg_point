<?php
require __DIR__ . '/_bootstrap.php';
$user = require_auth();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(['ok' => false, 'error' => 'POST required'], 405);
}

$body = json_body();
$module = ($body['module'] ?? 'taksiran') === 'license' ? 'license' : 'taksiran';
$lat = isset($body['lat']) ? (float)$body['lat'] : null;
$lng = isset($body['lng']) ? (float)$body['lng'] : null;
$noAkaun = trim((string)($body['no_akaun'] ?? ''));
$fields = is_array($body['fields'] ?? null) ? $body['fields'] : [];

if ($noAkaun === '' || $lat === null || $lng === null) {
    json_out(['ok' => false, 'error' => 'no_akaun, lat dan lng diperlukan'], 422);
}

$current = fetch_gis_point($module, $noAkaun);
if (!$current) {
    json_out(['ok' => false, 'error' => 'Point tidak dijumpai untuk akaun ini'], 404);
}

$pdo = db();
$now = date('Y-m-d H:i:s');
$table = gis_table($module);
$allowed = gis_editable_columns($module);

$sql = "UPDATE {$table}
        SET lat = CAST(:lat AS numeric),
            long = CAST(:lng AS numeric),
            geom = ST_SetSRID(ST_MakePoint(CAST(:lng AS float8), CAST(:lat AS float8)), 4326),
            updt_by = :by,
            updt_date = :now";
$params = [
    'lat' => (string)$lat,
    'lng' => (string)$lng,
    'by' => $user['email'],
    'now' => $now,
    'id' => $current['id'],
];

foreach ($allowed as $col) {
    if (!array_key_exists($col, $fields) && !array_key_exists($col, $body)) {
        continue;
    }
    $raw = array_key_exists($col, $fields) ? $fields[$col] : $body[$col];
    if ($raw === null) {
        $val = null;
    } else {
        $val = trim((string)$raw);
        if ($val === '' || strtoupper($val) === 'NULL') {
            $val = null;
        }
    }
    $sql .= ", {$col} = :{$col}";
    $params[$col] = $val;

    if (($col === 'gambar_1' || $col === 'gambar_2') && $val !== ($current[$col] ?? null)) {
        $old = trim((string)($current[$col] ?? ''));
        if ($old !== '' && $old !== (string)$val) {
            unlink_gis_photo($module, $old, $col);
        }
    }
}

$sql .= ' WHERE id = :id RETURNING *';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$row = $stmt->fetch();
if (is_array($row)) {
    unset($row['geom']);
    foreach ($row as $k => $v) {
        if (is_resource($v)) {
            unset($row[$k]);
        }
    }
}

if ($module === 'taksiran') {
    try {
        $upd = $pdo->prepare('UPDATE assessment.no_akaun_list SET lat = :lat, lon = :lon WHERE no_akaun = :a');
        $upd->execute(['lat' => $lat, 'lon' => $lng, 'a' => $row['no_akaun'] ?? $noAkaun]);
    } catch (Throwable $e) {
        // ignore
    }
}

json_out([
    'ok' => true,
    'module' => $module,
    'source' => 'gis',
    'point' => $row,
    'photos' => gis_photos($module, is_array($row) ? $row : []),
]);

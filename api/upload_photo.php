<?php
require __DIR__ . '/_bootstrap.php';
require_auth();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(['ok' => false, 'error' => 'POST required'], 405);
}

$module = ($_POST['module'] ?? 'taksiran') === 'license' ? 'license' : 'taksiran';
$noAkaun = trim((string)($_POST['no_akaun'] ?? 'point'));
$slot = (($_POST['slot'] ?? 'gambar_1') === 'gambar_2') ? 'gambar_2' : 'gambar_1';
$cfg = cfg()['image_dirs'][$module];

if (empty($_FILES['photo']) || $_FILES['photo']['error'] !== UPLOAD_ERR_OK) {
    $body = json_body();
    $dataUrl = (string)($body['photo'] ?? '');
    $module = ($body['module'] ?? $module) === 'license' ? 'license' : 'taksiran';
    $noAkaun = trim((string)($body['no_akaun'] ?? $noAkaun));
    $slot = (($body['slot'] ?? $slot) === 'gambar_2') ? 'gambar_2' : 'gambar_1';
    $cfg = cfg()['image_dirs'][$module];

    if (!preg_match('#^data:image/(jpeg|jpg|png|webp);base64,#i', $dataUrl, $m)) {
        json_out(['ok' => false, 'error' => 'Gambar tidak sah'], 422);
    }
    $bin = base64_decode(preg_replace('#^data:image/\w+;base64,#', '', $dataUrl), true);
    if ($bin === false) {
        json_out(['ok' => false, 'error' => 'Gagal decode gambar'], 422);
    }
} else {
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($_FILES['photo']['tmp_name']);
    $map = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($map[$mime])) {
        json_out(['ok' => false, 'error' => 'Format gambar mesti JPG/PNG/WEBP'], 422);
    }
    $bin = file_get_contents($_FILES['photo']['tmp_name']);
}

if (function_exists('imagecreatefromstring')) {
    $im = @imagecreatefromstring($bin);
    if ($im !== false) {
        ob_start();
        imagejpeg($im, null, 86);
        $bin = ob_get_clean();
        imagedestroy($im);
    }
}

$digits = normalize_akaun_digits($noAkaun);
$dir = $cfg['public'];
if (!is_dir($dir)) {
    @mkdir($dir, 0775, true);
}
$localFallback = dirname(__DIR__) . '/uploads/' . ($module === 'license' ? 'sml' : 'sma');
if (!is_dir($localFallback)) {
    @mkdir($localFallback, 0775, true);
}

/**
 * SmartCity popup paths (do not change smartcity_new):
 *  Taksiran:  {imageURL}/sma/penilaian{gambar_1}
 *             table assessment.penilaian_shp.gambar_1 = T000009313.jpg
 *             file     /smartx_mdbg_img/sma/penilaianT000009313.jpg
 *  Lesen:     {imageURL}/sml/{gambar_1}
 *             table lesen.pelesenan_shp.gambar_1 = filename as stored
 *             file     /smartx_mdbg_img/sml/{filename}
 */
if ($module === 'taksiran') {
    $stem = 'T' . str_pad($digits, 9, '0', STR_PAD_LEFT);
    $dbName = $slot === 'gambar_2' ? $stem . '_2.jpg' : $stem . '.jpg';
    $diskName = ($cfg['prefix'] ?? 'penilaian') . $dbName;
} else {
    $dbName = 'lesen_' . $digits . ($slot === 'gambar_2' ? '_2_' : '_') . date('YmdHis') . '.jpg';
    $diskName = $dbName;
}

$written = @file_put_contents($dir . '/' . $diskName, $bin);
@file_put_contents($localFallback . '/' . $diskName, $bin);

if ($written === false && !is_file($localFallback . '/' . $diskName)) {
    json_out(['ok' => false, 'error' => 'Gagal simpan fail gambar'], 500);
}

json_out([
    'ok' => true,
    'filename' => $dbName,
    'disk' => $diskName,
    'slot' => $slot,
    'url' => photo_web_url($module, $dbName, $slot),
]);

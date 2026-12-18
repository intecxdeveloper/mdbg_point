<?php

declare(strict_types=1);

$config = require dirname(__DIR__) . '/config.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name($config['session_name']);
    session_set_cookie_params([
        'lifetime' => $config['session_lifetime'],
        'path' => $config['base_path'],
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => mdbg_point_is_https(),
    ]);
    session_start();
}

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

function cfg(): array
{
    global $config;
    return $config;
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    $c = cfg()['db'];
    $dsn = sprintf('pgsql:host=%s;port=%s;dbname=%s', $c['host'], $c['port'], $c['name']);
    $pdo = new PDO($dsn, $c['user'], $c['pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    return $pdo;
}

function json_out($data, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function json_body(): array
{
    $raw = file_get_contents('php://input');
    if (!$raw) {
        return $_POST ?: [];
    }
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
}

function require_auth(): array
{
    if (empty($_SESSION['user'])) {
        json_out(['ok' => false, 'error' => 'Sila log masuk'], 401);
    }
    return $_SESSION['user'];
}

function http_get_json(string $url): ?array
{
    $ctx = stream_context_create([
        'http' => ['timeout' => 20, 'ignore_errors' => true],
        'ssl' => ['verify_peer' => false, 'verify_peer_name' => false],
    ]);
    $raw = @file_get_contents($url, false, $ctx);
    if ($raw === false) {
        return null;
    }
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : null;
}

function normalize_akaun_digits(string $noAkaun): string
{
    $main = explode('-', $noAkaun)[0];
    $digits = preg_replace('/[^0-9]/', '', $main) ?? '';
    return ltrim($digits, '0') ?: '0';
}

function akaun_variants(string $noAkaun): array
{
    $raw = trim($noAkaun);
    $digits = normalize_akaun_digits($raw);
    $padded = str_pad($digits, 9, '0', STR_PAD_LEFT);
    $variants = array_unique(array_filter([
        $raw,
        $digits,
        'T' . $padded,
        'T' . $padded . '-00',
        'T' . str_pad($digits, 9, '0', STR_PAD_LEFT),
        str_pad($digits, 9, '0', STR_PAD_LEFT),
        '000' . $digits,
        '0000' . $digits,
    ]));
    return array_values($variants);
}

function point_exists(string $module, string $noAkaun): ?array
{
    $pdo = db();
    $digits = normalize_akaun_digits($noAkaun);
    $table = $module === 'license' ? 'lesen.pelesenan_shp' : 'assessment.penilaian_shp';
    $select = $module === 'license'
        ? 'id, no_akaun, lat, long, gambar_1, nam_syrkt, almt_syrkt, kwsn_syrkt, lok_syrkt'
        : 'id, no_akaun, lat, long, gambar_1, nam_pmlk, almt_hrt, jln_hrt, kwsn_hrt';

    // Match T000034468-08 style GIS akaun against numeric ePBT akaun
    $sql = "SELECT {$select}
            FROM {$table}
            WHERE UPPER(REPLACE(no_akaun, ' ', '')) = UPPER(REPLACE(:raw, ' ', ''))
               OR REGEXP_REPLACE(SPLIT_PART(no_akaun, '-', 1), '[^0-9]', '', 'g') ~ ('^0*' || :digits || '$')
            LIMIT 1";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['raw' => $noAkaun, 'digits' => $digits]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function gis_table(string $module): string
{
    return $module === 'license' ? 'lesen.pelesenan_shp' : 'assessment.penilaian_shp';
}

function gis_editable_columns(string $module): array
{
    if ($module === 'license') {
        return [
            'nam_syrkt', 'no_daftar', 'kete_lesen', 'lok_syrkt', 'ruj_fail',
            'almt_syrkt', 'jln_syrkt', 'kwsn_syrkt', 'dae_syrkt', 'pskd_syrkt', 'neg_syrkt',
            'nam_pmlk', 'almt_pmlk', 'jln_pmlk', 'kwsn_pmlk', 'dae_pmlk', 'pskd_pmlk', 'neg_pmlk',
            'no_tel', 'no_kp', 'kate_lsn', 'skate_lsn', 'gambar_1', 'gambar_2',
        ];
    }
    return [
        'ruj_fail', 'no_lot', 'no_hkmlk',
        'almt_hrt', 'jln_hrt', 'kwsn_hrt', 'dae_hrt', 'pskd_hrt', 'neg_hrt',
        'nam_pmlk', 'almt_pmlk', 'jln_pmlk', 'kwsn_pmlk', 'dae_pmlk', 'pskd_pmlk', 'neg_pmlk',
        'kadar', 'nilai_thn', 'catatan', 'cukai_tak', 'kate_tak', 'skate_tak',
        'gambar_1', 'gambar_2',
    ];
}

function fetch_gis_point(string $module, string $noAkaun): ?array
{
    $exists = point_exists($module, $noAkaun);
    if (!$exists) {
        return null;
    }
    $stmt = db()->prepare('SELECT * FROM ' . gis_table($module) . ' WHERE id = :id LIMIT 1');
    $stmt->execute(['id' => $exists['id']]);
    $row = $stmt->fetch();
    if (!$row) {
        return null;
    }
    unset($row['geom']);
    foreach ($row as $k => $v) {
        if (is_resource($v)) {
            unset($row[$k]);
        }
    }
    return $row;
}

function photo_web_url(string $module, ?string $filename, string $slot = 'gambar_1'): ?string
{
    $name = trim((string)$filename);
    if ($name === '' || strtoupper($name) === 'NULL') {
        return null;
    }
    $enc = rawurlencode($name);
    if ($module === 'license') {
        return '/smartx_mdbg_img/sml/' . $enc;
    }
    if ($slot === 'gambar_2' && !preg_match('/^T[0-9]/i', $name)) {
        return '/smartx_mdbg_img/sma/' . $enc;
    }
    return '/smartx_mdbg_img/sma/penilaian' . $enc;
}

function photo_disk_candidates(string $module, string $filename, string $slot = 'gambar_1'): array
{
    $cfg = cfg()['image_dirs'][$module];
    $dir = rtrim((string)$cfg['public'], '/');
    $local = dirname(__DIR__) . '/uploads/' . ($module === 'license' ? 'sml' : 'sma');
    $names = [$filename];
    if ($module !== 'license') {
        $names[] = ($cfg['prefix'] ?? 'penilaian') . $filename;
    }
    $out = [];
    foreach ([$dir, $local] as $root) {
        foreach ($names as $n) {
            $out[] = $root . '/' . $n;
        }
    }
    return $out;
}

function gis_photos(string $module, array $row): array
{
    $photos = [];
    foreach (['gambar_1', 'gambar_2'] as $slot) {
        $fn = trim((string)($row[$slot] ?? ''));
        $photos[$slot] = ($fn === '' || strtoupper($fn) === 'NULL') ? null : [
            'filename' => $fn,
            'url' => photo_web_url($module, $fn, $slot),
        ];
    }
    return $photos;
}

function unlink_gis_photo(string $module, ?string $filename, string $slot = 'gambar_1'): void
{
    $name = trim((string)$filename);
    if ($name === '') {
        return;
    }
    foreach (photo_disk_candidates($module, $name, $slot) as $path) {
        if (is_file($path)) {
            @unlink($path);
        }
    }
}

function epbt_record_ok(?array $row): bool
{
    if (!$row) {
        return false;
    }
    if (!empty($row['no_akaun'])) {
        return true;
    }
    return (string)($row['STATUS'] ?? '0') === '1';
}

function fetch_epbt_one(string $module, string $noAkaun): ?array
{
    $c = cfg();
    $url = ($module === 'license' ? $c['epbt_pelesenan'] : $c['epbt_penilaian'])
        . '?noakaun=' . rawurlencode($noAkaun);
    $data = http_get_json($url);
    if (!$data || !isset($data[0]) || !is_array($data[0])) {
        return null;
    }
    return $data[0];
}

function fetch_epbt(string $module, string $noAkaun): ?array
{
    $tried = [];
    foreach (akaun_variants($noAkaun) as $variant) {
        if (isset($tried[$variant])) {
            continue;
        }
        $tried[$variant] = true;
        $row = fetch_epbt_one($module, $variant);
        if (epbt_record_ok($row)) {
            return $row;
        }
    }
    $digits = normalize_akaun_digits($noAkaun);
    if ($digits !== '0') {
        $padded3 = str_pad($digits, strlen($digits) + 3, '0', STR_PAD_LEFT);
        $row = fetch_epbt_one($module, $padded3);
        if (epbt_record_ok($row)) {
            return $row;
        }
    }
    return isset($row) ? $row : fetch_epbt_one($module, $noAkaun);
}

function epbt_to_result(string $module, array $epbt, ?array $exists): array
{
    return [
        'no_akaun' => (string)($epbt['no_akaun'] ?? ''),
        'nama' => $epbt['nama_pemilik'] ?? $epbt['nama_syarikat'] ?? '-',
        'alamat' => $epbt['alamat_harta'] ?? $epbt['alamat_premis'] ?? '-',
        'kawasan' => null,
        'lat' => $exists['lat'] ?? null,
        'long' => $exists['long'] ?? null,
        'already_pointed' => (bool)$exists,
        'source' => 'epbt',
        'epbt' => $epbt,
        'gis_no_akaun' => $exists['no_akaun'] ?? null,
        'status_bayaran' => $epbt['status_bayaran'] ?? $epbt['status'] ?? null,
    ];
}

function epbt_like_safe(string $q): string
{
    $q = trim($q);
    $q = str_replace(["'", '%', '_', ';', '--'], '', $q);
    return mb_substr($q, 0, 80);
}

function epbt_oracle_query(string $sql): array
{
    $binary = '/var/www/html/epbtMDBG/bin/oracle_query';
    if (!is_file($binary) || !is_executable($binary)) {
        return ['ok' => false, 'error' => 'Oracle bridge missing', 'rows' => []];
    }
    $ld = '/var/www/html/epbtMDBG/lib:/opt/oracle/instantclient_23_4';
    $db = '(DESCRIPTION=(ADDRESS_LIST=(ADDRESS=(PROTOCOL=TCP)(HOST=175.139.242.49)(PORT=7238)))(CONNECT_DATA=(SID=mdbg)))';
    $cmd = 'LD_LIBRARY_PATH=' . escapeshellarg($ld)
        . ' EPBT_ORACLE_USER=system EPBT_ORACLE_PASS=manager EPBT_ORACLE_DB=' . escapeshellarg($db)
        . ' ' . escapeshellarg($binary) . ' ' . escapeshellarg($sql) . ' 2>/dev/null';
    $output = @shell_exec($cmd);
    $decoded = is_string($output) ? json_decode($output, true) : null;
    if (!is_array($decoded) || empty($decoded['ok'])) {
        return ['ok' => false, 'error' => $decoded['error'] ?? 'Oracle query failed', 'rows' => []];
    }
    return ['ok' => true, 'rows' => $decoded['rows'] ?? []];
}

function pointed_by_digits(string $module, array $akauns): array
{
    $digits = [];
    foreach ($akauns as $akaun) {
        $d = normalize_akaun_digits((string)$akaun);
        if ($d !== '' && $d !== '0') {
            $digits[$d] = true;
        }
    }
    $list = array_keys($digits);
    if (!$list) {
        return [];
    }
    $pdo = db();
    $table = $module === 'license' ? 'lesen.pelesenan_shp' : 'assessment.penilaian_shp';
    $alts = implode('|', array_map(static fn ($d) => preg_replace('/[^0-9]/', '', (string)$d), $list));
    $sql = "SELECT no_akaun, lat, long
            FROM {$table}
            WHERE REGEXP_REPLACE(SPLIT_PART(no_akaun, '-', 1), '[^0-9]', '', 'g') ~ ('^0*(' || :alts || ')$')";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['alts' => $alts]);
    $map = [];
    foreach ($stmt->fetchAll() as $row) {
        $map[normalize_akaun_digits((string)$row['no_akaun'])] = $row;
    }
    return $map;
}

function search_epbt_cache(string $module, string $q, int $limit = 20): array
{
    $dir = cfg()['epbt_cache_dir'] ?? '';
    if ($dir === '' || !is_dir($dir)) {
        return [];
    }
    $suffix = $module === 'license' ? 'get_pelesenan_epbt.json' : 'get_penilaian_epbt.json';
    $hits = [];
    $digits = preg_replace('/[^0-9]/', '', $q) ?? '';

    if (strlen($digits) >= 3) {
        $globs = array_unique([
            $dir . '/*' . $digits . '*.' . $suffix,
            $dir . '/*' . str_pad(ltrim($digits, '0') ?: '0', 9, '0', STR_PAD_LEFT) . '*.' . $suffix,
        ]);
        foreach ($globs as $pattern) {
            foreach (glob($pattern) ?: [] as $file) {
                $hits[$file] = true;
                if (count($hits) >= $limit) {
                    break 2;
                }
            }
        }
    }

    if (count($hits) < $limit && !preg_match('/^\d+$/', trim($q)) && strlen($q) >= 3) {
        $cmd = 'rg -l -i --max-count=1 --glob ' . escapeshellarg('*.' . $suffix)
            . ' ' . escapeshellarg($q) . ' ' . escapeshellarg($dir)
            . ' 2>/dev/null | head -n ' . (int)$limit;
        $listed = @shell_exec($cmd);
        if (is_string($listed) && $listed !== '') {
            foreach (preg_split('/\R+/', trim($listed)) as $file) {
                if ($file !== '' && is_file($file)) {
                    $hits[$file] = true;
                }
            }
        }
    }

    $out = [];
    foreach (array_keys($hits) as $file) {
        $decoded = json_decode((string)@file_get_contents($file), true);
        $row = is_array($decoded) ? ($decoded[0] ?? null) : null;
        if (epbt_record_ok(is_array($row) ? $row : null)) {
            $out[] = $row;
        }
    }
    return $out;
}

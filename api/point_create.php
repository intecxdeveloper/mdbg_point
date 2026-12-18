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
$photoName = trim((string)($body['gambar_1'] ?? ''));

if ($noAkaun === '' || $lat === null || $lng === null) {
    json_out(['ok' => false, 'error' => 'no_akaun, lat dan lng diperlukan'], 422);
}
if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
    json_out(['ok' => false, 'error' => 'Koordinat tidak sah'], 422);
}

$need = $module === 'license' ? 'license' : 'assessment';
if (($user['role'] ?? '') !== 'admin' && empty($user['modules'][$need])) {
    json_out(['ok' => false, 'error' => 'Tiada akses modul ini'], 403);
}

$exists = point_exists($module, $noAkaun);
if ($exists) {
    json_out([
        'ok' => false,
        'error' => 'Data sudah dipoint dalam SmartCity',
        'existing' => $exists,
        'already_pointed' => true,
    ], 409);
}

$epbt = fetch_epbt($module, $noAkaun);
if (!epbt_record_ok($epbt) && is_array($body['epbt'] ?? null)) {
    $epbt = $body['epbt'];
}
if (!epbt_record_ok($epbt)) {
    json_out(['ok' => false, 'error' => 'Rekod ePBT tidak dijumpai untuk akaun ini'], 404);
}

$pdo = db();
$now = date('Y-m-d H:i:s');
$by = $user['email'];

try {
    if ($module === 'license') {
        $gisAkaun = (string)($epbt['no_akaun'] ?? $noAkaun);
        $gid = (int)$pdo->query('SELECT COALESCE(MAX(gid),0)+1 FROM lesen.pelesenan_shp')->fetchColumn();
        $id = (int)$pdo->query('SELECT COALESCE(MAX(id),0)+1 FROM lesen.pelesenan_shp')->fetchColumn();
        $bil = (int)$pdo->query('SELECT COALESCE(MAX(bil),0)+1 FROM lesen.pelesenan_shp')->fetchColumn();

        $sql = "INSERT INTO lesen.pelesenan_shp
            (id, geom, gid, bil, remark, nam_syrkt, no_akaun, kete_lesen, lok_syrkt, ruj_fail,
             almt_syrkt, jln_syrkt, kwsn_syrkt, dae_syrkt, pskd_syrkt, neg_syrkt, nam_pmlk,
             gambar_1, lat, long, crtd_by, crtd_date, updt_by, updt_date)
            VALUES
            (:id, ST_SetSRID(ST_MakePoint(CAST(:lng AS float8), CAST(:lat AS float8)), 4326), :gid, :bil, 'Y', :nam_syrkt, :no_akaun, :kete,
             :lok, :ruj, :almt, NULL, :kwsn, NULL, NULL, 'PERAK DARUL RIDZUAN', :nam_pmlk,
             :gambar_1, CAST(:lat AS numeric), CAST(:lng AS numeric), :by, :now, :by, :now)
            RETURNING id, no_akaun, lat, long, gambar_1";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            'id' => $id,
            'lng' => (string)$lng,
            'lat' => (string)$lat,
            'gid' => $gid,
            'bil' => $bil,
            'nam_syrkt' => $epbt['nama_syarikat'] ?? $epbt['nama_pemilik'] ?? '-',
            'no_akaun' => $gisAkaun,
            'kete' => $body['kete_lesen'] ?? null,
            'lok' => $body['area'] ?? null,
            'ruj' => $epbt['ruj_fail'] ?? null,
            'almt' => $epbt['alamat_premis'] ?? null,
            'kwsn' => $body['area'] ?? null,
            'nam_pmlk' => $epbt['nama_pemilik'] ?? null,
            'gambar_1' => $photoName !== '' ? $photoName : null,
            'by' => $by,
            'now' => $now,
        ]);
        $row = $stmt->fetch();
    } else {
        $digits = normalize_akaun_digits((string)($epbt['no_akaun'] ?? $noAkaun));
        $gisAkaun = 'T' . str_pad($digits, 9, '0', STR_PAD_LEFT) . '-00';
        $gid = (int)$pdo->query('SELECT COALESCE(MAX(gid),0)+1 FROM assessment.penilaian_shp')->fetchColumn();
        $id = (int)$pdo->query('SELECT COALESCE(MAX(id),0)+1 FROM assessment.penilaian_shp')->fetchColumn();
        $bil = (string)((int)$pdo->query("SELECT COALESCE(MAX(id),0)+1 FROM assessment.penilaian_shp")->fetchColumn());

        $alamat = (string)($epbt['alamat_harta'] ?? '');
        $parts = array_map('trim', explode(',', $alamat));
        $almt = $parts[0] ?? $alamat;
        $jln = $parts[1] ?? null;
        $kwsn = $body['area'] ?? ($parts[2] ?? null);

        $sql = "INSERT INTO assessment.penilaian_shp
            (id, geom, gid, bil, no_akaun, no_akaun_l, luas_bgnn, luas_tanah, ruj_fail, no_lot, no_hkmlk,
             almt_hrt, jln_hrt, kwsn_hrt, dae_hrt, pskd_hrt, neg_hrt, nam_pmlk,
             kadar, nilai_thn, cukai_tak, gambar_1, lat, long, crtd_by, crtd_date, updt_by, updt_date, remark)
            VALUES
            (:id, ST_SetSRID(ST_MakePoint(CAST(:lng AS float8), CAST(:lat AS float8)), 4326), :gid, :bil, :no_akaun, NULL, false, false, :ruj, :lot, :hkmlk,
             :almt, :jln, :kwsn, NULL, NULL, 'PERAK DARUL RIDZUAN', :nam,
             :kadar, :nilai, :cukai, :gambar_1, CAST(:lat AS numeric), CAST(:lng AS numeric), :by, :now, :by, :now, 'Y')
            RETURNING id, no_akaun, lat, long, gambar_1";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            'id' => $id,
            'lng' => (string)$lng,
            'lat' => (string)$lat,
            'gid' => $gid,
            'bil' => $bil,
            'no_akaun' => $gisAkaun,
            'ruj' => $epbt['rujukan_fail'] ?? null,
            'lot' => $epbt['no_lot'] ?? null,
            'hkmlk' => $epbt['no_hakmilik'] ?? null,
            'almt' => $almt,
            'jln' => $jln,
            'kwsn' => $kwsn,
            'nam' => $epbt['nama_pemilik'] ?? null,
            'kadar' => $epbt['kadar'] ?? null,
            'nilai' => $epbt['nilai_tahunan'] ?? null,
            'cukai' => $epbt['cukai_taksiran1'] ?? null,
            'gambar_1' => $photoName !== '' ? $photoName : null,
            'by' => $by,
            'now' => $now,
        ]);
        $row = $stmt->fetch();
    }

    // Also sync no_akaun_list for assessment map status layers
    if ($module === 'taksiran') {
        try {
            $chk = $pdo->prepare('SELECT 1 FROM assessment.no_akaun_list WHERE no_akaun = :a LIMIT 1');
            $chk->execute(['a' => $row['no_akaun']]);
            if (!$chk->fetch()) {
                $ins = $pdo->prepare('INSERT INTO assessment.no_akaun_list (no_akaun, lat, lon) VALUES (:a, :lat, :lon)');
                $ins->execute(['a' => $row['no_akaun'], 'lat' => $lat, 'lon' => $lng]);
            }
        } catch (Throwable $e) {
            // non-fatal
        }
    }

    json_out(['ok' => true, 'point' => $row, 'module' => $module]);
} catch (Throwable $e) {
    json_out(['ok' => false, 'error' => 'Gagal simpan point: ' . $e->getMessage()], 500);
}

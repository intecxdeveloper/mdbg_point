<?php
require __DIR__ . '/_bootstrap.php';
require_auth();

$module = ($_GET['module'] ?? 'taksiran') === 'license' ? 'license' : 'taksiran';
$q = trim((string)($_GET['q'] ?? ''));
$pdo = db();

if ($module === 'license') {
    $sql = "SELECT DISTINCT COALESCE(NULLIF(TRIM(lok_syrkt), ''), NULLIF(TRIM(kwsn_syrkt), ''), 'LAIN-LAIN') AS area_name,
                   COUNT(*) AS total
            FROM lesen.pelesenan_shp
            WHERE (:q = '' OR lok_syrkt ILIKE :like OR kwsn_syrkt ILIKE :like)
            GROUP BY 1
            ORDER BY 1
            LIMIT 300";
} else {
    $sql = "SELECT DISTINCT TRIM(kwsn_hrt) AS area_name, COUNT(*) AS total
            FROM assessment.penilaian_shp
            WHERE kwsn_hrt IS NOT NULL AND TRIM(kwsn_hrt) <> ''
              AND (:q = '' OR kwsn_hrt ILIKE :like)
            GROUP BY 1
            ORDER BY 1
            LIMIT 300";
}

$stmt = $pdo->prepare($sql);
$stmt->execute(['q' => $q, 'like' => '%' . $q . '%']);
$rows = $stmt->fetchAll();

json_out(['ok' => true, 'module' => $module, 'areas' => $rows]);

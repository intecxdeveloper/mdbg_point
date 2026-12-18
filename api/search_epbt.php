<?php
/**
 * Search ALL ePBT accounts (Oracle), not only records already in SmartCity GIS.
 */
require __DIR__ . '/_bootstrap.php';
require_auth();

$module = ($_GET['module'] ?? 'taksiran') === 'license' ? 'license' : 'taksiran';
$q = epbt_like_safe((string)($_GET['q'] ?? ''));
$limit = min(40, max(5, (int)($_GET['limit'] ?? 20)));

if (mb_strlen($q) < 2) {
    json_out(['ok' => true, 'source' => 'epbt', 'results' => []]);
}

$like = mb_strtoupper($q);
$lim = (int)$limit;

if ($module === 'license') {
    $sql = "SELECT LUL_AKAUN, LUL_NAMAS, LUL_SYKT1, LOK_JNAMA, LOK_POSKD, LOK_NEGRI, PVD_PNAMA FROM (
                SELECT lv.LUL_AKAUN, lv.LUL_NAMAS, lv.LUL_SYKT1, lv.LOK_JNAMA, lv.LOK_POSKD, lv.LOK_NEGRI, lv.PVD_PNAMA
                FROM MPLN.lvnduk2 lv
                WHERE TO_CHAR(lv.LUL_AKAUN) LIKE '%{$like}%'
                   OR UPPER(lv.LUL_NAMAS) LIKE '%{$like}%'
                   OR UPPER(lv.LUL_SYKT1) LIKE '%{$like}%'
                   OR UPPER(lv.PVD_PNAMA) LIKE '%{$like}%'
                ORDER BY lv.LUL_AKAUN
            ) WHERE ROWNUM <= {$lim}";
} else {
    $sql = "SELECT PEG_AKAUN, PMK_NMBIL, ADPG1, ADPG2, ADPG3, ADPG4, PEG_RJFIL, PEG_NOLOT FROM (
                SELECT dk.PEG_AKAUN, dk.PMK_NMBIL, dk.ADPG1, dk.ADPG2, dk.ADPG3, dk.ADPG4, dk.PEG_RJFIL, dk.PEG_NOLOT
                FROM MTKN.HVNDUK2 dk
                WHERE TO_CHAR(dk.PEG_AKAUN) LIKE '%{$like}%'
                   OR UPPER(dk.PMK_NMBIL) LIKE '%{$like}%'
                   OR UPPER(dk.ADPG1) LIKE '%{$like}%'
                   OR UPPER(dk.ADPG2) LIKE '%{$like}%'
                   OR UPPER(dk.ADPG3) LIKE '%{$like}%'
                   OR UPPER(dk.ADPG4) LIKE '%{$like}%'
                ORDER BY dk.PEG_AKAUN
            ) WHERE ROWNUM <= {$lim}";
}

$oracle = epbt_oracle_query($sql);
if (!$oracle['ok']) {
    json_out(['ok' => false, 'error' => $oracle['error'] ?? 'Gagal carian ePBT', 'results' => []], 502);
}

$parsed = [];
foreach ($oracle['rows'] as $row) {
    if (!is_array($row)) {
        continue;
    }
    if ($module === 'license') {
        $akaun = (string)($row[0] ?? $row['LUL_AKAUN'] ?? '');
        $nama = (string)($row[1] ?? $row['LUL_NAMAS'] ?? $row[6] ?? $row['PVD_PNAMA'] ?? '-');
        $alamat = trim(implode(', ', array_filter([
            $row[2] ?? $row['LUL_SYKT1'] ?? null,
            $row[3] ?? $row['LOK_JNAMA'] ?? null,
            $row[4] ?? $row['LOK_POSKD'] ?? null,
            $row[5] ?? $row['LOK_NEGRI'] ?? null,
        ], static fn ($v) => $v !== null && $v !== '')));
    } else {
        $akaun = (string)($row[0] ?? $row['PEG_AKAUN'] ?? '');
        $nama = (string)($row[1] ?? $row['PMK_NMBIL'] ?? '-');
        $alamat = trim(implode(', ', array_filter([
            $row[2] ?? $row['ADPG1'] ?? null,
            $row[3] ?? $row['ADPG2'] ?? null,
            $row[4] ?? $row['ADPG3'] ?? null,
            $row[5] ?? $row['ADPG4'] ?? null,
        ], static fn ($v) => $v !== null && $v !== '')));
    }
    if ($akaun === '') {
        continue;
    }
    $parsed[] = [
        'no_akaun' => $akaun,
        'nama' => $nama !== '' ? $nama : '-',
        'alamat' => $alamat !== '' ? $alamat : '-',
        'source' => 'epbt',
    ];
}

$pointed = pointed_by_digits($module, array_column($parsed, 'no_akaun'));
$results = [];
foreach ($parsed as $item) {
    $key = normalize_akaun_digits($item['no_akaun']);
    $exists = $pointed[$key] ?? null;
    $item['already_pointed'] = (bool)$exists;
    $item['lat'] = $exists['lat'] ?? null;
    $item['long'] = $exists['long'] ?? null;
    $item['gis_no_akaun'] = $exists['no_akaun'] ?? null;
    $results[] = $item;
}

usort($results, static function ($a, $b) {
    $ap = !empty($a['already_pointed']);
    $bp = !empty($b['already_pointed']);
    if ($ap !== $bp) {
        return $ap ? 1 : -1;
    }
    return strnatcasecmp((string)$a['no_akaun'], (string)$b['no_akaun']);
});

json_out([
    'ok' => true,
    'source' => 'epbt',
    'module' => $module,
    'results' => $results,
]);

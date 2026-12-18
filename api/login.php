<?php

require __DIR__ . '/_bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(['ok' => false, 'error' => 'POST required'], 405);
}

$body = json_body();
$email = trim((string)($body['email'] ?? ''));
$password = (string)($body['password'] ?? '');

if ($email === '' || $password === '') {
    json_out(['ok' => false, 'error' => 'Emel dan kata laluan diperlukan'], 422);
}

$pdo = db();

$stmt = $pdo->prepare('SELECT email, password, first_name, last_name FROM administrator.admin_user WHERE email = :email LIMIT 1');
$stmt->execute(['email' => $email]);
$admin = $stmt->fetch();

if ($admin && password_verify($password, $admin['password'])) {
    $user = [
        'email' => $admin['email'],
        'name' => trim(($admin['first_name'] ?? '') . ' ' . ($admin['last_name'] ?? '')) ?: $admin['email'],
        'role' => 'admin',
        'modules' => ['assessment' => true, 'license' => true],
    ];
    $_SESSION['user'] = $user;
    json_out(['ok' => true, 'user' => $user]);
}

$stmt = $pdo->prepare(
    "SELECT au.email, au.password, au.first_name, au.last_name,
            m.eis, m.facility, m.license, m.assessment, m.marris, m.drone
     FROM staff.authority_user au
     LEFT JOIN staff.module m ON au.module_id = m.module_id
     WHERE au.email = :email
     LIMIT 1"
);
$stmt->execute(['email' => $email]);
$staff = $stmt->fetch();

if ($staff && password_verify($password, $staff['password'])) {
    $user = [
        'email' => $staff['email'],
        'name' => trim(($staff['first_name'] ?? '') . ' ' . ($staff['last_name'] ?? '')) ?: $staff['email'],
        'role' => 'staff',
        'modules' => [
            'assessment' => !empty($staff['assessment']),
            'license' => !empty($staff['license']),
        ],
    ];
    if (!$user['modules']['assessment'] && !$user['modules']['license']) {
        json_out(['ok' => false, 'error' => 'Tiada akses modul Assessment atau License'], 403);
    }
    $_SESSION['user'] = $user;
    json_out(['ok' => true, 'user' => $user]);
}

json_out(['ok' => false, 'error' => 'Emel atau kata laluan tidak sah'], 401);

<?php
require __DIR__ . '/_bootstrap.php';
$user = require_auth();
json_out(['ok' => true, 'user' => $user, 'online' => true]);

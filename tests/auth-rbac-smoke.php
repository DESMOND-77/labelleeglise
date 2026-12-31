<?php

declare(strict_types=1);

require dirname(__DIR__) . '/Bootstrap/init.php';

use App\Auth\AuthorizationService;

$auth = new AuthorizationService();
$admin = ['id' => 1, 'role' => 'admin', 'bacenta_id' => null];
$membre = ['id' => 55, 'role' => 'membre', 'bacenta_id' => null];
$berger = ['id' => 999, 'role' => 'berger', 'bacenta_id' => 2];

$checks = [
    'admin canManageBacenta' => $auth->canManageBacenta($admin, 1),
    'membre cannot manage bacenta' => !$auth->canManageBacenta($membre, 1),
    'berger can manage own bacenta' => $auth->canManageBacenta($berger, 2),
    'berger cannot manage other bacenta' => !$auth->canManageBacenta($berger, 1),
    'admin canManageMember' => $auth->canManageMember($admin, 55),
    'membre cannot manage member' => !$auth->canManageMember($membre, 55),
    'null user denied' => !$auth->canManageMember(null, 55),
];

$failed = [];
foreach ($checks as $label => $ok) {
    echo ($ok ? '  ✓ ' : '  ✗ ') . $label . "\n";
    if (!$ok) {
        $failed[] = $label;
    }
}

if ($failed) {
    exit(1);
}
echo "OK - RBAC smoke assertions.\n";

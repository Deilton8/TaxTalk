<?php
require __DIR__ . '/../api/newsletter/lib/bootstrap.php';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    nl_session_start();
    nl_csrf_check();
    nl_admin_logout();
}
header('Location: login.php');
exit;

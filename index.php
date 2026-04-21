<?php
require_once 'security.php';

set_security_headers();
start_secure_session();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

header('Location: advanced-dashboard.php');
exit;

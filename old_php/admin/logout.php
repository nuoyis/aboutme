<?php
require_once __DIR__ . '/_core.php';
admin_logout_user();
header('Location: login.php');
exit;
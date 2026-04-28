<?php
require_once __DIR__ . '/../../src/Auth.php';

Auth::logout();
header("Location: " . APP_URL . "/public/auth/login.php");
exit;

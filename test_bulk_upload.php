<?php
session_start();

// For testing, set user session
$_SESSION['user_id'] = 1;
$_SESSION['role'] = 'admin';
$_SESSION['username'] = 'admin';

require_once 'index.php';
?>

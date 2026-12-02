<?php
require_once __DIR__ . '/src/Security.php';
Security::startSession();

$_SESSION = [];
session_destroy();

header('Location: login.php');
exit;

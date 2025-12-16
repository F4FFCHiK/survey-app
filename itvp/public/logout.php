<?php
require_once __DIR__ . '/../core/auth.php';

logout();
header('Location: ' . path_url('login.php'));
exit;


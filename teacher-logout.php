<?php
session_start();
require_once __DIR__ . '/includes/auth_helpers.php';
clear_auth_session();
header('Location: login.php?role=teacher');
exit();

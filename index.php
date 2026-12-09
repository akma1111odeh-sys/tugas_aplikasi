<?php
require_once __DIR__ . '/config/app.php';
redirect(app_url(!empty($_SESSION['user_id']) ? '/dashboard/index.php' : '/auth/login.php'));

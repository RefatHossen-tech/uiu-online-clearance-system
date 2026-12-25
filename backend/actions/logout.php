<?php
/**
 * Sign-out endpoint. Destroys the session and bounces to the login page.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

logout_user();
header('Location: /auth/login.php');
exit;

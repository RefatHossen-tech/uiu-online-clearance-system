<?php
/**
 * Session bootstrap and route guards.
 *
 * - configures a hardened session cookie (httponly, samesite=Lax)
 * - exposes require_login() and require_role($role) for use at the top
 *   of any protected page.
 */

declare(strict_types=1);

// Configure cookie params before session_start so the first session picks them up.
if (session_status() === PHP_SESSION_NONE) {
    $secure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_name('UIU_SESSION');
    session_start();
}

/**
 * Redirect to login if the visitor is not signed in.
 * Use at the very top of any page that should require auth.
 */
function require_login(): void
{
    if (empty($_SESSION['user_id'])) {
        // Stash the originally-requested URL so we could bounce them back after login.
        $back = $_SERVER['REQUEST_URI'] ?? '';
        if ($back) {
            $_SESSION['post_login_redirect'] = $back;
        }
        header('Location: /auth/login.php');
        exit;
    }
}

/**
 * 403 if the visitor's role doesn't match.
 * Always calls require_login() first.
 */
function require_role(string $role): void
{
    require_login();
    if (($_SESSION['role'] ?? null) !== $role) {
        http_response_code(403);
        exit('403 — Forbidden. This page is for ' . htmlspecialchars($role) . 's only.');
    }
}

/**
 * 403 if the visitor's role is not in the allowed list.
 * Always calls require_login() first.
 *
 *   require_role_any(['admin', 'vc']);
 */
function require_role_any(array $roles): void
{
    require_login();
    if (!in_array($_SESSION['role'] ?? null, $roles, true)) {
        http_response_code(403);
        exit('403 — Forbidden. This page is for ' . htmlspecialchars(implode(' or ', $roles)) . ' only.');
    }
}

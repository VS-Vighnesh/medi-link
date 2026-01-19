<?php
/**
 * Authentication & Session Management
 */

require_once __DIR__ . '/config.php';

// Start secure session
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    ini_set('session.cookie_secure', 0);
    ini_set('session.cookie_samesite', 'Strict');
    session_start();
}

// Regenerate session ID
if (!isset($_SESSION['initiated'])) {
    session_regenerate_id(true);
    $_SESSION['initiated'] = true;
}

function is_logged_in() {
    return isset($_SESSION['user']) && isset($_SESSION['user']['id']);
}

function require_login() {
    if (!is_logged_in()) {
        redirect('login.html');
    }
    
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > SESSION_LIFETIME)) {
        session_unset();
        session_destroy();
        redirect('login.html?timeout=1');
    }
    
    $_SESSION['last_activity'] = time();
}

function current_user() {
    return $_SESSION['user'] ?? null;
}

function require_role($role) {
    require_login();
    $user = current_user();
    
    if (!$user || ($user['role'] ?? '') !== $role) {
        http_response_code(403);
        echo "<!DOCTYPE html>
        <html lang='en'>
        <head>
            <meta charset='UTF-8'>
            <meta name='viewport' content='width=device-width, initial-scale=1.0'>
            <title>Access Denied - Medi-Link</title>
            <style>
                * { margin: 0; padding: 0; box-sizing: border-box; }
                body {
                    font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
                    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                    min-height: 100vh;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    padding: 2rem;
                }
                .error-container {
                    background: white;
                    border-radius: 16px;
                    padding: 3rem;
                    max-width: 500px;
                    width: 100%;
                    box-shadow: 0 20px 60px rgba(0,0,0,0.3);
                    text-align: center;
                }
                .error-icon {
                    width: 80px;
                    height: 80px;
                    background: #fee2e2;
                    border-radius: 50%;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    margin: 0 auto 1.5rem;
                    font-size: 2.5rem;
                }
                h1 { color: #ef4444; margin-bottom: 1rem; }
                p { color: #6b7280; margin-bottom: 2rem; }
                .btn {
                    display: inline-block;
                    padding: 0.9rem 2rem;
                    background: #4169e1;
                    color: white;
                    text-decoration: none;
                    border-radius: 10px;
                    font-weight: 600;
                }
            </style>
        </head>
        <body>
            <div class='error-container'>
                <div class='error-icon'>🚫</div>
                <h1>Access Denied</h1>
                <p>You do not have permission to access this page.</p>
                <a href='" . url('home.php') . "' class='btn'>Go to Home</a>
            </div>
        </body>
        </html>";
        exit;
    }
}

function generate_csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf_token($token) {
    if (!isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
        return false;
    }
    return true;
}
?> 
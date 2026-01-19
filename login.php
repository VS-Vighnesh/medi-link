<?php
/**
 * FIXED Login Handler
 * Save as: login.php in ROOT (C:\xampp\htdocs\medi-link\login.php)
 */

session_start();

// Check if config exists before requiring
if (!file_exists(__DIR__ . '/config.php')) {
    die("
    <!DOCTYPE html>
    <html>
    <head><title>Error - Medi-Link</title></head>
    <body style='font-family: sans-serif; padding: 2rem; background: #fee2e2;'>
        <h1 style='color: #dc2626;'>❌ Configuration Error</h1>
        <p><strong>config.php</strong> not found in root directory!</p>
        <p>Expected location: <code>" . __DIR__ . "/config.php</code></p>
        <p><strong>Solution:</strong> Move config.php from backend/ folder to root folder</p>
    </body>
    </html>
    ");
}

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get and sanitize inputs
    $email = filter_var($_POST['email'] ?? '', FILTER_SANITIZE_EMAIL);
    $email = strtolower($email); // Normalize to lowercase
    $password = $_POST['password'] ?? '';

    // Basic validation
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email format';
    } elseif (empty($password)) {
        $error = 'Password is required';
    } else {
        try {
            // Fetch user from database
            $stmt = $pdo->prepare(
                "SELECT id, name, email, password, role 
                 FROM users 
                 WHERE email = ? 
                 LIMIT 1"
            );
            $stmt->execute([$email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user) {
                // Verify password
                if (password_verify($password, $user['password'])) {
                    // Login successful - regenerate session ID for security
                    session_regenerate_id(true);

                    // Store user data in session
                    $_SESSION['user'] = [
                        'id' => $user['id'],
                        'name' => $user['name'],
                        'email' => $user['email'],
                        'role' => $user['role']
                    ];

                    // Legacy session variables for compatibility
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['role'] = $user['role'];
                    $_SESSION['name'] = $user['name'];
                    $_SESSION['last_activity'] = time();

                    // Log successful login
                    error_log("Login successful: $email as {$user['role']}");

                    // Redirect based on role
                    switch ($user['role']) {
                        case 'admin':
                            header('Location: ' . url('admin/dashboard.php'));
                            exit;
                        case 'doctor':
                            header('Location: ' . url('doctor/dashboard.php'));
                            exit;
                        case 'patient':
                            header('Location: ' . url('patient/dashboard.php'));
                            exit;
                        default:
                            header('Location: ' . url('home.php'));
                            exit;
                    }
                } else {
                    // Password incorrect
                    error_log("Login failed - wrong password: $email");
                    $error = 'Invalid email or password';
                }
            } else {
                // User not found
                error_log("Login failed - user not found: $email");
                $error = 'Invalid email or password';
            }
        } catch (PDOException $e) {
            error_log("Login database error: " . $e->getMessage());
            $error = 'An error occurred. Please try again.';
        }
    }
}

// Display error if login failed
if (!empty($error)) {
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Error - Medi-Link</title>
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
            max-width: 600px;
            width: 100%;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            text-align: center;
            animation: slideIn 0.5s ease;
        }
        @keyframes slideIn {
            from { opacity: 0; transform: translateY(-30px); }
            to { opacity: 1; transform: translateY(0); }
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
        h1 { 
            color: #ef4444; 
            font-size: 1.8rem; 
            margin-bottom: 1rem; 
        }
        p { 
            color: #6b7280; 
            margin-bottom: 1.5rem; 
            font-size: 1.1rem; 
        }
        .btn-back {
            display: inline-block;
            padding: 0.9rem 2rem;
            background: #4169e1;
            color: white;
            text-decoration: none;
            border-radius: 10px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        .btn-back:hover {
            background: #3151c1;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(65, 105, 225, 0.4);
        }
        .hint {
            margin-top: 2rem;
            padding: 1rem;
            background: #fef3c7;
            border-radius: 8px;
            color: #92400e;
            font-size: 0.9rem;
        }
    </style>
</head>
<body>
    <div class="error-container">
        <div class="error-icon">❌</div>
        <h1>Login Failed</h1>
        <p><?= htmlspecialchars($error) ?></p>
        <a href="<?= url('login.html') ?>" class="btn-back">Back to Login</a>
        
        <div class="hint">
            <strong>💡 Tip:</strong> Make sure you're using the correct email and password.<br>
            Don't have an account? <a href="<?= url('register.html') ?>" style="color: #4169e1; font-weight: 600;">Register here</a>
        </div>
    </div>
</body>
</html>
<?php
    exit;
}
?>
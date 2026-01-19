<?php
/**
 * FIXED Registration Handler
 * Save as: register.php in ROOT (C:\xampp\htdocs\medi-link\register.php)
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

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get and sanitize inputs
    $name = trim($_POST['name'] ?? '');
    $email = filter_var($_POST['email'] ?? '', FILTER_SANITIZE_EMAIL);
    $email = strtolower($email); // Normalize to lowercase
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $phone = trim($_POST['phone'] ?? '');
    $dob = trim($_POST['dob'] ?? '');

    // CRITICAL FIX: Always set role to 'patient' for security
    $role = 'patient';

    // Validation
    if (empty($name) || strlen($name) < 2) {
        $errors[] = 'Name must be at least 2 characters';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Invalid email format';
    }

    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters';
    }

    if ($password !== $confirm_password) {
        $errors[] = 'Passwords do not match';
    }

    // Check for existing email
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);

            if ($stmt->fetch()) {
                $errors[] = 'Email already registered. Please login instead.';
            }
        } catch (PDOException $e) {
            error_log("Registration check error: " . $e->getMessage());
            $errors[] = 'An error occurred. Please try again.';
        }
    }

    // Insert new user
    if (empty($errors)) {
        try {
            // Generate secure password hash
            $password_hash = password_hash($password, PASSWORD_DEFAULT, ['cost' => 12]);

            $stmt = $pdo->prepare(
                "INSERT INTO users (name, email, password, phone, dob, role, created_at) 
                 VALUES (?, ?, ?, ?, ?, ?, NOW())"
            );

            $success = $stmt->execute([
                $name,
                $email,
                $password_hash,
                $phone ?: null,
                $dob ?: null,
                $role
            ]);

            if ($success) {
                // Log success
                error_log("New user registered: $email as $role");
                
                // Redirect to login with success message
                header('Location: ' . url('login.html?registered=1'));
                exit;
            } else {
                $errors[] = 'Registration failed. Please try again.';
            }
        } catch (PDOException $e) {
            error_log("Registration insert error: " . $e->getMessage());
            
            // Check for duplicate key error
            if ($e->getCode() == 23000) {
                $errors[] = 'Email already registered. Please login instead.';
            } else {
                $errors[] = 'An error occurred. Please try again.';
            }
        }
    }
}

// Display errors if any
if (!empty($errors)) {
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registration Error - Medi-Link</title>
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
            margin-bottom: 1.5rem; 
            text-align: center; 
        }
        .error-list {
            background: #fee2e2;
            border-left: 4px solid #ef4444;
            padding: 1.5rem;
            border-radius: 8px;
            margin-bottom: 2rem;
        }
        .error-list ul { 
            list-style: none; 
            padding: 0; 
        }
        .error-list li {
            color: #991b1b;
            padding: 0.5rem 0;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .error-list li::before {
            content: '•';
            color: #ef4444;
            font-size: 1.5rem;
        }
        .btn-back {
            display: block;
            width: 100%;
            padding: 0.9rem 2rem;
            background: #4169e1;
            color: white;
            text-decoration: none;
            border-radius: 10px;
            font-weight: 600;
            text-align: center;
            transition: all 0.3s ease;
        }
        .btn-back:hover {
            background: #3151c1;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(65, 105, 225, 0.4);
        }
    </style>
</head>
<body>
    <div class="error-container">
        <div class="error-icon">⚠️</div>
        <h1>Registration Errors</h1>
        <div class="error-list">
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?= htmlspecialchars($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
        <a href="<?= url('register.html') ?>" class="btn-back">Back to Registration</a>
    </div>
</body>
</html>
<?php
    exit;
}
?>
<?php
/**
 * CRITICAL DEBUG FILE
 * Save this as: debug.php in your project ROOT
 * Access: http://localhost/YOUR-PROJECT-FOLDER/debug.php
 */

session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Debug - Medi-Link</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Courier New', monospace;
            background: #1e293b;
            color: #f1f5f9;
            padding: 2rem;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: #0f172a;
            border-radius: 12px;
            padding: 2rem;
            border: 2px solid #334155;
        }
        h1 {
            color: #10b981;
            margin-bottom: 2rem;
            font-size: 2rem;
        }
        h2 {
            color: #3b82f6;
            margin: 2rem 0 1rem;
            font-size: 1.5rem;
            border-bottom: 2px solid #334155;
            padding-bottom: 0.5rem;
        }
        .info-block {
            background: #1e293b;
            padding: 1rem;
            border-radius: 8px;
            margin: 1rem 0;
            border-left: 4px solid #10b981;
        }
        .error-block {
            background: #450a0a;
            padding: 1rem;
            border-radius: 8px;
            margin: 1rem 0;
            border-left: 4px solid #ef4444;
        }
        .warning-block {
            background: #422006;
            padding: 1rem;
            border-radius: 8px;
            margin: 1rem 0;
            border-left: 4px solid #f59e0b;
        }
        .success {
            color: #10b981;
            font-weight: bold;
        }
        .error {
            color: #ef4444;
            font-weight: bold;
        }
        .warning {
            color: #f59e0b;
            font-weight: bold;
        }
        code {
            background: #334155;
            padding: 0.2rem 0.5rem;
            border-radius: 4px;
            color: #10b981;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 1rem 0;
        }
        th, td {
            padding: 0.8rem;
            text-align: left;
            border-bottom: 1px solid #334155;
        }
        th {
            background: #1e293b;
            color: #3b82f6;
        }
        .btn {
            display: inline-block;
            padding: 0.8rem 1.5rem;
            background: #3b82f6;
            color: white;
            text-decoration: none;
            border-radius: 6px;
            margin: 0.5rem 0.5rem 0.5rem 0;
            font-weight: bold;
        }
        .btn:hover {
            background: #2563eb;
        }
        .btn-test {
            background: #10b981;
        }
        .btn-test:hover {
            background: #059669;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔍 Medi-Link System Diagnostic</h1>

        <h2>1. Server Environment</h2>
        <div class="info-block">
            <table>
                <tr>
                    <th>Variable</th>
                    <th>Value</th>
                </tr>
                <tr>
                    <td>Document Root</td>
                    <td><code><?= $_SERVER['DOCUMENT_ROOT'] ?></code></td>
                </tr>
                <tr>
                    <td>Script Filename</td>
                    <td><code><?= $_SERVER['SCRIPT_FILENAME'] ?></code></td>
                </tr>
                <tr>
                    <td>Script Name</td>
                    <td><code><?= $_SERVER['SCRIPT_NAME'] ?></code></td>
                </tr>
                <tr>
                    <td>Request URI</td>
                    <td><code><?= $_SERVER['REQUEST_URI'] ?></code></td>
                </tr>
                <tr>
                    <td>HTTP Host</td>
                    <td><code><?= $_SERVER['HTTP_HOST'] ?></code></td>
                </tr>
                <tr>
                    <td>Server Port</td>
                    <td><code><?= $_SERVER['SERVER_PORT'] ?></code></td>
                </tr>
            </table>
        </div>

        <h2>2. Project Structure Check</h2>
        <?php
        $projectRoot = __DIR__;
        $requiredFiles = [
            'backend/config.php',
            'backend/db.php',
            'backend/auth.php',
            'backend/login.php',
            'backend/register.php',
            'backend/logout.php',
            'admin/dashboard.php',
            'doctor/dashboard.php',
            'patient/dashboard.php',
            'home.php',
            'login.html',
            'register.html',
        ];

        $allFilesExist = true;
        foreach ($requiredFiles as $file) {
            $fullPath = $projectRoot . '/' . $file;
            $exists = file_exists($fullPath);
            if (!$exists) $allFilesExist = false;
            
            $class = $exists ? 'info-block' : 'error-block';
            $status = $exists ? '<span class="success">✓ EXISTS</span>' : '<span class="error">✗ MISSING</span>';
            
            echo "<div class='$class'>";
            echo "$status <code>$file</code>";
            echo "</div>";
        }
        ?>

        <h2>3. Database Connection Test</h2>
        <?php
        if (file_exists($projectRoot . '/backend/db.php')) {
            try {
                require_once $projectRoot . '/backend/db.php';
                echo "<div class='info-block'>";
                echo "<span class='success'>✓ Database connection successful!</span><br>";
                echo "Database: <code>" . DB_NAME . "</code><br>";
                echo "Host: <code>" . DB_HOST . "</code>";
                echo "</div>";
                
                // Check tables
                $tables = ['users', 'appointments', 'medical_records', 'billing'];
                echo "<h3>Database Tables:</h3>";
                foreach ($tables as $table) {
                    try {
                        $stmt = $pdo->query("SELECT COUNT(*) as count FROM $table");
                        $count = $stmt->fetch()['count'];
                        echo "<div class='info-block'>";
                        echo "<span class='success'>✓</span> Table <code>$table</code> exists with <strong>$count</strong> records";
                        echo "</div>";
                    } catch (PDOException $e) {
                        echo "<div class='error-block'>";
                        echo "<span class='error'>✗</span> Table <code>$table</code> not found or error: " . $e->getMessage();
                        echo "</div>";
                    }
                }
            } catch (Exception $e) {
                echo "<div class='error-block'>";
                echo "<span class='error'>✗ Database connection failed:</span><br>";
                echo htmlspecialchars($e->getMessage());
                echo "</div>";
            }
        } else {
            echo "<div class='error-block'>";
            echo "<span class='error'>✗ backend/db.php not found!</span>";
            echo "</div>";
        }
        ?>

        <h2>4. URL Configuration Test</h2>
        <?php
        if (file_exists($projectRoot . '/backend/config.php')) {
            require_once $projectRoot . '/backend/config.php';
            
            echo "<div class='info-block'>";
            echo "<strong>Detected Base URL:</strong> <code>" . BASE_URL . "</code><br><br>";
            
            $testUrls = [
                'Home' => url('home.php'),
                'Login' => url('login.html'),
                'Admin Dashboard' => url('admin/dashboard.php'),
                'Doctor Dashboard' => url('doctor/dashboard.php'),
                'Patient Dashboard' => url('patient/dashboard.php'),
                'CSS Asset' => asset('css/dashboard.css'),
            ];
            
            echo "<strong>Generated URLs:</strong><br>";
            echo "<table>";
            echo "<tr><th>Page</th><th>Generated URL</th><th>Test</th></tr>";
            foreach ($testUrls as $name => $testUrl) {
                echo "<tr>";
                echo "<td>$name</td>";
                echo "<td><code>$testUrl</code></td>";
                echo "<td><a href='$testUrl' target='_blank' class='btn btn-test'>Test Link</a></td>";
                echo "</tr>";
            }
            echo "</table>";
            echo "</div>";
        } else {
            echo "<div class='error-block'>";
            echo "<span class='error'>✗ backend/config.php not found!</span>";
            echo "</div>";
        }
        ?>

        <h2>5. Session Information</h2>
        <?php
        if (isset($_SESSION['user'])) {
            echo "<div class='info-block'>";
            echo "<span class='success'>✓ User is logged in</span><br><br>";
            echo "<strong>Session Data:</strong><br>";
            echo "<pre>" . print_r($_SESSION, true) . "</pre>";
            echo "</div>";
        } else {
            echo "<div class='warning-block'>";
            echo "<span class='warning'>⚠ No user logged in (this is normal if you haven't logged in yet)</span>";
            echo "</div>";
        }
        ?>

        <h2>6. Test Password Hashes</h2>
        <?php
        if (isset($pdo)) {
            echo "<div class='info-block'>";
            echo "<strong>Checking user passwords in database:</strong><br><br>";
            
            try {
                $stmt = $pdo->query("SELECT id, name, email, role, LEFT(password, 30) as password_preview, LENGTH(password) as pass_length FROM users LIMIT 5");
                $users = $stmt->fetchAll();
                
                echo "<table>";
                echo "<tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>Password Preview</th><th>Length</th><th>Status</th></tr>";
                
                foreach ($users as $u) {
                    $isHashed = (strlen($u['pass_length']) >= 60 && strpos($u['password_preview'], '$2y$') === 0);
                    $status = $isHashed ? '<span class="success">✓ Hashed</span>' : '<span class="error">✗ Plain Text</span>';
                    
                    echo "<tr>";
                    echo "<td>{$u['id']}</td>";
                    echo "<td>{$u['name']}</td>";
                    echo "<td>{$u['email']}</td>";
                    echo "<td>{$u['role']}</td>";
                    echo "<td><code>{$u['password_preview']}...</code></td>";
                    echo "<td>{$u['pass_length']}</td>";
                    echo "<td>$status</td>";
                    echo "</tr>";
                }
                echo "</table>";
            } catch (PDOException $e) {
                echo "<span class='error'>Error: " . htmlspecialchars($e->getMessage()) . "</span>";
            }
            echo "</div>";
        }
        ?>

        <h2>7. Login Test</h2>
        <div class="warning-block">
            <strong>⚠ Test Login Credentials:</strong><br>
            <code>admin@medilink.com</code> / <code>password123</code><br>
            <code>doctor@medilink.com</code> / <code>password123</code><br>
            <code>patient@medilink.com</code> / <code>password123</code>
        </div>

        <h2>8. Action Required</h2>
        <?php
        echo "<div class='info-block'>";
        
        if (!$allFilesExist) {
            echo "<div class='error-block'>";
            echo "<strong class='error'>❌ CRITICAL: Some files are missing!</strong><br>";
            echo "Create all missing files before proceeding.";
            echo "</div>";
        }
        
        if (isset($pdo)) {
            $stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE password NOT LIKE '$2y$%'");
            $plainTextCount = $stmt->fetch()['count'];
            
            if ($plainTextCount > 0) {
                echo "<div class='error-block'>";
                echo "<strong class='error'>❌ CRITICAL: $plainTextCount user(s) have plain text passwords!</strong><br>";
                echo "Run the password fix script immediately.";
                echo "</div>";
            }
        }
        
        echo "</div>";
        ?>

        <h2>9. Quick Actions</h2>
        <a href="<?= url('login.html') ?>" class="btn">Go to Login</a>
        <a href="<?= url('register.html') ?>" class="btn">Go to Register</a>
        <a href="<?= url('home.php') ?>" class="btn">Go to Home</a>
        
        <?php if (isset($_SESSION['user'])): ?>
            <a href="<?= url('backend/logout.php') ?>" class="btn" style="background: #ef4444;">Logout</a>
            
            <?php
            $role = $_SESSION['user']['role'];
            echo "<a href='" . url("$role/dashboard.php") . "' class='btn btn-test'>Go to My Dashboard</a>";
            ?>
        <?php endif; ?>
    </div>
</body>
</html>
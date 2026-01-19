<?php
/**
 * FILE CHECKER - Save as: check_files.php in ROOT
 * Access: http://localhost/medi-link/check_files.php
 */
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>File Checker - Medi-Link</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Courier New', monospace;
            background: #0f172a;
            color: #f1f5f9;
            padding: 2rem;
        }
        .container {
            max-width: 1000px;
            margin: 0 auto;
            background: #1e293b;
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
            font-size: 1.3rem;
            border-bottom: 2px solid #334155;
            padding-bottom: 0.5rem;
        }
        .file-check {
            background: #0f172a;
            padding: 0.8rem 1rem;
            border-radius: 6px;
            margin: 0.5rem 0;
            display: flex;
            align-items: center;
            gap: 1rem;
            border-left: 4px solid transparent;
        }
        .file-check.exists {
            border-left-color: #10b981;
        }
        .file-check.missing {
            border-left-color: #ef4444;
            background: #450a0a;
        }
        .status {
            font-size: 1.5rem;
            min-width: 30px;
        }
        .file-path {
            flex: 1;
            font-family: 'Courier New', monospace;
        }
        .success { color: #10b981; }
        .error { color: #ef4444; }
        .warning { color: #f59e0b; }
        .info-box {
            background: #422006;
            padding: 1rem;
            border-radius: 8px;
            margin: 1rem 0;
            border-left: 4px solid #f59e0b;
            color: #fde68a;
        }
        .action-box {
            background: #1e3a8a;
            padding: 1.5rem;
            border-radius: 8px;
            margin: 2rem 0;
            border-left: 4px solid #3b82f6;
        }
        .action-box h3 {
            color: #60a5fa;
            margin-bottom: 1rem;
        }
        .action-box ol {
            margin-left: 1.5rem;
            line-height: 1.8;
        }
        code {
            background: #334155;
            padding: 0.2rem 0.5rem;
            border-radius: 4px;
            color: #10b981;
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
        .summary {
            background: #064e3b;
            padding: 1.5rem;
            border-radius: 8px;
            margin: 2rem 0;
            border: 2px solid #10b981;
        }
        .summary h3 {
            color: #10b981;
            font-size: 1.5rem;
            margin-bottom: 1rem;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>📁 Medi-Link File Checker</h1>
        
        <div class="info-box">
            <strong>Current Directory:</strong><br>
            <code><?= __DIR__ ?></code>
        </div>

        <h2>1. Core Configuration Files (Must be in ROOT)</h2>
        <?php
        $rootFiles = [
            'config.php' => 'Database & URL configuration',
            'db.php' => 'Database connection',
            'auth.php' => 'Authentication helpers',
            'login.php' => 'Login handler',
            'register.php' => 'Registration handler',
            'logout.php' => 'Logout handler',
        ];

        $missingFiles = [];
        foreach ($rootFiles as $file => $description) {
            $exists = file_exists(__DIR__ . '/' . $file);
            if (!$exists) $missingFiles[] = $file;
            
            $class = $exists ? 'exists' : 'missing';
            $status = $exists ? '✅' : '❌';
            
            echo "<div class='file-check $class'>";
            echo "<span class='status'>$status</span>";
            echo "<div class='file-path'>";
            echo "<strong>$file</strong><br>";
            echo "<small>$description</small>";
            echo "</div>";
            echo "</div>";
        }
        ?>

        <h2>2. HTML Pages</h2>
        <?php
        $htmlFiles = [
            'login.html' => 'Login page',
            'register.html' => 'Registration page',
            'home.php' => 'Home page',
        ];

        foreach ($htmlFiles as $file => $description) {
            $exists = file_exists(__DIR__ . '/' . $file);
            if (!$exists) $missingFiles[] = $file;
            
            $class = $exists ? 'exists' : 'missing';
            $status = $exists ? '✅' : '❌';
            
            echo "<div class='file-check $class'>";
            echo "<span class='status'>$status</span>";
            echo "<div class='file-path'>";
            echo "<strong>$file</strong><br>";
            echo "<small>$description</small>";
            echo "</div>";
            echo "</div>";
        }
        ?>

        <h2>3. Dashboard Folders</h2>
        <?php
        $folders = [
            'admin' => 'Admin dashboard folder',
            'doctor' => 'Doctor dashboard folder',
            'patient' => 'Patient dashboard folder',
        ];

        foreach ($folders as $folder => $description) {
            $exists = is_dir(__DIR__ . '/' . $folder);
            
            $class = $exists ? 'exists' : 'missing';
            $status = $exists ? '✅' : '❌';
            
            echo "<div class='file-check $class'>";
            echo "<span class='status'>$status</span>";
            echo "<div class='file-path'>";
            echo "<strong>$folder/</strong><br>";
            echo "<small>$description</small>";
            echo "</div>";
            echo "</div>";
        }
        ?>

        <h2>4. Check Backend Folder</h2>
        <?php
        $backendExists = is_dir(__DIR__ . '/backend');
        
        if ($backendExists) {
            echo "<div class='info-box'>";
            echo "<strong class='warning'>⚠️ Backend folder detected!</strong><br><br>";
            echo "Files in backend folder:<br>";
            
            $backendFiles = scandir(__DIR__ . '/backend');
            foreach ($backendFiles as $file) {
                if ($file != '.' && $file != '..' && pathinfo($file, PATHINFO_EXTENSION) == 'php') {
                    echo "<code>backend/$file</code><br>";
                }
            }
            
            echo "<br><strong>Action needed:</strong> Move these files to ROOT folder";
            echo "</div>";
        } else {
            echo "<div class='file-check exists'>";
            echo "<span class='status'>✅</span>";
            echo "<div class='file-path'>";
            echo "No backend folder (this is correct!)";
            echo "</div>";
            echo "</div>";
        }
        ?>

        <?php if (!empty($missingFiles)): ?>
            <div class="action-box">
                <h3>🔧 Action Required</h3>
                <p><strong class="error"><?= count($missingFiles) ?> file(s) missing!</strong></p>
                <br>
                <p>Missing files:</p>
                <ul>
                    <?php foreach ($missingFiles as $file): ?>
                        <li><code><?= $file ?></code></li>
                    <?php endforeach; ?>
                </ul>
                <br>
                <p><strong>To fix:</strong></p>
                <ol>
                    <li>If files are in <code>backend/</code> folder, move them to ROOT</li>
                    <li>If files don't exist, copy them from the artifacts I provided</li>
                    <li>Refresh this page to verify</li>
                </ol>
            </div>
        <?php else: ?>
            <div class="summary">
                <h3>✅ ALL FILES FOUND!</h3>
                <p>Your file structure looks good. You can now proceed with testing.</p>
            </div>
        <?php endif; ?>

        <h2>5. Quick Actions</h2>
        <a href="<?= 'http://' . $_SERVER['HTTP_HOST'] . '/medi-link/login.html' ?>" class="btn">Go to Login</a>
        <a href="<?= 'http://' . $_SERVER['HTTP_HOST'] . '/medi-link/register.html' ?>" class="btn">Go to Register</a>
        <?php if (file_exists(__DIR__ . '/test_registration.php')): ?>
            <a href="test_registration.php" class="btn">Run Full Test</a>
        <?php endif; ?>
        
        <br><br>
        <button onclick="location.reload()" class="btn" style="background: #10b981;">🔄 Refresh Check</button>
    </div>
</body>
</html>
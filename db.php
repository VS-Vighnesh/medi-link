<?php
/**
 * Database Connection - FIXED
 */

// Load config with correct path
require_once __DIR__ . '/config.php';

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $e) {
    error_log("Database connection failed: " . $e->getMessage());
    die("
    <!DOCTYPE html>
    <html>
    <head>
        <title>Database Error - Medi-Link</title>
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
            p { color: #6b7280; margin-bottom: 1.5rem; line-height: 1.6; }
            .solution-box {
                background: #fef3c7;
                padding: 1.5rem;
                border-radius: 8px;
                text-align: left;
                margin: 1.5rem 0;
            }
            .solution-box h3 {
                color: #92400e;
                margin-bottom: 1rem;
            }
            .solution-box ol {
                color: #78350f;
                margin-left: 1.5rem;
            }
            .solution-box li {
                margin: 0.5rem 0;
            }
            code {
                background: #1e293b;
                color: #10b981;
                padding: 0.2rem 0.5rem;
                border-radius: 4px;
                font-family: 'Courier New', monospace;
            }
        </style>
    </head>
    <body>
        <div class='error-container'>
            <div class='error-icon'>⚠️</div>
            <h1>Database Connection Failed</h1>
            <p>Medi-Link cannot connect to the database. This usually happens when MySQL is not running.</p>
            
            <div class='solution-box'>
                <h3>🔧 How to Fix:</h3>
                <ol>
                    <li>Open <strong>XAMPP Control Panel</strong></li>
                    <li>Click <strong>Start</strong> button next to <code>MySQL</code></li>
                    <li>Wait for MySQL to show <strong>green</strong> status</li>
                    <li>Refresh this page</li>
                </ol>
            </div>
            
            <p style='font-size: 0.9rem; color: #9ca3af;'>
                Error: " . htmlspecialchars($e->getMessage()) . "
            </p>
        </div>
    </body>
    </html>
    ");
}

// Legacy mysqli connection for compatibility
$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if (!$conn) {
    error_log("MySQLi connection failed: " . mysqli_connect_error());
    die("Database connection failed.");
}

mysqli_set_charset($conn, 'utf8mb4');
?>
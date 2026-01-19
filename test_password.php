<?php
/**
 * PASSWORD VERIFICATION TEST
 * Save as: test_password.php in ROOT
 * Access: http://localhost/medi-link/test_password.php
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';

// Test password
$test_password = 'password123';

echo "<h1>🔐 Password Verification Test</h1>";
echo "<style>
body { font-family: monospace; padding: 2rem; background: #0f172a; color: #f1f5f9; }
.success { color: #10b981; }
.error { color: #ef4444; }
.info { color: #3b82f6; }
table { border-collapse: collapse; width: 100%; margin: 2rem 0; }
th, td { border: 1px solid #334155; padding: 1rem; text-align: left; }
th { background: #1e293b; }
code { background: #1e293b; padding: 0.2rem 0.5rem; border-radius: 4px; }
</style>";

echo "<h2>Testing Password: <code>$test_password</code></h2>";

// Fetch all users
$stmt = $pdo->query("SELECT id, name, email, password, role FROM users");
$users = $stmt->fetchAll();

echo "<table>";
echo "<tr><th>User</th><th>Email</th><th>Role</th><th>Hash Length</th><th>Hash Format</th><th>Verification</th></tr>";

foreach ($users as $user) {
    $hash = $user['password'];
    $hash_length = strlen($hash);
    $hash_format = substr($hash, 0, 7);
    $is_valid_format = ($hash_length === 60 && str_starts_with($hash, '$2y$'));
    $verification = password_verify($test_password, $hash);
    
    echo "<tr>";
    echo "<td><strong>{$user['name']}</strong></td>";
    echo "<td>{$user['email']}</td>";
    echo "<td>{$user['role']}</td>";
    echo "<td class='" . ($hash_length === 60 ? 'success' : 'error') . "'>$hash_length " . ($hash_length === 60 ? '✅' : '❌') . "</td>";
    echo "<td class='" . ($is_valid_format ? 'success' : 'error') . "'>$hash_format " . ($is_valid_format ? '✅' : '❌') . "</td>";
    echo "<td class='" . ($verification ? 'success' : 'error') . "'>" . ($verification ? '✅ PASS' : '❌ FAIL') . "</td>";
    echo "</tr>";
}

echo "</table>";

// Generate new hash for testing
$new_hash = password_hash($test_password, PASSWORD_DEFAULT, ['cost' => 12]);
echo "<h2>🔄 Fresh Hash Generation Test</h2>";
echo "<p>Generated hash: <code>$new_hash</code></p>";
echo "<p>Hash length: <span class='info'>" . strlen($new_hash) . " characters</span></p>";
echo "<p>Verification: <span class='" . (password_verify($test_password, $new_hash) ? 'success' : 'error') . "'>" . 
     (password_verify($test_password, $new_hash) ? '✅ SUCCESS' : '❌ FAILED') . "</span></p>";

echo "<h2>📋 Recommendations</h2>";

$all_valid = true;
foreach ($users as $user) {
    if (strlen($user['password']) !== 60 || !password_verify($test_password, $user['password'])) {
        $all_valid = false;
        break;
    }
}

if ($all_valid) {
    echo "<p class='success'>✅ All password hashes are valid! Login should work now.</p>";
} else {
    echo "<p class='error'>❌ Some password hashes are invalid. Run this SQL to fix:</p>";
    echo "<pre style='background: #1e293b; padding: 1rem; border-radius: 8px; overflow-x: auto;'>";
    echo "UPDATE users SET password = '$new_hash' WHERE email IN ('admin@medilink.com', 'doctor@medilink.com', 'patient@medilink.com');";
    echo "</pre>";
    echo "<p class='info'>Copy the SQL above, paste it in phpMyAdmin SQL tab, and click Go.</p>";
}

echo "<hr style='margin: 2rem 0; border-color: #334155;'>";
echo "<p><a href='login.html' style='color: #3b82f6;'>→ Go to Login Page</a></p>";
?>
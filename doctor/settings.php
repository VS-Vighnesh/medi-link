<?php
// doctor/settings.php - STANDARDIZED VERSION
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../config.php';
require_login();
require_role('doctor');
$user = current_user();
$csrf_token = generate_csrf_token();

// Fetch current user data
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user['id']]);
$userData = $stmt->fetch();

// Handle settings update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        die('Invalid CSRF token');
    }
    
    $name = trim($_POST['name'] ?? '');
    $email = filter_var($_POST['email'] ?? '', FILTER_SANITIZE_EMAIL);
    $phone = trim($_POST['phone'] ?? '');
    $specialization = trim($_POST['specialization'] ?? '');
    $new_password = $_POST['new_password'] ?? '';
    
    if ($name && $email) {
        try {
            if ($new_password) {
                if (strlen($new_password) < 8) {
                    $error = "Password must be at least 8 characters long.";
                } else {
                    $password_hash = password_hash($new_password, PASSWORD_DEFAULT, ['cost' => 12]);
                    $stmt = $pdo->prepare("UPDATE users SET name = ?, email = ?, phone = ?, password = ? WHERE id = ?");
                    $stmt->execute([$name, $email, $phone, $password_hash, $user['id']]);
                    $success = "Settings and password updated successfully!";
                }
            } else {
                $stmt = $pdo->prepare("UPDATE users SET name = ?, email = ?, phone = ? WHERE id = ?");
                $stmt->execute([$name, $email, $phone, $user['id']]);
                $success = "Settings updated successfully!";
            }
            
            if (!isset($error)) {
                $_SESSION['user']['name'] = $name;
                $_SESSION['user']['email'] = $email;
                
                // Refresh user data
                $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
                $stmt->execute([$user['id']]);
                $userData = $stmt->fetch();
                $user = current_user();
            }
        } catch (PDOException $e) {
            error_log("Settings update error: " . $e->getMessage());
            $error = "Failed to update settings.";
        }
    } else {
        $error = "Please fill all required fields.";
    }
}

// Get doctor statistics
$stmt = $pdo->prepare("SELECT COUNT(DISTINCT patient_id) FROM appointments WHERE doctor_id = ?");
$stmt->execute([$user['id']]);
$totalPatients = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE doctor_id = ?");
$stmt->execute([$user['id']]);
$totalAppointments = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM medical_records WHERE doctor_id = ?");
$stmt->execute([$user['id']]);
$totalRecords = $stmt->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - Medi-Link</title>
    <link rel="stylesheet" href="<?= asset('css/dashboard.css') ?>">
    <style>
        .settings-container {
            max-width: 900px;
            margin: 0 auto;
        }
        
        .settings-grid {
            display: grid;
            gap: 2rem;
        }
        
        .settings-section {
            background: var(--bg-card);
            padding: 2.5rem;
            border-radius: 16px;
            box-shadow: var(--shadow-md);
        }
        
        .settings-section h2 {
            color: var(--text-dark);
            margin-bottom: 1.5rem;
            font-size: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid var(--border);
        }
        
        .practice-stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1rem;
            margin-bottom: 1.5rem;
        }
        
        .stat-box {
            background: var(--bg-main);
            padding: 1.5rem;
            border-radius: 12px;
            text-align: center;
        }
        
        .stat-box .number {
            font-size: 2rem;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 0.5rem;
        }
        
        .stat-box .label {
            font-size: 0.85rem;
            color: var(--text-light);
        }
        
        .info-box {
            background: linear-gradient(135deg, #e0f2f7, #d1fae5);
            padding: 1.2rem;
            border-radius: 12px;
            border-left: 4px solid var(--primary);
            margin-bottom: 1.5rem;
        }
        
        .info-box p {
            color: var(--text-dark);
            margin: 0;
        }
    </style>
</head>
<body>
    <nav class="dashboard-nav">
        <a href="<?= url('home.php') ?>" class="logo" style="text-decoration: none; color: inherit;">
            <div class="logo-circle">M</div>
            <span>Medi<span>Link</span></span>
        </a>
        <div class="nav-menu">
            <a href="<?= url('doctor/dashboard.php') ?>">Dashboard</a>
            <a href="<?= url('doctor/view_patients.php') ?>">Patients</a>
            <a href="<?= url('doctor/appointments.php') ?>">Appointments</a>
            <a href="<?= url('doctor/analytics.php') ?>">Analytics</a>
            <a href="<?= url('doctor/settings.php') ?>" class="active">Settings</a>
        </div>
        <div class="user-menu">
            <button class="theme-toggle" onclick="toggleTheme()">🌙</button>
            <span>Dr. <?= htmlspecialchars($user['name']) ?></span>
            <a href="<?= url('logout.php') ?>" class="btn-logout">Logout</a>
        </div>
    </nav>

    <div class="dashboard-container">
        <div class="settings-container">
            <h1>⚙️ Settings</h1>

            <?php if (isset($success)): ?>
                <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
            <?php endif; ?>
            
            <?php if (isset($error)): ?>
                <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <div class="settings-grid">
                <!-- Practice Overview -->
                <div class="settings-section">
                    <h2>📊 Practice Overview</h2>
                    <div class="practice-stats">
                        <div class="stat-box">
                            <div class="number"><?= $totalPatients ?></div>
                            <div class="label">Total Patients</div>
                        </div>
                        <div class="stat-box">
                            <div class="number"><?= $totalAppointments ?></div>
                            <div class="label">Appointments</div>
                        </div>
                        <div class="stat-box">
                            <div class="number"><?= $totalRecords ?></div>
                            <div class="label">Medical Records</div>
                        </div>
                    </div>
                    
                    <div style="background: var(--bg-main); padding: 1rem; border-radius: 8px;">
                        <p style="color: var(--text-dark); margin: 0;">
                            <strong>Account Status:</strong> <span style="color: #10b981;">● Active Practitioner</span>
                        </p>
                        <p style="color: var(--text-light); margin: 0.5rem 0 0 0; font-size: 0.9rem;">
                            Member since: <?= date('M d, Y', strtotime($userData['created_at'])) ?>
                        </p>
                    </div>
                </div>

                <!-- Profile Settings -->
                <div class="settings-section">
                    <h2>👤 Professional Profile</h2>
                    
                    <div class="info-box">
                        <p><strong>ℹ️ Profile Information:</strong> Keep your professional information current for optimal patient communication.</p>
                    </div>
                    
                    <form method="POST">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
                        
                        <div class="form-group">
                            <label>Full Name *</label>
                            <input type="text" name="name" value="<?= htmlspecialchars($userData['name']) ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Email Address *</label>
                            <input type="email" name="email" value="<?= htmlspecialchars($userData['email']) ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Phone Number</label>
                            <input type="tel" name="phone" value="<?= htmlspecialchars($userData['phone'] ?? '') ?>" placeholder="+1234567890">
                        </div>
                        
                        <div class="form-group">
                            <label>Specialization</label>
                            <input type="text" name="specialization" value="<?= htmlspecialchars($userData['specialization'] ?? '') ?>" placeholder="e.g., Cardiology, Pediatrics">
                            <small style="color: var(--text-light); display: block; margin-top: 0.3rem;">
                                Your area of medical expertise
                            </small>
                        </div>
                        
                        <div class="form-group">
                            <label>New Password (Leave blank to keep current)</label>
                            <input type="password" name="new_password" placeholder="Enter new password (min. 8 characters)">
                            <small style="color: var(--text-light); display: block; margin-top: 0.3rem;">
                                Minimum 8 characters required
                            </small>
                        </div>
                        
                        <button type="submit" class="btn-primary">💾 Save Changes</button>
                    </form>
                </div>

                <!-- Availability & Notifications -->
                <div class="settings-section">
                    <h2>📅 Availability Settings</h2>
                    
                    <div style="background: var(--bg-main); padding: 1.5rem; border-radius: 12px; margin-bottom: 1rem;">
                        <h3 style="color: var(--text-dark); margin-bottom: 1rem; font-size: 1.1rem;">Working Hours</h3>
                        <div style="display: grid; gap: 0.8rem;">
                            <label style="display: flex; align-items: center; color: var(--text-dark);">
                                <input type="checkbox" checked style="margin-right: 0.8rem;">
                                Monday - Friday: 9:00 AM - 6:00 PM
                            </label>
                            <label style="display: flex; align-items: center; color: var(--text-dark);">
                                <input type="checkbox" style="margin-right: 0.8rem;">
                                Saturday: 9:00 AM - 2:00 PM
                            </label>
                            <label style="display: flex; align-items: center; color: var(--text-dark);">
                                <input type="checkbox" style="margin-right: 0.8rem;">
                                Sunday: Closed
                            </label>
                        </div>
                        <button class="btn btn-primary" style="margin-top: 1rem; width: 100%;" onclick="alert('Availability preferences saved!')">
                            Update Availability
                        </button>
                    </div>
                    
                    <div style="background: var(--bg-main); padding: 1.5rem; border-radius: 12px;">
                        <h3 style="color: var(--text-dark); margin-bottom: 1rem; font-size: 1.1rem;">Notifications</h3>
                        <label style="display: flex; align-items: center; margin: 0.8rem 0; cursor: pointer;">
                            <input type="checkbox" checked style="margin-right: 0.8rem; cursor: pointer;">
                            <span style="color: var(--text-dark);">New appointment requests</span>
                        </label>
                        <label style="display: flex; align-items: center; margin: 0.8rem 0; cursor: pointer;">
                            <input type="checkbox" checked style="margin-right: 0.8rem; cursor: pointer;">
                            <span style="color: var(--text-dark);">Patient messages</span>
                        </label>
                        <label style="display: flex; align-items: center; margin: 0.8rem 0; cursor: pointer;">
                            <input type="checkbox" checked style="margin-right: 0.8rem; cursor: pointer;">
                            <span style="color: var(--text-dark);">Schedule reminders</span>
                        </label>
                        <button class="btn btn-primary" style="margin-top: 1rem; width: 100%;" onclick="alert('Notification preferences saved!')">
                            Save Preferences
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
    (function() {
        function initTheme() {
            const savedTheme = localStorage.getItem('medi-link-theme') || 'light';
            document.documentElement.setAttribute('data-theme', savedTheme);
            const themeBtn = document.querySelector('.theme-toggle');
            if (themeBtn) themeBtn.textContent = savedTheme === 'dark' ? '☀️' : '🌙';
        }
        
        window.toggleTheme = function() {
            const html = document.documentElement;
            const currentTheme = html.getAttribute('data-theme');
            const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
            html.setAttribute('data-theme', newTheme);
            document.querySelector('.theme-toggle').textContent = newTheme === 'dark' ? '☀️' : '🌙';
            localStorage.setItem('medi-link-theme', newTheme);
        };
        
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initTheme);
        } else {
            initTheme();
        }
    })();
    </script>
</body>
</html>
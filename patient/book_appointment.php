<?php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../config.php';
require_login();
require_role('patient');
$user = current_user();
$csrf_token = generate_csrf_token();

// Fetch available doctors
$stmt = $pdo->prepare("SELECT id, name, email FROM users WHERE role = 'doctor' ORDER BY name");
$stmt->execute();
$doctors = $stmt->fetchAll();

// Fetch patient's upcoming appointments
$stmt = $pdo->prepare("
    SELECT 
        a.id, a.appointment_date, a.appointment_time, a.status,
        d.name as doctor_name
    FROM appointments a
    INNER JOIN users d ON a.doctor_id = d.id
    WHERE a.patient_id = ? AND a.appointment_date >= CURDATE()
    ORDER BY a.appointment_date, a.appointment_time
");
$stmt->execute([$user['id']]);
$upcomingAppointments = $stmt->fetchAll();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        die('Invalid CSRF token');
    }
    
    $doctor_id = filter_var($_POST['doctor_id'], FILTER_VALIDATE_INT);
    $date = $_POST['date'] ?? '';
    $time = $_POST['time'] ?? '';
    $notes = trim($_POST['notes'] ?? '');
    
    if ($doctor_id && $date && $time) {
        if (strtotime($date) < strtotime('today')) {
            $error = "Cannot book appointments in the past";
        } else {
            try {
                $stmt = $pdo->prepare("INSERT INTO appointments (patient_id, doctor_id, appointment_date, appointment_time, notes, status, created_at) VALUES (?, ?, ?, ?, ?, 'pending', NOW())");
                $stmt->execute([$user['id'], $doctor_id, $date, $time, $notes]);
                
                $success = "Appointment booked successfully! Appointment ID: " . $pdo->lastInsertId();
                
                // Refresh appointments
                $stmt = $pdo->prepare("
                    SELECT 
                        a.id, a.appointment_date, a.appointment_time, a.status,
                        d.name as doctor_name
                    FROM appointments a
                    INNER JOIN users d ON a.doctor_id = d.id
                    WHERE a.patient_id = ? AND a.appointment_date >= CURDATE()
                    ORDER BY a.appointment_date, a.appointment_time
                ");
                $stmt->execute([$user['id']]);
                $upcomingAppointments = $stmt->fetchAll();
            } catch (PDOException $e) {
                error_log("Appointment booking error: " . $e->getMessage());
                $error = "Failed to book appointment. Please try again.";
            }
        }
    } else {
        $error = "Please fill all required fields";
    }
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Appointment - Medi-Link</title>
    <link rel="stylesheet" href="<?= asset('css/dashboard.css') ?>">
    <style>
        .appointment-layout {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
            align-items: start;
        }
        
        .booking-form {
            background: var(--bg-card);
            padding: 2.5rem;
            border-radius: 16px;
            box-shadow: var(--shadow-md);
            border: 1px solid var(--border);
        }
        
        .info-box {
            background: linear-gradient(135deg, #e0f2f7, #d1fae5);
            padding: 1.2rem;
            border-radius: 12px;
            margin-bottom: 1.5rem;
            border-left: 4px solid var(--primary);
        }
        
        .info-box strong {
            color: var(--primary);
            display: block;
            margin-bottom: 0.5rem;
        }
        
        .info-box ul {
            margin: 0.5rem 0 0 1.5rem;
            color: var(--text-dark);
        }
        
        .info-box li {
            margin: 0.3rem 0;
        }
        
        .upcoming-section {
            background: var(--bg-card);
            padding: 2rem;
            border-radius: 16px;
            box-shadow: var(--shadow-md);
            max-height: 600px;
            overflow-y: auto;
        }
        
        .upcoming-section h2 {
            color: var(--text-dark);
            margin-bottom: 1.5rem;
            font-size: 1.5rem;
        }
        
        .appointment-item {
            padding: 1.2rem;
            background: var(--bg-main);
            border-radius: 12px;
            margin-bottom: 1rem;
            border-left: 4px solid var(--success);
            transition: var(--transition);
        }
        
        .appointment-item:hover {
            transform: translateX(5px);
            box-shadow: var(--shadow-md);
        }
        
        .appointment-item h3 {
            color: var(--text-dark);
            margin-bottom: 0.5rem;
            font-size: 1.1rem;
        }
        
        .appointment-item p {
            color: var(--text-light);
            font-size: 0.9rem;
            margin: 0.3rem 0;
        }
        
        @media (max-width: 968px) {
            .appointment-layout {
                grid-template-columns: 1fr;
            }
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
            <a href="<?= url('patient/dashboard.php') ?>">Dashboard</a>
            <a href="<?= url('patient/book_appointment.php') ?>" class="active">Book Appointment</a>
            <a href="<?= url('patient/medical_records.php') ?>">Medical Records</a>
            <a href="<?= url('patient/billing.php') ?>">Billing</a>
            <a href="<?= url('patient/prescriptions.php') ?>">Prescriptions</a>
            <a href="<?= url('patient/settings.php') ?>">Settings</a>
        </div>
        <div class="user-menu">
            <button class="theme-toggle" onclick="toggleTheme()">🌙</button>
            <span><?= htmlspecialchars($user['name']) ?></span>
            <a href="<?= url('logout.php') ?>" class="btn-logout">Logout</a>
        </div>
    </nav>

    <div class="dashboard-container">
        <h1>📅 Book an Appointment</h1>
        
        <?php if (isset($success)): ?>
            <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        
        <div class="appointment-layout">
            <div class="booking-form">
                <h2 style="margin-bottom: 1rem; color: var(--text-dark);">Schedule New Appointment</h2>
                
                <div class="info-box">
                    <strong>ℹ️ Appointment Guidelines:</strong>
                    <ul>
                        <li>Select your preferred doctor and time slot</li>
                        <li>Appointments are subject to doctor's availability</li>
                        <li>You'll receive a confirmation once approved</li>
                    </ul>
                </div>

                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
                    
                    <div class="form-group">
                        <label>Select Doctor *</label>
                        <select name="doctor_id" required>
                            <option value="">Choose a doctor</option>
                            <?php foreach ($doctors as $doctor): ?>
                                <option value="<?= $doctor['id'] ?>">
                                    Dr. <?= htmlspecialchars($doctor['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Appointment Date *</label>
                        <input type="date" name="date" min="<?= date('Y-m-d') ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Appointment Time *</label>
                        <input type="time" name="time" min="09:00" max="18:00" required>
                        <small style="color: var(--text-light); display: block; margin-top: 0.3rem;">
                            Available hours: 9:00 AM - 6:00 PM
                        </small>
                    </div>
                    
                    <div class="form-group">
                        <label>Additional Notes (Optional)</label>
                        <textarea name="notes" rows="3" placeholder="Any specific concerns or symptoms..."></textarea>
                    </div>
                    
                    <button type="submit" class="btn-primary">Book Appointment</button>
                </form>
            </div>

            <div class="upcoming-section">
                <h2>📋 Your Upcoming Appointments</h2>
                <?php if (empty($upcomingAppointments)): ?>
                    <div style="text-align: center; padding: 3rem; color: var(--text-light);">
                        <div style="font-size: 3rem; margin-bottom: 1rem;">📅</div>
                        <p>No upcoming appointments</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($upcomingAppointments as $apt): ?>
                        <div class="appointment-item">
                            <h3>Dr. <?= htmlspecialchars($apt['doctor_name']) ?></h3>
                            <p>📅 <?= date('l, M d, Y', strtotime($apt['appointment_date'])) ?></p>
                            <p>🕐 <?= date('h:i A', strtotime($apt['appointment_time'])) ?></p>
                            <span class="badge badge-<?= $apt['status'] ?>" style="margin-top: 0.5rem;">
                                <?= ucfirst($apt['status']) ?>
                            </span>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
    function toggleTheme() {
        const html = document.documentElement;
        const themeBtn = document.querySelector('.theme-toggle');
        const currentTheme = html.getAttribute('data-theme');
        
        if (currentTheme === 'dark') {
            html.setAttribute('data-theme', 'light');
            themeBtn.textContent = '🌙';
            localStorage.setItem('theme', 'light');
        } else {
            html.setAttribute('data-theme', 'dark');
            themeBtn.textContent = '☀️';
            localStorage.setItem('theme', 'dark');
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
        const savedTheme = localStorage.getItem('theme') || 'light';
        const html = document.documentElement;
        const themeBtn = document.querySelector('.theme-toggle');
        
        html.setAttribute('data-theme', savedTheme);
        if (themeBtn) {
            themeBtn.textContent = savedTheme === 'dark' ? '☀️' : '🌙';
        }
    });
    </script>
</body>
</html>
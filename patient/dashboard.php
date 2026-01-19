<?php
// patient/dashboard.php - ENHANCED VERSION
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../auth.php';
require_login();
require_role('patient');
$user = current_user();

// Get comprehensive stats
$stmt = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE patient_id = ?");
$stmt->execute([$user['id']]);
$totalAppointments = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE patient_id = ? AND status = 'pending'");
$stmt->execute([$user['id']]);
$pendingAppointments = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM medical_records WHERE patient_id = ?");
$stmt->execute([$user['id']]);
$totalRecords = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM medical_records WHERE patient_id = ? AND medication IS NOT NULL AND medication != ''");
$stmt->execute([$user['id']]);
$totalPrescriptions = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT SUM(amount) FROM billing WHERE patient_id = ? AND payment_status = 'pending'");
$stmt->execute([$user['id']]);
$pendingBills = $stmt->fetchColumn() ?? 0;

// Get upcoming appointments
$stmt = $pdo->prepare("
    SELECT a.*, u.name as doctor_name
    FROM appointments a
    INNER JOIN users u ON a.doctor_id = u.id
    WHERE a.patient_id = ? AND a.appointment_date >= CURDATE()
    ORDER BY a.appointment_date, a.appointment_time
    LIMIT 3
");
$stmt->execute([$user['id']]);
$upcomingAppointments = $stmt->fetchAll();

// Get recent records
$stmt = $pdo->prepare("
    SELECT m.*, u.name as doctor_name
    FROM medical_records m
    LEFT JOIN users u ON m.doctor_id = u.id
    WHERE m.patient_id = ?
    ORDER BY m.created_at DESC
    LIMIT 2
");
$stmt->execute([$user['id']]);
$recentRecords = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patient Dashboard - Medi-Link</title>
    <link rel="stylesheet" href="<?= asset('css/dashboard.css') ?>">
    <style>
        .dashboard-header {
            background: linear-gradient(135deg, #4169e1, #0891b2);
            color: white;
            padding: 2.5rem;
            border-radius: 16px;
            margin-bottom: 2rem;
            box-shadow: var(--shadow-xl);
        }
        
        .dashboard-header h1 {
            font-size: 2rem;
            margin-bottom: 0.5rem;
        }
        
        .dashboard-header p {
            opacity: 0.9;
            font-size: 1.1rem;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 1.5rem;
            margin-bottom: 3rem;
        }
        
        .stat-card {
            background: var(--bg-card);
            padding: 1.8rem;
            border-radius: 16px;
            box-shadow: var(--shadow-md);
            text-align: center;
            transition: var(--transition);
            border-top: 4px solid var(--primary);
        }
        
        .stat-card:hover {
            transform: translateY(-8px);
            box-shadow: var(--shadow-xl);
        }
        
        .stat-card .icon {
            font-size: 2.5rem;
            margin-bottom: 1rem;
        }
        
        .stat-number {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 0.5rem;
        }
        
        .stat-label {
            color: var(--text-light);
            font-size: 0.9rem;
        }
        
        .dashboard-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 2rem;
            margin-bottom: 2rem;
        }
        
        .section-card {
            background: var(--bg-card);
            padding: 2rem;
            border-radius: 16px;
            box-shadow: var(--shadow-md);
        }
        
        .section-card h2 {
            color: var(--text-dark);
            margin-bottom: 1.5rem;
            font-size: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .appointment-item {
            background: var(--bg-main);
            padding: 1.2rem;
            border-radius: 12px;
            margin-bottom: 1rem;
            border-left: 4px solid var(--success);
            transition: var(--transition);
        }
        
        .appointment-item:hover {
            transform: translateX(5px);
            box-shadow: var(--shadow-sm);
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
        
        .quick-action {
            background: var(--bg-main);
            padding: 1.2rem;
            border-radius: 12px;
            margin-bottom: 1rem;
            border: 2px solid var(--border);
            transition: all 0.3s;
            cursor: pointer;
            text-decoration: none;
            display: block;
        }
        
        .quick-action:hover {
            border-color: var(--primary);
            transform: translateY(-3px);
            box-shadow: var(--shadow-md);
        }
        
        .quick-action h3 {
            color: var(--text-dark);
            margin-bottom: 0.5rem;
            font-size: 1.1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .quick-action p {
            color: var(--text-light);
            font-size: 0.9rem;
            margin: 0;
        }
        
        .alert-box {
            background: #fef3c7;
            padding: 1.2rem;
            border-radius: 12px;
            margin-bottom: 2rem;
            border-left: 4px solid #f59e0b;
        }
        
        .alert-box strong {
            color: #92400e;
        }
        
        .alert-box p {
            color: #78350f;
            margin: 0.5rem 0 0 0;
        }
        
        @media (max-width: 1200px) {
            .stats-grid {
                grid-template-columns: repeat(3, 1fr);
            }
        }
        
        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .dashboard-grid {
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
            <a href="<?= url('patient/dashboard.php') ?>" class="active">Dashboard</a>
            <a href="<?= url('patient/book_appointment.php') ?>">Book Appointment</a>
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
        <div class="dashboard-header">
            <h1>👋 Welcome back, <?= htmlspecialchars($user['name']) ?>!</h1>
            <p>Here's your health overview for today - <?= date('l, F d, Y') ?></p>
        </div>
        
        <?php if ($pendingBills > 0): ?>
            <div class="alert-box">
                <strong>⚠️ Payment Reminder:</strong>
                <p>You have $<?= number_format($pendingBills, 2) ?> in pending bills. <a href="<?= url('patient/billing.php') ?>" style="color: #92400e; text-decoration: underline;">View and pay now</a></p>
            </div>
        <?php endif; ?>

        <?php if ($pendingAppointments > 0): ?>
            <div style="background: #dbeafe; padding: 1.2rem; border-radius: 12px; margin-bottom: 2rem; border-left: 4px solid #3b82f6;">
                <strong style="color: #1e40af;">📅 Appointment Update:</strong>
                <p style="color: #1e3a8a; margin: 0.5rem 0 0 0;">
                    You have <?= $pendingAppointments ?> appointment(s) awaiting confirmation.
                </p>
            </div>
        <?php endif; ?>
        
        <div class="stats-grid">
            <div class="stat-card">
                <div class="icon">📅</div>
                <div class="stat-number"><?= $totalAppointments ?></div>
                <div class="stat-label">Total Appointments</div>
            </div>
            <div class="stat-card">
                <div class="icon">⏰</div>
                <div class="stat-number"><?= $pendingAppointments ?></div>
                <div class="stat-label">Pending Appointments</div>
            </div>
            <div class="stat-card">
                <div class="icon">📋</div>
                <div class="stat-number"><?= $totalRecords ?></div>
                <div class="stat-label">Medical Records</div>
            </div>
            <div class="stat-card">
                <div class="icon">💊</div>
                <div class="stat-number"><?= $totalPrescriptions ?></div>
                <div class="stat-label">Prescriptions</div>
            </div>
            <div class="stat-card">
                <div class="icon">💰</div>
                <div class="stat-number">$<?= number_format($pendingBills, 2) ?></div>
                <div class="stat-label">Pending Bills</div>
            </div>
        </div>
        
        <div class="dashboard-grid">
            <div>
                <div class="section-card" style="margin-bottom: 2rem;">
                    <h2>📅 Upcoming Appointments</h2>
                    <?php if (empty($upcomingAppointments)): ?>
                        <div style="text-align: center; padding: 3rem; color: var(--text-light);">
                            <div style="font-size: 3rem; margin-bottom: 1rem;">📅</div>
                            <p>No upcoming appointments</p>
                            <a href="<?= url('patient/book_appointment.php') ?>" class="btn btn-primary" style="display: inline-block; margin-top: 1rem; text-decoration: none;">
                                Book Appointment
                            </a>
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
                        <a href="<?= url('patient/book_appointment.php') ?>" class="btn btn-primary" style="width: 100%; text-align: center; text-decoration: none; display: block; margin-top: 1rem;">
                            View All Appointments
                        </a>
                    <?php endif; ?>
                </div>

                <?php if (!empty($recentRecords)): ?>
                    <div class="section-card">
                        <h2>📋 Recent Medical Records</h2>
                        <?php foreach ($recentRecords as $record): ?>
                            <div style="background: var(--bg-main); padding: 1.2rem; border-radius: 12px; margin-bottom: 1rem;">
                                <div style="display: flex; justify-content: space-between; margin-bottom: 0.8rem;">
                                    <strong style="color: var(--text-dark);">Record #<?= $record['id'] ?></strong>
                                    <span style="color: var(--text-light); font-size: 0.9rem;">
                                        <?= date('M d, Y', strtotime($record['created_at'])) ?>
                                    </span>
                                </div>
                                <?php if ($record['doctor_name']): ?>
                                    <p style="color: var(--text-light); font-size: 0.9rem; margin: 0.3rem 0;">
                                        👨‍⚕️ Dr. <?= htmlspecialchars($record['doctor_name']) ?>
                                    </p>
                                <?php endif; ?>
                                <?php if ($record['diagnosis']): ?>
                                    <p style="color: var(--text-dark); margin-top: 0.8rem; font-size: 0.95rem;">
                                        <strong>Diagnosis:</strong> <?= htmlspecialchars(substr($record['diagnosis'], 0, 100)) ?>...
                                    </p>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                        <a href="<?= url('patient/medical_records.php') ?>" class="btn btn-primary" style="width: 100%; text-align: center; text-decoration: none; display: block;">
                            View All Records
                        </a>
                    </div>
                <?php endif; ?>
            </div>

            <div>
                <div class="section-card">
                    <h2>⚡ Quick Actions</h2>
                    
                    <a href="<?= url('patient/book_appointment.php') ?>" class="quick-action">
                        <h3>📅 Book Appointment</h3>
                        <p>Schedule a new appointment with your doctor</p>
                    </a>
                    
                    <a href="<?= url('patient/medical_records.php') ?>" class="quick-action">
                        <h3>📋 View Records</h3>
                        <p>Access your complete health history</p>
                    </a>
                    
                    <a href="<?= url('patient/prescriptions.php') ?>" class="quick-action">
                        <h3>💊 Prescriptions</h3>
                        <p>Check your current medications</p>
                    </a>
                    
                    <a href="<?= url('patient/billing.php') ?>" class="quick-action">
                        <h3>💳 Pay Bills</h3>
                        <p>Review and pay your bills</p>
                    </a>
                    
                    <a href="<?= url('patient/settings.php') ?>" class="quick-action">
                        <h3>⚙️ Settings</h3>
                        <p>Manage your profile and preferences</p>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script>
    (function() {
        'use strict';
        
        function initTheme() {
            const savedTheme = localStorage.getItem('medi-link-theme') || 'light';
            const html = document.documentElement;
            const themeBtn = document.querySelector('.theme-toggle');
            
            html.setAttribute('data-theme', savedTheme);
            if (themeBtn) {
                themeBtn.textContent = savedTheme === 'dark' ? '☀️' : '🌙';
            }
        }
        
        window.toggleTheme = function() {
            const html = document.documentElement;
            const themeBtn = document.querySelector('.theme-toggle');
            const currentTheme = html.getAttribute('data-theme');
            const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
            
            html.setAttribute('data-theme', newTheme);
            if (themeBtn) {
                themeBtn.textContent = newTheme === 'dark' ? '☀️' : '🌙';
            }
            localStorage.setItem('medi-link-theme', newTheme);
            
            console.log('Theme changed to:', newTheme);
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
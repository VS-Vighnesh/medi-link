<?php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../config.php';
require_login();
require_role('patient');
$user = current_user();

// Fetch patient's medical records
$stmt = $pdo->prepare("
    SELECT 
        m.id, m.diagnosis, m.medication, m.notes, m.created_at, m.updated_at,
        d.name as doctor_name
    FROM medical_records m
    LEFT JOIN users d ON m.doctor_id = d.id
    WHERE m.patient_id = ?
    ORDER BY m.created_at DESC
");
$stmt->execute([$user['id']]);
$records = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Medical Records - Medi-Link</title>
    <link rel="stylesheet" href="<?= asset('css/dashboard.css') ?>">
    <style>
        .records-container {
            max-width: 1000px;
            margin: 0 auto;
        }
        
        .record-card {
            background: var(--bg-card);
            padding: 2rem;
            border-radius: 16px;
            box-shadow: var(--shadow-md);
            margin-bottom: 2rem;
            border-left: 4px solid var(--primary);
            transition: var(--transition);
        }
        
        .record-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-xl);
        }
        
        .record-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid var(--border);
        }
        
        .record-id {
            font-size: 0.9rem;
            color: var(--text-light);
            font-weight: 600;
        }
        
        .record-date {
            font-size: 0.9rem;
            color: var(--text-light);
        }
        
        .record-section {
            margin-bottom: 1.5rem;
        }
        
        .record-section h3 {
            color: var(--text-dark);
            font-size: 1.1rem;
            margin-bottom: 0.8rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .record-section .content {
            background: var(--bg-main);
            padding: 1.2rem;
            border-radius: 12px;
            color: var(--text-dark);
            line-height: 1.8;
            white-space: pre-wrap;
        }
        
        .doctor-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.6rem 1.2rem;
            background: linear-gradient(135deg, #e0f2f7, #d1fae5);
            border-radius: 50px;
            color: var(--primary);
            font-weight: 600;
            font-size: 0.95rem;
        }
        
        .summary-card {
            background: linear-gradient(135deg, var(--primary), var(--primary-light));
            color: white;
            padding: 2rem;
            border-radius: 16px;
            text-align: center;
            margin-bottom: 3rem;
            box-shadow: var(--shadow-lg);
        }
        
        .summary-card h2 {
            font-size: 3rem;
            margin-bottom: 0.5rem;
        }
        
        .summary-card p {
            font-size: 1.1rem;
            opacity: 0.9;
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
            <a href="<?= url('patient/book_appointment.php') ?>">Book Appointment</a>
            <a href="<?= url('patient/medical_records.php') ?>" class="active">Medical Records</a>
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
        <div class="records-container">
            <h1>📋 My Medical Records</h1>

            <?php if (!empty($records)): ?>
                <div class="summary-card">
                    <h2><?= count($records) ?></h2>
                    <p>Total Medical Records</p>
                </div>

                <?php foreach ($records as $record): ?>
                    <div class="record-card">
                        <div class="record-header">
                            <div class="record-id">Record #<?= $record['id'] ?></div>
                            <div class="record-date">
                                📅 <?= date('M d, Y', strtotime($record['created_at'])) ?>
                            </div>
                        </div>

                        <?php if ($record['doctor_name']): ?>
                            <div style="margin-bottom: 1.5rem;">
                                <span class="doctor-badge">
                                    👨‍⚕️ Dr. <?= htmlspecialchars($record['doctor_name']) ?>
                                </span>
                            </div>
                        <?php endif; ?>

                        <?php if ($record['diagnosis']): ?>
                            <div class="record-section">
                                <h3>🔍 Diagnosis</h3>
                                <div class="content"><?= htmlspecialchars($record['diagnosis']) ?></div>
                            </div>
                        <?php endif; ?>

                        <?php if ($record['medication']): ?>
                            <div class="record-section">
                                <h3>💊 Medication</h3>
                                <div class="content"><?= htmlspecialchars($record['medication']) ?></div>
                            </div>
                        <?php endif; ?>

                        <?php if ($record['notes']): ?>
                            <div class="record-section">
                                <h3>📝 Additional Notes</h3>
                                <div class="content"><?= htmlspecialchars($record['notes']) ?></div>
                            </div>
                        <?php endif; ?>

                        <?php if ($record['updated_at'] != $record['created_at']): ?>
                            <div style="text-align: right; color: var(--text-light); font-size: 0.85rem; margin-top: 1rem;">
                                Last updated: <?= date('M d, Y h:i A', strtotime($record['updated_at'])) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>

            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-state-icon">📋</div>
                    <h2>No Medical Records Yet</h2>
                    <p>Your medical records will appear here once your doctor adds them.</p>
                    <a href="<?= url('patient/book_appointment.php') ?>" class="btn btn-primary" style="display: inline-block; margin-top: 1.5rem; text-decoration: none;">
                        Book an Appointment
                    </a>
                </div>
            <?php endif; ?>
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
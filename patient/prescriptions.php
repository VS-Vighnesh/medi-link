<?php
// patient/prescriptions.php - COMPLETE FIXED VERSION
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../config.php';
require_login();
require_role('patient');
$user = current_user();

// Fetch prescriptions
$stmt = $pdo->prepare("
    SELECT m.*, d.name as doctor_name, d.email as doctor_email
    FROM medical_records m
    LEFT JOIN users d ON m.doctor_id = d.id
    WHERE m.patient_id = ? AND m.medication IS NOT NULL AND m.medication != ''
    ORDER BY m.created_at DESC
");
$stmt->execute([$user['id']]);
$prescriptions = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <title>Prescriptions - Medi-Link</title>
    <link rel="stylesheet" href="<?= asset('css/dashboard.css') ?>">
    <style>
        .prescriptions-container {
            max-width: 1000px;
            margin: 0 auto;
        }
        
        .prescription-card {
            background: var(--bg-card);
            padding: 2rem;
            border-radius: 16px;
            box-shadow: var(--shadow-md);
            margin-bottom: 2rem;
            border-left: 4px solid var(--primary);
            transition: var(--transition);
        }
        
        .prescription-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-xl);
        }
        
        .prescription-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid var(--border);
        }
        
        .prescription-id {
            font-size: 1.2rem;
            font-weight: 700;
            color: var(--text-dark);
        }
        
        .prescription-date {
            background: var(--bg-main);
            padding: 0.5rem 1rem;
            border-radius: 8px;
            color: var(--text-light);
            font-size: 0.9rem;
        }
        
        .doctor-info {
            background: linear-gradient(135deg, #e0f2f7, #d1fae5);
            padding: 1rem;
            border-radius: 12px;
            margin-bottom: 1.5rem;
        }
        
        .doctor-info p {
            color: var(--text-dark);
            margin: 0.3rem 0;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .medication-section {
            background: var(--bg-main);
            padding: 1.5rem;
            border-radius: 12px;
            margin: 1rem 0;
        }
        
        .medication-section h4 {
            color: var(--text-dark);
            margin-bottom: 1rem;
            font-size: 1.1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .medication-content {
            color: var(--text-dark);
            line-height: 1.8;
            white-space: pre-wrap;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .diagnosis-box {
            background: #fef3c7;
            padding: 1rem;
            border-radius: 8px;
            margin: 1rem 0;
            border-left: 4px solid #f59e0b;
        }
        
        .diagnosis-box strong {
            color: #92400e;
        }
        
        .diagnosis-box p {
            color: #78350f;
            margin: 0.5rem 0 0 0;
        }
        
        .action-buttons {
            display: flex;
            gap: 1rem;
            margin-top: 1.5rem;
        }
        
        .btn-print {
            flex: 1;
            padding: 0.8rem;
            background: var(--primary);
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
        }
        
        .btn-print:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
        }
        
        .btn-download {
            flex: 1;
            padding: 0.8rem;
            background: #10b981;
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
        }
        
        .btn-download:hover {
            background: #059669;
            transform: translateY(-2px);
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
            <a href="<?= url('patient/medical_records.php') ?>">Medical Records</a>
            <a href="<?= url('patient/billing.php') ?>">Billing</a>
            <a href="<?= url('patient/prescriptions.php') ?>" class="active">Prescriptions</a>
            <a href="<?= url('patient/settings.php') ?>">Settings</a>
        </div>
        <div class="user-menu">
            <button class="theme-toggle" onclick="toggleTheme()">🌙</button>
            <span><?= htmlspecialchars($user['name']) ?></span>
            <a href="<?= url('logout.php') ?>" class="btn-logout">Logout</a>
        </div>
    </nav>

    <div class="dashboard-container">
        <div class="prescriptions-container">
            <h1>💊 My Prescriptions</h1>

            <?php if (!empty($prescriptions)): ?>
                <div class="summary-card">
                    <h2><?= count($prescriptions) ?></h2>
                    <p>Total Prescriptions</p>
                </div>

                <?php foreach ($prescriptions as $rx): ?>
                    <div class="prescription-card">
                        <div class="prescription-header">
                            <div class="prescription-id">
                                📋 Prescription #<?= $rx['id'] ?>
                            </div>
                            <div class="prescription-date">
                                📅 <?= date('M d, Y', strtotime($rx['created_at'])) ?>
                            </div>
                        </div>

                        <?php if ($rx['doctor_name']): ?>
                            <div class="doctor-info">
                                <p><strong>👨‍⚕️ Prescribed by:</strong> Dr. <?= htmlspecialchars($rx['doctor_name']) ?></p>
                                <?php if ($rx['doctor_email']): ?>
                                    <p><strong>📧 Contact:</strong> <?= htmlspecialchars($rx['doctor_email']) ?></p>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>

                        <?php if ($rx['diagnosis']): ?>
                            <div class="diagnosis-box">
                                <strong>🔍 Diagnosis:</strong>
                                <p><?= nl2br(htmlspecialchars($rx['diagnosis'])) ?></p>
                            </div>
                        <?php endif; ?>

                        <div class="medication-section">
                            <h4>💊 Prescribed Medication</h4>
                            <div class="medication-content">
<?= nl2br(htmlspecialchars($rx['medication'])) ?>
                            </div>
                        </div>

                        <?php if ($rx['notes']): ?>
                            <div style="background: #dbeafe; padding: 1rem; border-radius: 8px; margin-top: 1rem; border-left: 4px solid #3b82f6;">
                                <strong style="color: #1e40af;">📝 Additional Notes:</strong>
                                <p style="color: #1e3a8a; margin: 0.5rem 0 0 0;">
                                    <?= nl2br(htmlspecialchars($rx['notes'])) ?>
                                </p>
                            </div>
                        <?php endif; ?>

                        <div class="action-buttons">
                            <button class="btn-print" onclick="printPrescription(<?= $rx['id'] ?>)">
                                🖨️ Print Prescription
                            </button>
                            <button class="btn-download" onclick="downloadPrescription(<?= $rx['id'] ?>)">
                                📥 Download PDF
                            </button>
                        </div>

                        <?php if ($rx['updated_at'] != $rx['created_at']): ?>
                            <div style="text-align: right; color: var(--text-light); font-size: 0.85rem; margin-top: 1rem; padding-top: 1rem; border-top: 1px solid var(--border);">
                                Last updated: <?= date('M d, Y h:i A', strtotime($rx['updated_at'])) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>

            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-state-icon">💊</div>
                    <h2>No Prescriptions Yet</h2>
                    <p>Your prescriptions will appear here once prescribed by your doctor.</p>
                    <a href="<?= url('patient/book_appointment.php') ?>" class="btn btn-primary" style="display: inline-block; margin-top: 1.5rem; text-decoration: none; padding: 1rem 2rem;">
                        📅 Book an Appointment
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
    function printPrescription(id) {
        alert('🖨️ Print Feature\n\nPrescription #' + id + ' will be formatted for printing.\n\nUse your browser\'s print function (Ctrl+P or Cmd+P) after clicking OK.');
        window.print();
    }
    
    function downloadPrescription(id) {
        alert('📥 Download Feature\n\nPrescription #' + id + ' will be downloaded as PDF.\n\nFeature coming soon! For now, you can use the print function to save as PDF.');
    }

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
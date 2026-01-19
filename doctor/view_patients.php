<?php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../config.php';
require_login();
require_role('doctor');
$user = current_user();
$csrf_token = generate_csrf_token();

// Handle medical record creation/update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        die('Invalid CSRF token');
    }
    
    if ($_POST['action'] === 'add_record') {
        $patient_id = filter_var($_POST['patient_id'], FILTER_VALIDATE_INT);
        $diagnosis = trim($_POST['diagnosis'] ?? '');
        $medication = trim($_POST['medication'] ?? '');
        $notes = trim($_POST['notes'] ?? '');
        
        if ($patient_id && ($diagnosis || $medication || $notes)) {
            try {
                $stmt = $pdo->prepare("INSERT INTO medical_records (patient_id, doctor_id, diagnosis, medication, notes, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
                $stmt->execute([$patient_id, $user['id'], $diagnosis, $medication, $notes]);
                $success = "Medical record added successfully!";
            } catch (PDOException $e) {
                error_log("Medical record error: " . $e->getMessage());
                $error = "Failed to add medical record.";
            }
        }
    }
}

// Fetch patients
$stmt = $pdo->prepare("
    SELECT DISTINCT 
        u.id, u.name, u.email, u.phone, u.dob,
        COUNT(DISTINCT a.id) as appointment_count,
        COUNT(DISTINCT m.id) as record_count,
        MAX(a.appointment_date) as last_appointment
    FROM users u
    INNER JOIN appointments a ON u.id = a.patient_id
    LEFT JOIN medical_records m ON u.id = m.patient_id AND m.doctor_id = ?
    WHERE a.doctor_id = ? AND u.role = 'patient'
    GROUP BY u.id
    ORDER BY last_appointment DESC
");
$stmt->execute([$user['id'], $user['id']]);
$patients = $stmt->fetchAll();

// Get selected patient details
$selectedPatient = null;
$patientRecords = [];
if (isset($_GET['id'])) {
    $patient_id = filter_var($_GET['id'], FILTER_VALIDATE_INT);
    if ($patient_id) {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? AND role = 'patient'");
        $stmt->execute([$patient_id]);
        $selectedPatient = $stmt->fetch();
        
        if ($selectedPatient) {
            $stmt = $pdo->prepare("SELECT * FROM medical_records WHERE patient_id = ? AND doctor_id = ? ORDER BY created_at DESC");
            $stmt->execute([$patient_id, $user['id']]);
            $patientRecords = $stmt->fetchAll();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Patients - Medi-Link</title>
    <link rel="stylesheet" href="<?= asset('css/dashboard.css') ?>">
    <style>
        .patients-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 2rem;
        }
        
        .patient-card {
            background: var(--bg-card);
            padding: 2rem;
            border-radius: 16px;
            box-shadow: var(--shadow-md);
            border-left: 4px solid var(--primary);
            transition: var(--transition);
        }
        
        .patient-card:hover {
            transform: translateY(-8px);
            box-shadow: var(--shadow-xl);
        }
        
        .patient-header {
            display: flex;
            align-items: start;
            gap: 1.5rem;
            margin-bottom: 1.5rem;
        }
        
        .patient-avatar {
            width: 70px;
            height: 70px;
            background: linear-gradient(135deg, var(--primary), var(--primary-light));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 700;
            font-size: 1.8rem;
            box-shadow: 0 4px 12px rgba(65, 105, 225, 0.3);
        }
        
        .patient-info h3 {
            color: var(--text-dark);
            margin-bottom: 0.5rem;
            font-size: 1.3rem;
        }
        
        .patient-info p {
            color: var(--text-light);
            font-size: 0.9rem;
            margin: 0.3rem 0;
        }
        
        .patient-stats {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1rem;
            margin: 1.5rem 0;
            padding: 1rem;
            background: var(--bg-main);
            border-radius: 12px;
        }
        
        .stat-item {
            text-align: center;
        }
        
        .stat-value {
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--primary);
        }
        
        .stat-label {
            font-size: 0.85rem;
            color: var(--text-light);
            margin-top: 0.3rem;
        }
        
        .btn-view-details {
            display: block;
            width: 100%;
            padding: 0.9rem;
            background: linear-gradient(135deg, var(--primary), var(--primary-light));
            color: white;
            text-align: center;
            text-decoration: none;
            border-radius: 10px;
            font-weight: 600;
            transition: var(--transition);
        }
        
        .btn-view-details:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(65, 105, 225, 0.4);
        }
        
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.7);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem;
            z-index: 1000;
            backdrop-filter: blur(4px);
        }
        
        .modal-content {
            background: var(--bg-card);
            border-radius: 20px;
            padding: 2.5rem;
            max-width: 900px;
            width: 100%;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: var(--shadow-xl);
        }
        
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            padding-bottom: 1.5rem;
            border-bottom: 2px solid var(--border);
        }
        
        .btn-close {
            padding: 0.7rem 1.5rem;
            background: var(--error);
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            transition: var(--transition);
        }
        
        .btn-close:hover {
            background: var(--error-dark);
            transform: translateY(-2px);
        }
        
        .record-form {
            background: var(--bg-main);
            padding: 2rem;
            border-radius: 16px;
            margin-bottom: 2rem;
        }
        
        .records-list {
            margin-top: 2rem;
        }
        
        .record-item {
            background: var(--bg-card);
            padding: 1.5rem;
            border-radius: 12px;
            margin-bottom: 1.5rem;
            border-left: 4px solid var(--success);
            box-shadow: var(--shadow-sm);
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
            <a href="<?= url('doctor/view_patients.php') ?>" class="active">Patients</a>
            <a href="<?= url('doctor/appointments.php') ?>">Appointments</a>
            <a href="<?= url('doctor/analytics.php') ?>">Analytics</a>
            <a href="<?= url('doctor/settings.php') ?>">Settings</a>
        </div>
        <div class="user-menu">
            <button class="theme-toggle" onclick="toggleTheme()">🌙</button>
            <span>Dr. <?= htmlspecialchars($user['name']) ?></span>
            <a href="<?= url('logout.php') ?>" class="btn-logout">Logout</a>
        </div>
    </nav>

    <div class="dashboard-container">
        <h1>👥 My Patients</h1>
        
        <?php if (isset($success)): ?>
            <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        
        <?php if (empty($patients)): ?>
            <div class="empty-state">
                <div class="empty-state-icon">👥</div>
                <h2>No Patients Yet</h2>
                <p>Patients will appear here once they book appointments with you.</p>
            </div>
        <?php else: ?>
            <div class="patients-grid">
                <?php foreach ($patients as $patient): ?>
                    <div class="patient-card">
                        <div class="patient-header">
                            <div class="patient-avatar">
                                <?= strtoupper(substr($patient['name'], 0, 1)) ?>
                            </div>
                            <div class="patient-info">
                                <h3><?= htmlspecialchars($patient['name']) ?></h3>
                                <p>📧 <?= htmlspecialchars($patient['email']) ?></p>
                                <?php if ($patient['phone']): ?>
                                    <p>📱 <?= htmlspecialchars($patient['phone']) ?></p>
                                <?php endif; ?>
                                <?php if ($patient['dob']): ?>
                                    <p>🎂 <?= date('M d, Y', strtotime($patient['dob'])) ?></p>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="patient-stats">
                            <div class="stat-item">
                                <div class="stat-value"><?= $patient['appointment_count'] ?></div>
                                <div class="stat-label">Appointments</div>
                            </div>
                            <div class="stat-item">
                                <div class="stat-value"><?= $patient['record_count'] ?></div>
                                <div class="stat-label">Records</div>
                            </div>
                        </div>
                        
                        <?php if ($patient['last_appointment']): ?>
                            <p style="text-align: center; color: var(--text-light); font-size: 0.9rem; margin-bottom: 1rem;">
                                Last visit: <?= date('M d, Y', strtotime($patient['last_appointment'])) ?>
                            </p>
                        <?php endif; ?>
                        
                        <a href="?id=<?= $patient['id'] ?>" class="btn-view-details">
                            View Full Details
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <?php if ($selectedPatient): ?>
        <div class="modal-overlay">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 style="color: var(--text-dark);">Patient: <?= htmlspecialchars($selectedPatient['name']) ?></h2>
                    <a href="<?= url('doctor/view_patients.php') ?>" class="btn-close">Close</a>
                </div>

                <div class="record-form">
                    <h3 style="margin-bottom: 1.5rem; color: var(--text-dark);">Add Medical Record</h3>
                    <form method="POST">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
                        <input type="hidden" name="action" value="add_record">
                        <input type="hidden" name="patient_id" value="<?= $selectedPatient['id'] ?>">
                        
                        <div class="form-group">
                            <label>Diagnosis</label>
                            <textarea name="diagnosis" rows="3" placeholder="Enter diagnosis..."></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label>Medication</label>
                            <textarea name="medication" rows="3" placeholder="Enter prescribed medications..."></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label>Additional Notes</label>
                            <textarea name="notes" rows="3" placeholder="Any additional notes..."></textarea>
                        </div>
                        
                        <button type="submit" class="btn-primary">Add Record</button>
                    </form>
                </div>

                <div class="records-list">
                    <h3 style="margin-bottom: 1.5rem; color: var(--text-dark);">Medical History</h3>
                    <?php if (empty($patientRecords)): ?>
                        <div style="text-align: center; padding: 2rem; background: var(--bg-main); border-radius: 12px;">
                            <p style="color: var(--text-light);">No medical records yet</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($patientRecords as $record): ?>
                            <div class="record-item">
                                <div style="color: var(--text-light); font-size: 0.9rem; margin-bottom: 1rem;">
                                    📅 <?= date('M d, Y h:i A', strtotime($record['created_at'])) ?>
                                </div>
                                <?php if ($record['diagnosis']): ?>
                                    <div style="margin-bottom: 1rem;">
                                        <strong style="color: var(--text-dark);">Diagnosis:</strong>
                                        <p style="color: var(--text-dark); margin-top: 0.5rem;"><?= nl2br(htmlspecialchars($record['diagnosis'])) ?></p>
                                    </div>
                                <?php endif; ?>
                                <?php if ($record['medication']): ?>
                                    <div style="margin-bottom: 1rem;">
                                        <strong style="color: var(--text-dark);">Medication:</strong>
                                        <p style="color: var(--text-dark); margin-top: 0.5rem;"><?= nl2br(htmlspecialchars($record['medication'])) ?></p>
                                    </div>
                                <?php endif; ?>
                                <?php if ($record['notes']): ?>
                                    <div>
                                        <strong style="color: var(--text-dark);">Notes:</strong>
                                        <p style="color: var(--text-dark); margin-top: 0.5rem;"><?= nl2br(htmlspecialchars($record['notes'])) ?></p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>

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
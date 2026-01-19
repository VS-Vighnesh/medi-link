<?php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../config.php';
require_login();
require_role('doctor');
$user = current_user();
$csrf_token = generate_csrf_token();

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_status') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        die('Invalid CSRF token');
    }
    
    $appointment_id = filter_var($_POST['appointment_id'], FILTER_VALIDATE_INT);
    $status = $_POST['status'] ?? '';
    
    if ($appointment_id && in_array($status, ['confirmed', 'completed', 'cancelled'])) {
        try {
            $stmt = $pdo->prepare("UPDATE appointments SET status = ? WHERE id = ? AND doctor_id = ?");
            $stmt->execute([$status, $appointment_id, $user['id']]);
            $success = "Appointment status updated!";
        } catch (PDOException $e) {
            error_log("Appointment update error: " . $e->getMessage());
            $error = "Failed to update appointment.";
        }
    }
}

// Fetch doctor's appointments
$stmt = $pdo->prepare("
    SELECT 
        a.id, a.appointment_date, a.appointment_time, a.status, a.notes,
        u.name as patient_name, u.email as patient_email, u.phone as patient_phone
    FROM appointments a
    INNER JOIN users u ON a.patient_id = u.id
    WHERE a.doctor_id = ?
    ORDER BY a.appointment_date DESC, a.appointment_time DESC
");
$stmt->execute([$user['id']]);
$appointments = $stmt->fetchAll();

// Get today's appointments
$today = date('Y-m-d');
$todayAppointments = array_filter($appointments, function($apt) use ($today) {
    return $apt['appointment_date'] === $today;
});
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Appointments - Medi-Link</title>
    <link rel="stylesheet" href="<?= asset('css/dashboard.css') ?>">
    <style>
        .filter-tabs {
            display: flex;
            gap: 1rem;
            margin-bottom: 2rem;
            background: white;
            padding: 1rem;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }
        .filter-tabs button {
            padding: 0.6rem 1.5rem;
            border: 2px solid #e2e8f0;
            background: white;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s;
        }
        .filter-tabs button.active {
            background: #4169e1;
            color: white;
            border-color: #4169e1;
        }
        .appointments-list {
            display: grid;
            gap: 1.5rem;
        }
        .appointment-card {
            background: white;
            padding: 1.5rem;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
            border-left: 4px solid #4169e1;
            transition: all 0.3s;
        }
        .appointment-card:hover {
            transform: translateX(5px);
            box-shadow: 0 4px 16px rgba(0,0,0,0.1);
        }
        .appointment-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 1rem;
        }
        .patient-info h3 {
            margin-bottom: 0.3rem;
            color: #1e293b;
        }
        .patient-info p {
            color: #64748b;
            font-size: 0.9rem;
        }
        .appointment-details {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1rem;
            margin: 1rem 0;
            padding: 1rem;
            background: #f8f9fa;
            border-radius: 8px;
        }
        .detail-item {
            text-align: center;
        }
        .detail-label {
            font-size: 0.85rem;
            color: #64748b;
            margin-bottom: 0.3rem;
        }
        .detail-value {
            font-weight: 600;
            color: #1e293b;
        }
        .status-badge {
            display: inline-block;
            padding: 0.4rem 1rem;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }
        .status-pending { background: #fef3c7; color: #92400e; }
        .status-confirmed { background: #dbeafe; color: #1e40af; }
        .status-completed { background: #d1fae5; color: #065f46; }
        .status-cancelled { background: #fee2e2; color: #991b1b; }
        .action-buttons {
            display: flex;
            gap: 0.5rem;
            margin-top: 1rem;
        }
        .action-buttons button {
            padding: 0.5rem 1rem;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s;
        }
        .btn-confirm { background: #3b82f6; color: white; }
        .btn-confirm:hover { background: #2563eb; }
        .btn-complete { background: #10b981; color: white; }
        .btn-complete:hover { background: #059669; }
        .btn-cancel { background: #ef4444; color: white; }
        .btn-cancel:hover { background: #dc2626; }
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
            <a href="<?= url('doctor/view_patients.php') ?>">View Patients</a>
            <a href="<?= url('doctor/appointments.php') ?>" class="active">Appointments</a>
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
        <h1>📅 My Appointments</h1>
        
        <?php if (isset($success)): ?>
            <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if (!empty($todayAppointments)): ?>
            <div style="background: #fef3c7; padding: 1rem; border-radius: 8px; margin-bottom: 2rem; border-left: 4px solid #f59e0b;">
                <strong>📅 Today's Schedule:</strong> You have <?= count($todayAppointments) ?> appointment(s) today
            </div>
        <?php endif; ?>

        <div class="appointments-list">
            <?php if (empty($appointments)): ?>
                <div style="text-align: center; padding: 3rem; background: white; border-radius: 12px;">
                    <p style="color: #64748b; font-size: 1.1rem;">📅 No appointments scheduled yet</p>
                </div>
            <?php else: ?>
                <?php foreach ($appointments as $apt): ?>
                    <div class="appointment-card">
                        <div class="appointment-header">
                            <div class="patient-info">
                                <h3>👤 <?= htmlspecialchars($apt['patient_name']) ?></h3>
                                <p>📧 <?= htmlspecialchars($apt['patient_email']) ?></p>
                                <?php if ($apt['patient_phone']): ?>
                                    <p>📱 <?= htmlspecialchars($apt['patient_phone']) ?></p>
                                <?php endif; ?>
                            </div>
                            <span class="status-badge status-<?= $apt['status'] ?>">
                                <?= ucfirst($apt['status']) ?>
                            </span>
                        </div>

                        <div class="appointment-details">
                            <div class="detail-item">
                                <div class="detail-label">Date</div>
                                <div class="detail-value"><?= date('M d, Y', strtotime($apt['appointment_date'])) ?></div>
                            </div>
                            <div class="detail-item">
                                <div class="detail-label">Time</div>
                                <div class="detail-value"><?= date('h:i A', strtotime($apt['appointment_time'])) ?></div>
                            </div>
                            <div class="detail-item">
                                <div class="detail-label">Appointment ID</div>
                                <div class="detail-value">#<?= $apt['id'] ?></div>
                            </div>
                        </div>

                        <?php if ($apt['notes']): ?>
                            <div style="padding: 1rem; background: #f1f5f9; border-radius: 8px; margin-top: 1rem;">
                                <strong>Notes:</strong> <?= htmlspecialchars($apt['notes']) ?>
                            </div>
                        <?php endif; ?>

                        <?php if ($apt['status'] !== 'completed' && $apt['status'] !== 'cancelled'): ?>
                            <form method="POST" class="action-buttons">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
                                <input type="hidden" name="action" value="update_status">
                                <input type="hidden" name="appointment_id" value="<?= $apt['id'] ?>">
                                
                                <?php if ($apt['status'] === 'pending'): ?>
                                    <button type="submit" name="status" value="confirmed" class="btn-confirm">
                                        ✓ Confirm
                                    </button>
                                <?php endif; ?>
                                
                                <?php if ($apt['status'] === 'confirmed'): ?>
                                    <button type="submit" name="status" value="completed" class="btn-complete">
                                        ✓ Mark Complete
                                    </button>
                                <?php endif; ?>
                                
                                <button type="submit" name="status" value="cancelled" class="btn-cancel" 
                                        onclick="return confirm('Are you sure you want to cancel this appointment?')">
                                    ✗ Cancel
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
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
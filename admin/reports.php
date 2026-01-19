<?php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../config.php';
require_login();
require_role('admin');
$user = current_user();

// Get healthcare statistics
$totalUsers = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$totalPatients = $pdo->query("SELECT COUNT(*) FROM users WHERE role='patient'")->fetchColumn();
$totalDoctors = $pdo->query("SELECT COUNT(*) FROM users WHERE role='doctor'")->fetchColumn();
$totalAppointments = $pdo->query("SELECT COUNT(*) FROM appointments")->fetchColumn();
$completedAppointments = $pdo->query("SELECT COUNT(*) FROM appointments WHERE status='completed'")->fetchColumn();
$pendingAppointments = $pdo->query("SELECT COUNT(*) FROM appointments WHERE status='pending'")->fetchColumn();
$totalRecords = $pdo->query("SELECT COUNT(*) FROM medical_records")->fetchColumn();
$totalBills = $pdo->query("SELECT COUNT(*) FROM billing")->fetchColumn();

// Appointment status breakdown
$stmt = $pdo->query("SELECT status, COUNT(*) as count FROM appointments GROUP BY status");
$statusData = $stmt->fetchAll();

// Monthly appointments trend
$stmt = $pdo->query("
    SELECT DATE_FORMAT(appointment_date, '%b') as month, COUNT(*) as count
    FROM appointments
    WHERE appointment_date >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(appointment_date, '%Y-%m'), DATE_FORMAT(appointment_date, '%M')
    ORDER BY appointment_date
");
$monthlyData = $stmt->fetchAll();

// System issues/problems
$lowDoctorPatientRatio = $totalPatients / max($totalDoctors, 1);
$appointmentCompletionRate = $totalAppointments > 0 ? ($completedAppointments / $totalAppointments) * 100 : 0;
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Reports - Medi-Link</title>
    <link rel="stylesheet" href="<?= asset('css/dashboard.css') ?>">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
</head>
<body>
    <nav class="dashboard-nav">
        <a href="<?= url('home.php') ?>" class="logo" style="text-decoration: none; color: inherit;">
            <div class="logo-circle">M</div>
            <span>Medi<span>Link</span></span>
        </a>
        <div class="nav-menu">
            <a href="<?= url('admin/dashboard.php') ?>">Dashboard</a>
            <a href="<?= url('admin/create_bill.php') ?>">Billing</a>
            <a href="<?= url('admin/users.php') ?>">Users</a>
            <a href="<?= url('admin/reports.php') ?>" class="active">Reports</a>
            <a href="<?= url('admin/settings.php') ?>">Settings</a>
        </div>
        <div class="user-menu">
            <button class="theme-toggle" onclick="toggleTheme()">🌙</button>
            <span>Admin: <?= htmlspecialchars($user['name']) ?></span>
            <a href="<?= url('logout.php') ?>" class="btn-logout">Logout</a>
        </div>
    </nav>

    <div class="dashboard-container">
        <h1>📊 Healthcare System Reports</h1>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number"><?= $totalPatients ?></div>
                <div class="stat-label">🏥 Total Patients</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?= $totalDoctors ?></div>
                <div class="stat-label">👨‍⚕️ Active Doctors</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?= $totalAppointments ?></div>
                <div class="stat-label">📅 Appointments</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?= $totalBills ?></div>
                <div class="stat-label">💳 Bills Generated</div>
            </div>
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem; margin: 3rem 0;">
            <div style="background: var(--bg-card); padding: 2rem; border-radius: 16px; box-shadow: var(--shadow-md);">
                <h2 style="margin-bottom: 1.5rem; color: var(--text-dark);">📊 Appointment Status</h2>
                <canvas id="statusChart" height="300"></canvas>
            </div>

            <div style="background: var(--bg-card); padding: 2rem; border-radius: 16px; box-shadow: var(--shadow-md);">
                <h2 style="margin-bottom: 1.5rem; color: var(--text-dark);">📈 Monthly Trends</h2>
                <canvas id="trendChart" height="300"></canvas>
            </div>
        </div>

        <div style="background: var(--bg-card); padding: 2rem; border-radius: 16px; box-shadow: var(--shadow-md); margin-bottom: 2rem;">
            <h2 style="margin-bottom: 1.5rem; color: var(--text-dark);">⚠️ System Issues & Recommendations</h2>
            
            <?php if ($lowDoctorPatientRatio > 50): ?>
                <div style="padding: 1.5rem; background: #fee2e2; border-left: 4px solid #ef4444; border-radius: 8px; margin-bottom: 1rem;">
                    <h3 style="color: #991b1b; margin-bottom: 0.5rem;">❌ High Doctor-Patient Ratio</h3>
                    <p style="color: #7f1d1d;">Current ratio: <?= number_format($lowDoctorPatientRatio, 1) ?>:1 patients per doctor</p>
                    <p style="color: #7f1d1d; margin-top: 0.5rem;"><strong>Solution:</strong> Consider hiring more doctors to maintain quality care.</p>
                </div>
            <?php endif; ?>

            <?php if ($appointmentCompletionRate < 70): ?>
                <div style="padding: 1.5rem; background: #fef3c7; border-left: 4px solid #f59e0b; border-radius: 8px; margin-bottom: 1rem;">
                    <h3 style="color: #92400e; margin-bottom: 0.5rem;">⚠️ Low Appointment Completion Rate</h3>
                    <p style="color: #78350f;">Current completion rate: <?= number_format($appointmentCompletionRate, 1) ?>%</p>
                    <p style="color: #78350f; margin-top: 0.5rem;"><strong>Solution:</strong> Implement appointment reminders and follow-up system.</p>
                </div>
            <?php endif; ?>

            <?php if ($pendingAppointments > 10): ?>
                <div style="padding: 1.5rem; background: #fef3c7; border-left: 4px solid #f59e0b; border-radius: 8px; margin-bottom: 1rem;">
                    <h3 style="color: #92400e; margin-bottom: 0.5rem;">⏰ High Pending Appointments</h3>
                    <p style="color: #78350f;"><?= $pendingAppointments ?> appointments awaiting confirmation</p>
                    <p style="color: #78350f; margin-top: 0.5rem;"><strong>Solution:</strong> Ensure doctors confirm appointments promptly.</p>
                </div>
            <?php endif; ?>

            <?php if ($totalRecords / max($totalPatients, 1) < 0.5): ?>
                <div style="padding: 1.5rem; background: #dbeafe; border-left: 4px solid #3b82f6; border-radius: 8px; margin-bottom: 1rem;">
                    <h3 style="color: #1e40af; margin-bottom: 0.5rem;">ℹ️ Low Medical Records Coverage</h3>
                    <p style="color: #1e3a8a;">Only <?= number_format(($totalRecords / max($totalPatients, 1)) * 100, 1) ?>% of patients have medical records</p>
                    <p style="color: #1e3a8a; margin-top: 0.5rem;"><strong>Solution:</strong> Encourage doctors to maintain detailed medical records.</p>
                </div>
            <?php endif; ?>

            <?php if ($lowDoctorPatientRatio <= 50 && $appointmentCompletionRate >= 70 && $pendingAppointments <= 10): ?>
                <div style="padding: 1.5rem; background: #d1fae5; border-left: 4px solid #10b981; border-radius: 8px;">
                    <h3 style="color: #065f46; margin-bottom: 0.5rem;">✅ System Operating Optimally</h3>
                    <p style="color: #064e3b;">All key metrics are within acceptable ranges. Continue monitoring for sustained performance.</p>
                </div>
            <?php endif; ?>
        </div>

        <div style="background: var(--bg-card); padding: 2rem; border-radius: 16px; box-shadow: var(--shadow-md);">
            <h2 style="margin-bottom: 1.5rem; color: var(--text-dark);">📋 Detailed Statistics</h2>
            <table>
                <thead>
                    <tr>
                        <th>Metric</th>
                        <th>Value</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><strong>Total System Users</strong></td>
                        <td><?= $totalUsers ?></td>
                        <td><span class="badge badge-success">Active</span></td>
                    </tr>
                    <tr>
                        <td><strong>Registered Patients</strong></td>
                        <td><?= $totalPatients ?></td>
                        <td><span class="badge badge-info">Registered</span></td>
                    </tr>
                    <tr>
                        <td><strong>Active Doctors</strong></td>
                        <td><?= $totalDoctors ?></td>
                        <td><span class="badge badge-success">Available</span></td>
                    </tr>
                    <tr>
                        <td><strong>Total Appointments</strong></td>
                        <td><?= $totalAppointments ?></td>
                        <td><span class="badge badge-info">Scheduled</span></td>
                    </tr>
                    <tr>
                        <td><strong>Completed Appointments</strong></td>
                        <td><?= $completedAppointments ?></td>
                        <td><span class="badge badge-success">Done</span></td>
                    </tr>
                    <tr>
                        <td><strong>Pending Appointments</strong></td>
                        <td><?= $pendingAppointments ?></td>
                        <td><span class="badge badge-warning">Awaiting</span></td>
                    </tr>
                    <tr>
                        <td><strong>Medical Records</strong></td>
                        <td><?= $totalRecords ?></td>
                        <td><span class="badge badge-info">Stored</span></td>
                    </tr>
                    <tr>
                        <td><strong>Bills Generated</strong></td>
                        <td><?= $totalBills ?></td>
                        <td><span class="badge badge-info">Processed</span></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <script>
    const colors = {
        primary: '#4169e1',
        success: '#10b981',
        warning: '#f59e0b',
        error: '#ef4444',
        info: '#0891b2',
        purple: '#8b5cf6',
    };

    // Status Chart
    new Chart(document.getElementById('statusChart'), {
        type: 'doughnut',
        data: {
            labels: <?= json_encode(array_column($statusData, 'status')) ?>,
            datasets: [{
                data: <?= json_encode(array_column($statusData, 'count')) ?>,
                backgroundColor: [colors.success, colors.warning, colors.info, colors.error],
                borderWidth: 0
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: { position: 'bottom' }
            }
        }
    });

    // Trend Chart
    new Chart(document.getElementById('trendChart'), {
        type: 'line',
        data: {
            labels: <?= json_encode(array_column($monthlyData, 'month')) ?>,
            datasets: [{
                label: 'Appointments',
                data: <?= json_encode(array_column($monthlyData, 'count')) ?>,
                borderColor: colors.primary,
                backgroundColor: 'rgba(65, 105, 225, 0.1)',
                tension: 0.4,
                fill: true
            }]
        },
        options: {
            responsive: true,
            scales: {
                y: { beginAtZero: true }
            }
        }
    });

    // Theme toggle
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
            location.reload();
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
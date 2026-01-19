<?php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../config.php';
require_login();
require_role('admin');
$user = current_user();
$csrf_token = generate_csrf_token();

// Fetch all patients
$stmt = $pdo->prepare("SELECT id, name, email FROM users WHERE role = 'patient' ORDER BY name");
$stmt->execute();
$patients = $stmt->fetchAll();

// Fetch recent bills
$stmt = $pdo->prepare("
    SELECT 
        b.id, b.amount, b.service_details, b.bill_date, b.payment_status,
        u.name as patient_name
    FROM billing b
    INNER JOIN users u ON b.patient_id = u.id
    ORDER BY b.created_at DESC
    LIMIT 10
");
$stmt->execute();
$recentBills = $stmt->fetchAll();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        die('Invalid CSRF token');
    }
    
    $patient_id = filter_var($_POST['patient_id'], FILTER_VALIDATE_INT);
    $amount = filter_var($_POST['amount'], FILTER_VALIDATE_FLOAT);
    $details = trim($_POST['details'] ?? '');
    
    if ($patient_id && $amount && $details) {
        try {
            $stmt = $pdo->prepare("INSERT INTO billing (patient_id, amount, service_details, bill_date, created_by) VALUES (?, ?, ?, CURDATE(), ?)");
            $stmt->execute([$patient_id, $amount, $details, $user['id']]);
            
            $success = "Bill generated successfully! Bill ID: " . $pdo->lastInsertId();
            
            // Refresh recent bills
            $stmt = $pdo->prepare("
                SELECT 
                    b.id, b.amount, b.service_details, b.bill_date, b.payment_status,
                    u.name as patient_name
                FROM billing b
                INNER JOIN users u ON b.patient_id = u.id
                ORDER BY b.created_at DESC
                LIMIT 10
            ");
            $stmt->execute();
            $recentBills = $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Bill creation error: " . $e->getMessage());
            $error = "Failed to generate bill. Please try again.";
        }
    } else {
        $error = "Please fill all fields correctly";
    }
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Billing System - Medi-Link</title>
    <link rel="stylesheet" href="<?= asset('css/dashboard.css') ?>">
    <style>
        .billing-layout {
            display: grid;
            grid-template-columns: 1fr 1.5fr;
            gap: 2rem;
            align-items: start;
        }
        
        .billing-form-card {
            background: var(--bg-card);
            padding: 2.5rem;
            border-radius: 16px;
            box-shadow: var(--shadow-lg);
            border-top: 4px solid var(--primary);
        }
        
        .billing-form-card h2 {
            color: var(--text-dark);
            margin-bottom: 1.5rem;
            font-size: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .recent-bills-card {
            background: var(--bg-card);
            padding: 2rem;
            border-radius: 16px;
            box-shadow: var(--shadow-md);
            max-height: 700px;
            overflow-y: auto;
        }
        
        .recent-bills-card h2 {
            color: var(--text-dark);
            margin-bottom: 1.5rem;
            font-size: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .bill-item {
            background: var(--bg-main);
            padding: 1.5rem;
            border-radius: 12px;
            margin-bottom: 1rem;
            border-left: 4px solid var(--primary);
            transition: var(--transition);
        }
        
        .bill-item:hover {
            transform: translateX(8px);
            box-shadow: var(--shadow-md);
        }
        
        .bill-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }
        
        .bill-id {
            font-weight: 700;
            color: var(--text-dark);
            font-size: 1.1rem;
        }
        
        .bill-amount {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--success);
        }
        
        .bill-details {
            color: var(--text-dark);
            font-size: 0.95rem;
            margin: 0.5rem 0;
            line-height: 1.6;
        }
        
        .bill-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 1rem;
            padding-top: 1rem;
            border-top: 1px solid var(--border);
        }
        
        .patient-name {
            color: var(--text-light);
            font-size: 0.9rem;
        }
        
        @media (max-width: 1024px) {
            .billing-layout {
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
            <a href="<?= url('admin/dashboard.php') ?>">Dashboard</a>
            <a href="<?= url('admin/create_bill.php') ?>" class="active">Billing</a>
            <a href="<?= url('admin/users.php') ?>">Users</a>
            <a href="<?= url('admin/reports.php') ?>">Reports</a>
            <a href="<?= url('admin/settings.php') ?>">Settings</a>
        </div>
        <div class="user-menu">
            <button class="theme-toggle" onclick="toggleTheme()">🌙</button>
            <span>Admin: <?= htmlspecialchars($user['name']) ?></span>
            <a href="<?= url('logout.php') ?>" class="btn-logout">Logout</a>
        </div>
    </nav>

    <div class="dashboard-container">
        <h1>💳 Billing System</h1>
        
        <?php if (isset($success)): ?>
            <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        
        <div class="billing-layout">
            <div class="billing-form-card">
                <h2>📝 Generate New Bill</h2>
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
                    
                    <div class="form-group">
                        <label>Select Patient</label>
                        <select name="patient_id" required>
                            <option value="">Choose a patient</option>
                            <?php foreach ($patients as $patient): ?>
                                <option value="<?= $patient['id'] ?>">
                                    <?= htmlspecialchars($patient['name']) ?> - <?= htmlspecialchars($patient['email']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Amount ($)</label>
                        <input type="number" name="amount" step="0.01" min="0" placeholder="0.00" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Service Details</label>
                        <textarea name="details" rows="5" placeholder="Enter detailed service description (e.g., Consultation, Lab Tests, X-Ray, Surgery, etc.)" required></textarea>
                    </div>
                    
                    <button type="submit" class="btn-primary">Generate Bill</button>
                </form>
            </div>

            <div class="recent-bills-card">
                <h2>📊 Recent Bills</h2>
                <?php if (empty($recentBills)): ?>
                    <div style="text-align: center; padding: 3rem; color: var(--text-light);">
                        <div style="font-size: 3rem; margin-bottom: 1rem;">💳</div>
                        <p>No bills generated yet</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($recentBills as $bill): ?>
                        <div class="bill-item">
                            <div class="bill-header">
                                <div class="bill-id">Bill #<?= $bill['id'] ?></div>
                                <div class="bill-amount">$<?= number_format($bill['amount'], 2) ?></div>
                            </div>
                            <div class="bill-details">
                                <?= htmlspecialchars($bill['service_details']) ?>
                            </div>
                            <div class="bill-meta">
                                <div class="patient-name">
                                    👤 <?= htmlspecialchars($bill['patient_name']) ?>
                                </div>
                                <span class="badge badge-<?= $bill['payment_status'] ?>">
                                    <?= ucfirst($bill['payment_status']) ?>
                                </span>
                            </div>
                            <div style="text-align: right; margin-top: 0.5rem; font-size: 0.85rem; color: var(--text-light);">
                                📅 <?= date('M d, Y', strtotime($bill['bill_date'])) ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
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
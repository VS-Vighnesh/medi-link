<?php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../config.php';
require_login();
require_role('patient');
$user = current_user();
$csrf_token = generate_csrf_token();

// Handle payment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'pay') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        die('Invalid CSRF token');
    }
    
    $bill_id = filter_var($_POST['bill_id'], FILTER_VALIDATE_INT);
    if ($bill_id) {
        try {
            // Update bill status to paid
            $stmt = $pdo->prepare("UPDATE billing SET payment_status = 'paid' WHERE id = ? AND patient_id = ?");
            $stmt->execute([$bill_id, $user['id']]);
            $success = "Payment successful! Bill #$bill_id has been marked as paid.";
        } catch (PDOException $e) {
            error_log("Payment error: " . $e->getMessage());
            $error = "Payment failed. Please try again.";
        }
    }
}

// Fetch patient's bills
$stmt = $pdo->prepare("
    SELECT b.*, u.name as admin_name
    FROM billing b
    LEFT JOIN users u ON b.created_by = u.id
    WHERE b.patient_id = ?
    ORDER BY b.bill_date DESC
");
$stmt->execute([$user['id']]);
$bills = $stmt->fetchAll();

// Calculate totals
$totalBilled = array_sum(array_column($bills, 'amount'));
$totalPaid = array_sum(array_map(function($bill) {
    return $bill['payment_status'] === 'paid' ? $bill['amount'] : 0;
}, $bills));
$totalPending = $totalBilled - $totalPaid;
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Bills - Medi-Link</title>
    <link rel="stylesheet" href="<?= asset('css/dashboard.css') ?>">
    <style>
        .billing-container {
            max-width: 1200px;
            margin: 0 auto;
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
            <a href="<?= url('patient/billing.php') ?>" class="active">Billing</a>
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
        <div class="billing-container">
            <h1>💳 My Bills</h1>

            <?php if (isset($success)): ?>
                <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
            <?php endif; ?>
            
            <?php if (isset($error)): ?>
                <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-number">$<?= number_format($totalBilled, 2) ?></div>
                    <div class="stat-label">💰 Total Billed</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number">$<?= number_format($totalPaid, 2) ?></div>
                    <div class="stat-label">✅ Paid</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number">$<?= number_format($totalPending, 2) ?></div>
                    <div class="stat-label">⏰ Pending</div>
                </div>
            </div>

            <?php if (empty($bills)): ?>
                <div class="empty-state">
                    <div class="empty-state-icon">💳</div>
                    <h2>No Bills Yet</h2>
                    <p>You don't have any bills at the moment.</p>
                </div>
            <?php else: ?>
                <div class="data-table">
                    <h2 style="margin-bottom: 1.5rem;">All Bills</h2>
                    <table>
                        <thead>
                            <tr>
                                <th>Bill ID</th>
                                <th>Date</th>
                                <th>Service Details</th>
                                <th>Amount</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($bills as $bill): ?>
                                <tr>
                                    <td><strong>#<?= $bill['id'] ?></strong></td>
                                    <td><?= date('M d, Y', strtotime($bill['bill_date'])) ?></td>
                                    <td><?= htmlspecialchars($bill['service_details']) ?></td>
                                    <td><strong>$<?= number_format($bill['amount'], 2) ?></strong></td>
                                    <td>
                                        <span class="badge badge-<?= $bill['payment_status'] ?>">
                                            <?= ucfirst($bill['payment_status']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($bill['payment_status'] === 'pending'): ?>
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
                                                <input type="hidden" name="action" value="pay">
                                                <input type="hidden" name="bill_id" value="<?= $bill['id'] ?>">
                                                <button type="submit" class="btn btn-success" onclick="return confirm('Proceed with payment of $<?= number_format($bill['amount'], 2) ?>?')">
                                                    Pay Now
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <button class="btn" onclick="alert('Receipt for Bill #<?= $bill['id'] ?>\nAmount: $<?= number_format($bill['amount'], 2) ?>\nStatus: Paid\nDate: <?= date('M d, Y', strtotime($bill['bill_date'])) ?>')">
                                                Receipt
                                            </button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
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
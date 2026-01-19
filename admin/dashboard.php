<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../auth.php';
require_login();
require_role('admin');
$user = current_user();
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Medi-Link</title>
    <link rel="stylesheet" href="<?= asset('css/dashboard.css') ?>">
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
        <h1>Admin Dashboard</h1>
        
        <div class="welcome-message" style="background: #e0f2f7; padding: 1.5rem; border-radius: 12px; margin-bottom: 2rem; border-left: 4px solid #17a2b8;">
            <h2 style="margin-bottom: 0.5rem; color: #17a2b8;">🔧 Welcome, <?= htmlspecialchars($user['name']) ?>!</h2>
            <p style="color: #64748b;">Manage the entire hospital management system from here.</p>
        </div>
        
        <div class="cards-grid">
            <div class="card">
                <h3>👥 User Management</h3>
                <p>Manage patients, doctors, and staff</p>
                <a href="<?= url('admin/users.php') ?>">Manage Users</a>
            </div>
            
            <div class="card">
                <h3>💳 Billing System</h3>
                <p>Create and manage patient bills</p>
                <a href="<?= url('admin/create_bill.php') ?>">Create Bill</a>
            </div>
            
            <div class="card">
                <h3>📊 Reports</h3>
                <p>View system analytics and reports</p>
                <a href="<?= url('admin/reports.php') ?>">View Reports</a>
            </div>
            
            <div class="card">
                <h3>⚙️ System Settings</h3>
                <p>Configure system preferences</p>
                <a href="<?= url('admin/settings.php') ?>">Go to Settings</a>
            </div>
        </div>
    </div>


    <!-- Add this EXACT script before </body> tag in EVERY dashboard page -->
    <script>
    (function() {
        'use strict';
        
        // Initialize theme on page load
        function initTheme() {
            const savedTheme = localStorage.getItem('medi-link-theme') || 'light';
            const html = document.documentElement;
            const themeBtn = document.querySelector('.theme-toggle');
            
            html.setAttribute('data-theme', savedTheme);
            if (themeBtn) {
                themeBtn.textContent = savedTheme === 'dark' ? '☀️' : '🌙';
            }
        }
        
        // Toggle theme function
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
            
            console.log('Theme changed to:', newTheme); // Debug
        };
        
        // Run on DOM ready
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initTheme);
        } else {
            initTheme();
        }
    })();
    </script>
</body>
</html>

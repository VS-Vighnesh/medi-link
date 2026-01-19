<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../auth.php';
require_login();
require_role('doctor');
$user = current_user();
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Doctor Dashboard - Medi-Link</title>
    <link rel="stylesheet" href="<?= asset('css/dashboard.css') ?>">
</head>
<body>
    <nav class="dashboard-nav">
        <a href="<?= url('home.php') ?>" class="logo" style="text-decoration: none; color: inherit;">
            <div class="logo-circle">M</div>
            <span>Medi<span>Link</span></span>
        </a>
        <div class="nav-menu">
            <a href="<?= url('doctor/dashboard.php') ?>">Dashboard</a>
            <a href="<?= url('doctor/view_patients.php') ?>">Patients</a>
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
        <h1>👨‍⚕️ Doctor Dashboard</h1>
        
        <div class="welcome-message" style="background: linear-gradient(135deg, #e0f2f7, #d1fae5); padding: 2rem; border-radius: 16px; margin-bottom: 2rem; border-left: 4px solid #17a2b8; box-shadow: 0 4px 12px rgba(0,0,0,0.08);">
            <h2 style="margin-bottom: 0.5rem; color: #0891b2; font-size: 1.8rem;">Welcome back, Dr. <?= htmlspecialchars($user['name']) ?>!</h2>
            <p style="color: #64748b; font-size: 1.05rem;">Manage your patients and appointments efficiently.</p>
        </div>
        
        <div class="cards-grid">
            <div class="card">
                <h3>👥 My Patients</h3>
                <p>View and manage patient records</p>
                <a href="<?= url('doctor/view_patients.php') ?>">View All Patients</a>
            </div>
            
            <div class="card">
                <h3>📅 Today's Appointments</h3>
                <p>Check your schedule for today</p>
                <a href="<?= url('doctor/appointments.php') ?>">View Schedule</a>
            </div>
            
            <div class="card">
                <h3>📊 Analytics</h3>
                <p>View patient statistics</p>
                <a href="<?= url('doctor/analytics.php') ?>">View Analytics</a>
            </div>
            
            <div class="card">
                <h3>⚙️ Settings</h3>
                <p>Manage your profile and preferences</p>
                <a href="<?= url('doctor/settings.php') ?>">Go to Settings</a>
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

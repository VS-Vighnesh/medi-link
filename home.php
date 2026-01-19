<?php
// Optional: Start session if needed for theme persistence
session_start();

// Get saved theme preference
$theme = $_SESSION['theme'] ?? 'light';
if (isset($_GET['theme'])) {
    $theme = $_GET['theme'] === 'dark' ? 'dark' : 'light';
    $_SESSION['theme'] = $theme;
}
?>
<!DOCTYPE html>
<html lang="en" <?= $theme === 'dark' ? 'data-theme="dark"' : '' ?>>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MediLink - Healthcare Management Simplified</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --primary: #17a2b8;
            --primary-dark: #138496;
            --text-dark: #2c3e50;
            --text-light: #6c757d;
            --bg-light: #f8f9fa;
        }

        [data-theme="dark"] {
            --text-dark: #e2e8f0;
            --text-light: #cbd5e0;
            --bg-light: #1a202c;
            background: #1a202c;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            line-height: 1.6;
            color: var(--text-dark);
            transition: background 0.3s, color 0.3s;
        }

        .navbar {
            background: white;
            padding: 1rem 8%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            position: sticky;
            top: 0;
            z-index: 1000;
            transition: all 0.3s ease;
        }

        .navbar:hover {
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }

        [data-theme="dark"] .navbar {
            background: #2d3748;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 1.5rem;
            font-weight: 700;
            cursor: pointer;
            transition: transform 0.3s ease;
            text-decoration: none;
            color: inherit;
        }

        .logo:hover {
            transform: scale(1.05);
        }

        .logo-circle {
            width: 45px;
            height: 45px;
            background: var(--primary);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 700;
            transition: all 0.5s ease;
        }

        .logo:hover .logo-circle {
            transform: rotate(360deg);
            box-shadow: 0 4px 12px rgba(23, 162, 184, 0.4);
        }

        .logo-text {
            color: var(--text-dark);
        }

        .logo-text span {
            color: var(--primary);
        }

        .nav-menu {
            display: flex;
            gap: 2.5rem;
            align-items: center;
        }

        .nav-menu a {
            text-decoration: none;
            color: var(--text-light);
            font-weight: 500;
            position: relative;
            padding: 0.5rem 0;
            transition: color 0.3s ease;
        }

        .nav-menu a::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 0;
            height: 2px;
            background: var(--primary);
            transition: width 0.3s ease;
        }

        .nav-menu a:hover {
            color: var(--primary);
        }

        .nav-menu a:hover::after {
            width: 100%;
        }

        .nav-actions {
            display: flex;
            gap: 1rem;
            align-items: center;
        }

        .theme-btn {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            border: none;
            background: var(--bg-light);
            cursor: pointer;
            font-size: 1.2rem;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.5s ease;
        }

        .theme-btn:hover {
            transform: rotate(180deg) scale(1.1);
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }

        .btn {
            padding: 0.6rem 1.5rem;
            border-radius: 6px;
            text-decoration: none;
            font-weight: 500;
            border: none;
            cursor: pointer;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
            display: inline-block;
        }

        .btn::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 0;
            height: 0;
            border-radius: 50%;
            background: rgba(255,255,255,0.3);
            transform: translate(-50%, -50%);
            transition: width 0.6s, height 0.6s;
        }

        .btn:hover::before {
            width: 300px;
            height: 300px;
        }

        .btn-signin {
            background: transparent;
            color: var(--text-dark);
        }

        .btn-signin:hover {
            background: var(--bg-light);
            transform: translateY(-2px);
        }

        .btn-primary {
            background: var(--primary);
            color: white;
            box-shadow: 0 2px 8px rgba(23, 162, 184, 0.2);
        }

        .btn-primary:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(23, 162, 184, 0.4);
        }

        .hero {
            text-align: center;
            padding: 4rem 8% 3rem;
            background: linear-gradient(180deg, #e0f2f7 0%, #ffffff 100%);
        }

        [data-theme="dark"] .hero {
            background: linear-gradient(180deg, #1e3a44 0%, #1a202c 100%);
        }

        .trust-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            background: white;
            padding: 0.5rem 1.2rem;
            border-radius: 50px;
            color: var(--primary);
            font-size: 0.9rem;
            margin-bottom: 2rem;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            animation: float 3s ease-in-out infinite;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-10px); }
        }

        [data-theme="dark"] .trust-badge {
            background: #2d3748;
        }

        .trust-dot {
            width: 8px;
            height: 8px;
            background: var(--primary);
            border-radius: 50%;
            animation: pulse 2s ease-in-out infinite;
        }

        @keyframes pulse {
            0%, 100% { transform: scale(1); opacity: 1; }
            50% { transform: scale(1.3); opacity: 0.7; }
        }

        .hero h1 {
            font-size: 3.5rem;
            line-height: 1.2;
            margin-bottom: 1.5rem;
            font-weight: 700;
            animation: fadeInUp 0.8s ease;
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .hero h1 span {
            color: var(--primary);
            position: relative;
        }

        .hero h1 span::after {
            content: '';
            position: absolute;
            bottom: -5px;
            left: 0;
            width: 100%;
            height: 3px;
            background: var(--primary);
            animation: underlineExpand 1s ease 0.5s both;
        }

        @keyframes underlineExpand {
            from { width: 0; }
            to { width: 100%; }
        }

        .hero-subtitle {
            font-size: 1.1rem;
            color: var(--text-light);
            max-width: 750px;
            margin: 0 auto 2rem;
            animation: fadeInUp 0.8s ease 0.2s both;
        }

        .hero-btns {
            display: flex;
            gap: 1rem;
            justify-content: center;
            margin: 2.5rem 0;
            animation: fadeInUp 0.8s ease 0.4s both;
        }

        .btn-large {
            padding: 0.9rem 2rem;
            font-size: 1rem;
        }

        .btn-outline {
            background: white;
            color: var(--primary);
            border: 2px solid var(--primary);
        }

        .btn-outline:hover {
            background: var(--primary);
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(23, 162, 184, 0.3);
        }

        .floating-notifications {
            display: flex;
            gap: 2rem;
            justify-content: center;
            margin: 3rem 0 2rem;
        }

        .notif-card {
            background: white;
            padding: 1.2rem 1.5rem;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
            display: flex;
            align-items: center;
            gap: 1rem;
            min-width: 200px;
            transition: all 0.3s ease;
            animation: slideInUp 0.6s ease both;
        }

        .notif-card:nth-child(1) { animation-delay: 0.6s; }
        .notif-card:nth-child(2) { animation-delay: 0.8s; }
        .notif-card:nth-child(3) { animation-delay: 1s; }

        @keyframes slideInUp {
            from {
                opacity: 0;
                transform: translateY(40px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .notif-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 8px 24px rgba(0,0,0,0.15);
        }

        [data-theme="dark"] .notif-card {
            background: #2d3748;
        }

        .notif-icon {
            width: 45px;
            height: 45px;
            background: #e0f2f7;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            transition: all 0.3s ease;
        }

        .notif-card:hover .notif-icon {
            transform: scale(1.2) rotate(10deg);
        }

        .notif-card:nth-child(3):hover .notif-icon {
            animation: spin360 0.6s ease-in-out;
        }

        @keyframes spin360 {
            from { transform: rotate(0deg) scale(1); }
            to { transform: rotate(360deg) scale(1.2); }
        }

        .notif-content h4 {
            font-size: 0.95rem;
            margin-bottom: 0.2rem;
        }

        .notif-content p {
            font-size: 0.85rem;
            color: var(--text-light);
        }

        .stats {
            display: flex;
            justify-content: center;
            gap: 6rem;
            margin-top: 3rem;
            padding: 2rem 0;
            border-top: 1px solid #e0e0e0;
        }

        .stat-item {
            text-align: center;
            transition: transform 0.3s ease;
        }

        .stat-item:hover {
            transform: scale(1.1);
        }

        .stat-number {
            font-size: 2.8rem;
            font-weight: 700;
            color: var(--text-dark);
            transition: color 0.3s ease;
        }

        .stat-item:hover .stat-number {
            color: var(--primary);
        }

        .stat-label {
            color: var(--text-light);
            margin-top: 0.3rem;
        }

        /* Features Section */
        .features-section {
            padding: 5rem 8%;
            background: white;
        }

        [data-theme="dark"] .features-section {
            background: #2d3748;
        }

        .section-badge {
            display: inline-block;
            background: #e0f2f7;
            color: var(--primary);
            padding: 0.4rem 1rem;
            border-radius: 50px;
            font-size: 0.9rem;
            font-weight: 600;
            margin-bottom: 1rem;
            transition: all 0.3s ease;
        }

        .section-badge:hover {
            transform: scale(1.05);
            box-shadow: 0 4px 12px rgba(23, 162, 184, 0.2);
        }

        .section-title {
            font-size: 2.5rem;
            text-align: center;
            margin-bottom: 1rem;
        }

        .section-title span {
            color: var(--primary);
        }

        .section-subtitle {
            text-align: center;
            color: var(--text-light);
            max-width: 700px;
            margin: 0 auto 3rem;
        }

        .features-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 2rem;
            margin-top: 3rem;
        }

        .feature-card {
            background: white;
            padding: 2rem;
            border-radius: 12px;
            border: 1px solid #e8e8e8;
            transition: all 0.4s ease;
            position: relative;
            overflow: hidden;
        }

        .feature-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(23, 162, 184, 0.1), transparent);
            transition: left 0.6s ease;
        }

        .feature-card:hover::before {
            left: 100%;
        }

        .feature-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 12px 28px rgba(0,0,0,0.12);
            border-color: var(--primary);
        }

        [data-theme="dark"] .feature-card {
            background: #1a202c;
            border-color: #4a5568;
        }

        .feature-icon {
            width: 55px;
            height: 55px;
            background: #e0f2f7;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            margin-bottom: 1.2rem;
            transition: all 0.4s ease;
        }

        .feature-card:hover .feature-icon {
            background: var(--primary);
            transform: scale(1.1) rotate(5deg);
        }

        .feature-card h3 {
            font-size: 1.25rem;
            margin-bottom: 0.8rem;
            transition: color 0.3s ease;
        }

        .feature-card:hover h3 {
            color: var(--primary);
        }

        .feature-card p {
            color: var(--text-light);
            line-height: 1.6;
        }

        /* How It Works Section */
        .how-section {
            padding: 5rem 8%;
            background: var(--bg-light);
        }

        .steps-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 2rem;
            margin-top: 3rem;
        }

        .step-card {
            background: white;
            padding: 2rem;
            border-radius: 12px;
            text-align: center;
            transition: all 0.3s ease;
            position: relative;
        }

        .step-card::after {
            content: '→';
            position: absolute;
            right: -1.5rem;
            top: 50%;
            transform: translateY(-50%);
            font-size: 2rem;
            color: var(--primary);
            opacity: 0.3;
        }

        .step-card:last-child::after {
            display: none;
        }

        .step-card:hover {
            transform: translateY(-8px) scale(1.02);
            box-shadow: 0 8px 24px rgba(0,0,0,0.12);
        }

        [data-theme="dark"] .step-card {
            background: #2d3748;
        }

        .step-number {
            width: 60px;
            height: 60px;
            background: var(--primary);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.5rem;
            font-weight: 700;
            margin: 0 auto 1.5rem;
            transition: all 0.3s ease;
        }

        .step-card:hover .step-number {
            transform: scale(1.2) rotate(360deg);
            box-shadow: 0 4px 16px rgba(23, 162, 184, 0.4);
        }

        .step-icon {
            font-size: 2rem;
            margin-bottom: 1rem;
            transition: transform 0.3s ease;
        }

        .step-card:hover .step-icon {
            transform: scale(1.2);
        }

        .step-card h3 {
            font-size: 1.15rem;
            margin-bottom: 0.8rem;
        }

        .step-card p {
            color: var(--text-light);
            font-size: 0.95rem;
        }

        /* Security Section */
        .security-section {
            padding: 5rem 8%;
            background: linear-gradient(180deg, #e0f2f7 0%, #ffffff 100%);
        }

        [data-theme="dark"] .security-section {
            background: linear-gradient(180deg, #1e3a44 0%, #1a202c 100%);
        }

        .security-content {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 4rem;
            align-items: center;
            margin-top: 3rem;
        }

        .security-visual {
            display: flex;
            justify-content: center;
            align-items: center;
            position: relative;
            height: 500px;
        }

        .shield-container {
            position: relative;
            width: 350px;
            height: 350px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .rotating-circle {
            position: absolute;
            width: 100%;
            height: 100%;
            border: 2px dashed var(--primary);
            border-radius: 50%;
            animation: rotate 20s linear infinite;
        }

        .rotating-circle.outer {
            width: 120%;
            height: 120%;
            animation-duration: 30s;
        }

        @keyframes rotate {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        .shield-circle {
            width: 280px;
            height: 280px;
            background: linear-gradient(135deg, var(--primary), #0dcaf0);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            z-index: 1;
            box-shadow: 0 20px 60px rgba(23, 162, 184, 0.3);
            transition: all 0.3s ease;
        }

        .shield-circle:hover {
            transform: scale(1.05);
            box-shadow: 0 25px 70px rgba(23, 162, 184, 0.5);
        }

        .shield-icon {
            font-size: 5rem;
            animation: floatShield 3s ease-in-out infinite;
        }

        @keyframes floatShield {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-15px); }
        }

        .security-badge {
            position: absolute;
            background: white;
            padding: 0.6rem 1.2rem;
            border-radius: 50px;
            box-shadow: 0 4px 16px rgba(0,0,0,0.1);
            font-weight: 600;
            font-size: 0.9rem;
            white-space: nowrap;
            transition: all 0.3s ease;
        }

        .security-badge:hover {
            transform: scale(1.1);
            box-shadow: 0 6px 20px rgba(0,0,0,0.2);
        }

        [data-theme="dark"] .security-badge {
            background: #2d3748;
        }

        .badge-1 { top: 10%; right: -10%; animation: fadeInRight 1s ease 0.5s both; }
        .badge-2 { bottom: 15%; left: -15%; animation: fadeInLeft 1s ease 0.7s both; }
        .badge-3 { top: 45%; right: -20%; animation: fadeInRight 1s ease 0.9s both; }

        @keyframes fadeInRight {
            from {
                opacity: 0;
                transform: translateX(-20px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        @keyframes fadeInLeft {
            from {
                opacity: 0;
                transform: translateX(20px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        .security-features {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }

        .security-item {
            display: flex;
            gap: 1.2rem;
            background: white;
            padding: 1.5rem;
            border-radius: 12px;
            border-left: 4px solid var(--primary);
            transition: all 0.3s ease;
        }

        .security-item:hover {
            transform: translateX(10px);
            box-shadow: 0 6px 20px rgba(0,0,0,0.1);
            border-left-width: 8px;
        }

        [data-theme="dark"] .security-item {
            background: #2d3748;
        }

        .security-item-icon {
            width: 50px;
            height: 50px;
            background: #e0f2f7;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            flex-shrink: 0;
            transition: all 0.3s ease;
        }

        .security-item:hover .security-item-icon {
            background: var(--primary);
            transform: rotate(360deg);
        }

        .security-item h3 {
            margin-bottom: 0.3rem;
        }

        .security-item p {
            color: var(--text-light);
            font-size: 0.95rem;
        }

        /* CTA Section */
        .cta-section {
            padding: 5rem 8%;
            background: var(--primary);
            color: white;
            text-align: center;
        }

        .cta-section h2 {
            font-size: 2.5rem;
            margin-bottom: 1rem;
            animation: fadeInUp 0.8s ease;
        }

        .cta-section p {
            font-size: 1.1rem;
            margin-bottom: 2rem;
            animation: fadeInUp 0.8s ease 0.2s both;
        }

        .cta-btns {
            display: flex;
            gap: 1rem;
            justify-content: center;
            animation: fadeInUp 0.8s ease 0.4s both;
        }

        .btn-white {
            background: white;
            color: var(--primary);
        }

        .btn-white:hover {
            background: #f8f9fa;
            transform: translateY(-4px);
            box-shadow: 0 8px 24px rgba(255,255,255,0.3);
        }

        .btn-outline-white {
            background: transparent;
            color: white;
            border: 2px solid white;
        }

        .btn-outline-white:hover {
            background: white;
            color: var(--primary);
            transform: translateY(-4px);
        }

        .cta-note {
            margin-top: 1.5rem;
            font-size: 0.9rem;
            opacity: 0.9;
        }

        /* Footer */
        footer {
            background: #2c3e50;
            color: white;
            padding: 3rem 8% 1.5rem;
        }

        .footer-grid {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr 1fr 1fr;
            gap: 3rem;
            margin-bottom: 2rem;
        }

        .footer-brand p {
            color: #95a5a6;
            margin: 1rem 0;
            line-height: 1.8;
        }

        .footer-col h4 {
            margin-bottom: 1rem;
            font-size: 1.1rem;
        }

        .footer-col ul {
            list-style: none;
        }

        .footer-col li {
            margin-bottom: 0.7rem;
        }

        .footer-col a {
            color: #95a5a6;
            text-decoration: none;
            transition: all 0.3s ease;
            position: relative;
            display: inline-block;
        }

        .footer-col a::after {
            content: '';
            position: absolute;
            bottom: -2px;
            left: 0;
            width: 0;
            height: 1px;
            background: white;
            transition: width 0.3s ease;
        }

        .footer-col a:hover {
            color: white;
            transform: translateX(5px);
        }

        .footer-col a:hover::after {
            width: 100%;
        }

        .footer-bottom {
            border-top: 1px solid #34495e;
            padding-top: 1.5rem;
            text-align: center;
            color: #95a5a6;
        }

        @media (max-width: 768px) {
            .hero h1 {
                font-size: 2rem;
            }
            
            .floating-notifications {
                flex-direction: column;
                align-items: center;
            }
            
            .stats {
                flex-direction: column;
                gap: 2rem;
            }
            
            .nav-menu {
                display: none;
            }

            .features-grid {
                grid-template-columns: 1fr;
            }

            .steps-grid {
                grid-template-columns: 1fr;
            }

            .step-card::after {
                display: none;
            }

            .security-content {
                grid-template-columns: 1fr;
            }

            .footer-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <a href="#home" class="logo">
            <div class="logo-circle">M</div>
            <div class="logo-text">Medi<span>Link</span></div>
        </a>
        <div class="nav-menu">
            <a href="#features">Features</a>
            <a href="#how">How It Works</a>
            <a href="#security">Security</a>
            <a href="#contact">Contact</a>
        </div>
        <div class="nav-actions">
            <button class="theme-btn" onclick="toggleTheme()" id="themeBtn">
                <?= $theme === 'dark' ? '☀️' : '🌙' ?>
            </button>
            <a href="login.html" class="btn btn-signin">Sign In</a>
            <a href="register.html" class="btn btn-primary">Get Started</a>
        </div>
    </nav>

    <section id="home" class="hero">
        <div class="trust-badge">
            <div class="trust-dot"></div>
            Trusted by 500+ Healthcare Providers
        </div>

        <h1>Healthcare Management,<br><span>Simplified</span></h1>

        <p class="hero-subtitle">A secure, web-based platform that centralizes patient records, automates appointment scheduling, and streamlines hospital operations for modern healthcare.</p>

        <div class="hero-btns">
            <a href="register.html" class="btn btn-primary btn-large">Start Free Trial</a>
            <a href="#demo" class="btn btn-outline btn-large">Watch Demo</a>
        </div>

        <div class="floating-notifications">
            <div class="notif-card">
                <div class="notif-icon">📅</div>
                <div class="notif-content">
                    <h4>Appointment Booked</h4>
                    <p>Dr. Smith • 2:30 PM</p>
                </div>
            </div>
            <div class="notif-card">
                <div class="notif-icon">⚡</div>
                <div class="notif-content">
                    <h4>Records Updated</h4>
                    <p>Real-time sync</p>
                </div>
            </div>
            <div class="notif-card">
                <div class="notif-icon">🔒</div>
                <div class="notif-content">
                    <h4>Data Encrypted</h4>
                    <p>256-bit SSL Security</p>
                </div>
            </div>
        </div>

        <div class="stats">
            <div class="stat-item">
                <div class="stat-number">50K+</div>
                <div class="stat-label">Patients Served</div>
            </div>
            <div class="stat-item">
                <div class="stat-number">1M+</div>
                <div class="stat-label">Records Managed</div>
            </div>
            <div class="stat-item">
                <div class="stat-number">99.9%</div>
                <div class="stat-label">Uptime Guarantee</div>
            </div> 
        </div>
    </section>

    <section id="features" class="features-section">
        <div style="text-align: center;">
            <span class="section-badge">Features</span>
            <h2 class="section-title">Everything You Need for <span>Modern Healthcare</span></h2>
            <p class="section-subtitle">Medi-Link provides a comprehensive suite of tools designed to streamline hospital operations and enhance patient care.</p>
        </div>

        <div class="features-grid">
            <div class="feature-card">
                <div class="feature-icon">💾</div>
                <h3>Centralized Database</h3>
                <p>Securely store and manage all patient medical records in one unified platform, accessible to authorized personnel anytime.</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">📅</div>
                <h3>Smart Scheduling</h3>
                <p>Automate appointment booking with real-time availability, allowing patients to schedule, cancel, or reschedule online.</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">🛡️</div>
                <h3>Role-Based Access</h3>
                <p>Secure login system for patients, doctors, and administrators with customized access levels and permissions.</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">📋</div>
                <h3>Complete Medical History</h3>
                <p>Doctors can view a patient's entire medical history in a single interface for better diagnosis and care.</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">👥</div>
                <h3>Patient Portal</h3>
                <p>Empower patients with self-service registration, appointment management, and access to their health records.</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">🕐</div>
                <h3>Real-Time Updates</h3>
                <p>Instant synchronization across all systems ensures everyone has access to the latest patient information.</p>
            </div>
        </div>
    </section>

    <section id="how" class="how-section">
        <div style="text-align: center;">
            <span class="section-badge">How It Works</span>
            <h2 class="section-title">Simple Steps to <span>Better Healthcare</span></h2>
            <p class="section-subtitle">Getting started with Medi-Link is easy. Follow these simple steps to transform your healthcare experience.</p>
        </div>

        <div class="steps-grid">
            <div class="step-card">
                <div class="step-number">01</div>
                <div class="step-icon">👤</div>
                <h3>Register Your Account</h3>
                <p>Patients can quickly create an account with basic information. Doctors and admins are onboarded by the hospital.</p>
            </div>
            <div class="step-card">
                <div class="step-number">02</div>
                <div class="step-icon">🔐</div>
                <h3>Secure Login</h3>
                <p>Access the platform through our secure, role-based authentication system with encrypted credentials.</p>
            </div>
            <div class="step-card">
                <div class="step-number">03</div>
                <div class="step-icon">📅</div>
                <h3>Book Appointments</h3>
                <p>Browse available slots, select your preferred doctor and time, and confirm your appointment instantly.</p>
            </div>
            <div class="step-card">
                <div class="step-number">04</div>
                <div class="step-icon">📋</div>
                <h3>Manage Records</h3>
                <p>Doctors update medical records in real-time, while patients can view their complete health history anytime.</p>
            </div>
        </div>
    </section>

    <section id="security" class="security-section">
        <div style="text-align: center;">
            <span class="section-badge">Security First</span>
            <h2 class="section-title">Your Data is <span>Protected</span></h2>
            <p class="section-subtitle">We understand the sensitivity of medical data. That's why Medi-Link is built with security at its core, ensuring your information is always safe and private.</p>
        </div>

        <div class="security-content">
            <div class="security-features">
                <div class="security-item">
                    <div class="security-item-icon">🔒</div>
                    <div>
                        <h3>256-bit Encryption</h3>
                        <p>All data is encrypted using industry-standard AES-256 encryption.</p>
                    </div>
                </div>
                <div class="security-item">
                    <div class="security-item-icon">👁️</div>
                    <div>
                        <h3>HIPAA Compliant</h3>
                        <p>We follow strict healthcare data protection regulations.</p>
                    </div>
                </div>
                <div class="security-item">
                    <div class="security-item-icon">💾</div>
                    <div>
                        <h3>Secure Servers</h3>
                        <p>Data stored in SOC 2 certified data centers with 99.99% uptime.</p>
                    </div>
                </div>
            </div>

            <div class="security-visual">
                <div class="shield-container">
                    <div class="rotating-circle outer"></div>
                    <div class="rotating-circle"></div>
                    <div class="shield-circle">
                        <div class="shield-icon">🛡️</div>
                    </div>
                    <div class="security-badge badge-1">SSL Secured</div>
                    <div class="security-badge badge-2">Encrypted</div>
                    <div class="security-badge badge-3">Protected</div>
                </div>
            </div>
        </div>
    </section>

    <section id="contact" class="cta-section">
        <h2>Ready to Transform Your Healthcare Management?</h2>
        <p>Join thousands of healthcare providers who trust Medi-Link to streamline their operations and deliver better patient care.</p>
        <div class="cta-btns">
            <a href="register.html" class="btn btn-white btn-large">Get Started Free</a>
            <a href="#demo" class="btn btn-outline-white btn-large">Schedule a Demo</a>
        </div>
        <p class="cta-note">No credit card required • Free 14-day trial • Cancel anytime</p>
    </section>

    <footer>
        <div class="footer-grid">
            <div class="footer-brand">
                <div class="logo" style="margin-bottom: 1rem;">
                    <div class="logo-circle">M</div>
                    <div class="logo-text">Medi<span>Link</span></div>
                </div>
                <p>A secure, web-based platform designed to serve as a comprehensive, integrated solution for hospital management.</p>
                <p>📧 contact@medilink.com<br>📞 +1 (234) 567-890<br>📍 123 Healthcare Ave, Medical City</p>
            </div>
            <div class="footer-col">
                <h4>Product</h4>
                <ul>
                    <li><a href="#features">Features</a></li>
                    <li><a href="#how">How it Works</a></li>
                    <li><a href="#security">Security</a></li>
                    <li><a href="#">Pricing</a></li>
                </ul>
            </div>
            <div class="footer-col">
                <h4>Company</h4>
                <ul>
                    <li><a href="#">About Us</a></li>
                    <li><a href="#">Careers</a></li>
                    <li><a href="#">Blog</a></li>
                    <li><a href="#">Press</a></li>
                </ul>
            </div>
            <div class="footer-col">
                <h4>Support</h4>
                <ul>
                    <li><a href="#">Help Center</a></li>
                    <li><a href="#contact">Contact Us</a></li>
                    <li><a href="#">Documentation</a></li>
                    <li><a href="#">System Status</a></li>
                </ul>
            </div>
            <div class="footer-col">
                <h4>Legal</h4>
                <ul>
                    <li><a href="#">Privacy Policy</a></li>
                    <li><a href="#">Terms of Service</a></li>
                    <li><a href="#">HIPAA Compliance</a></li>
                    <li><a href="#">Cookie Policy</a></li>
                </ul>
            </div>
        </div>
        <div class="footer-bottom">
            <p>© 2025 Medi-Link. All rights reserved. | Made with ❤️ for better healthcare</p>
        </div>
    </footer>
    
    <script>
        function toggleTheme() {
            const html = document.documentElement;
            const themeBtn = document.getElementById('themeBtn');
            const currentTheme = html.getAttribute("data-theme");
            
            if (currentTheme === "dark") {
                html.removeAttribute("data-theme");
                themeBtn.textContent = "🌙";
                fetch('?theme=light');
            } else {
                html.setAttribute("data-theme", "dark");
                themeBtn.textContent = "☀️";
                fetch('?theme=dark');
            }
        }

        // Smooth scrolling for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });
    </script>
</body> 
</html>
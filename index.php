<?php
session_start();
if (isset($_SESSION['user_id'])) {
    $role = $_SESSION['role'];
    header("Location: dashboard_{$role}.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EduQuiz - Belajar Seru Bersama Kiko!</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        :root {
            --primary: #6C63FF;
            --secondary: #4ECDC4;
            --accent: #FFD166;
            --soft-bg: #F0F4F8;
        }

        /* Full Screen & Prevent Scroll */
        html, body {
            height: 100%;
            margin: 0;
            padding: 0;
            overflow: hidden;
            font-family: 'Nunito', sans-serif;
            background-color: var(--soft-bg);
        }
        
        /* Animated Background Blobs */
        .blob-container {
            position: absolute;
            width: 100%;
            height: 100%;
            z-index: 0;
            overflow: hidden;
        }

        .blob {
            position: absolute;
            width: 500px;
            height: 500px;
            background: linear-gradient(135deg, rgba(108, 99, 255, 0.2) 0%, rgba(78, 205, 196, 0.2) 100%);
            filter: blur(80px);
            border-radius: 50%;
            animation: move 20s infinite alternate;
        }

        .blob-1 { top: -10%; left: -10%; }
        .blob-2 { bottom: -10%; right: -10%; background: rgba(255, 107, 107, 0.15); animation-delay: -5s; }

        @keyframes move {
            from { transform: translate(0, 0) scale(1); }
            to { transform: translate(100px, 50px) scale(1.1); }
        }

        .landing-page {
            position: relative;
            z-index: 1;
            height: 100vh;
            display: flex;
            flex-direction: column;
        }

        /* Glass Navbar */
        .landing-navbar {
            padding: 20px 8%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(15px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.3);
        }

        .navbar-brand {
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
            font-family: 'Fredoka', sans-serif;
            font-size: 1.8rem;
            font-weight: 700;
            color: #2D3436;
        }

        .navbar-brand img { height: 45px; transition: 0.3s; }
        .navbar-brand:hover img { transform: rotate(15deg) scale(1.1); }

        /* Hero Section */
        .landing-main {
            flex: 1;
            display: flex;
            align-items: center;
            padding: 0 8%;
        }

        .landing-content {
            display: grid;
            grid-template-columns: 1.2fr 0.8fr;
            gap: 40px;
            width: 100%;
        }

        .landing-text h1 {
            font-family: 'Fredoka', sans-serif;
            font-size: 4rem;
            line-height: 1.1;
            color: #2D3436;
            margin-bottom: 25px;
        }

        .landing-text h1 span {
            color: var(--primary);
            background: linear-gradient(120deg, transparent 0%, transparent 50%, #FFD166 50%);
            background-size: 100% 200%;
            background-position: 0 5%;
        }

        .landing-text p {
            font-size: 1.3rem;
            color: #636E72;
            line-height: 1.6;
            margin-bottom: 35px;
            max-width: 600px;
        }

        /* Buttons Custom */
        .btn-group { display: flex; gap: 20px; }
        
        .btn-main {
            padding: 18px 35px;
            border-radius: 50px;
            font-weight: 800;
            font-size: 1.1rem;
            text-decoration: none;
            transition: 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            box-shadow: 0 10px 20px rgba(108, 99, 255, 0.3);
        }

        .btn-start { background: var(--primary); color: white; }
        .btn-start:hover { transform: scale(1.05) translateY(-5px); box-shadow: 0 15px 25px rgba(108, 99, 255, 0.4); }

        .btn-outline-custom { 
            border: 2px solid var(--primary); 
            color: var(--primary); 
            background: transparent;
        }
        .btn-outline-custom:hover { background: var(--primary); color: white; }

        /* Feature Badge */
        .feature-badges {
            display: flex;
            gap: 25px;
            margin-top: 50px;
        }

        .f-badge {
            display: flex;
            align-items: center;
            gap: 10px;
            background: white;
            padding: 10px 20px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            font-weight: 700;
            font-size: 0.9rem;
        }

        /* Character Image Area */
        .landing-image {
            position: relative;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .kiko-circle {
            position: absolute;
            width: 400px;
            height: 400px;
            background: white;
            border-radius: 50%;
            box-shadow: 0 20px 40px rgba(0,0,0,0.05);
            z-index: -1;
        }

        .kiko-img {
            width: 100%;
            max-width: 450px;
            animation: floatKiko 4s ease-in-out infinite;
        }

        @keyframes floatKiko {
            0%, 100% { transform: translateY(0) rotate(0deg); }
            50% { transform: translateY(-20px) rotate(2deg); }
        }

        .floating-icon {
            position: absolute;
            background: white;
            width: 60px;
            height: 60px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            font-size: 1.5rem;
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
            animation: floatIcon 3s infinite ease-in-out;
        }

        @keyframes floatIcon {
            0%, 100% { transform: translate(0, 0); }
            50% { transform: translate(-10px, -10px); }
        }

        /* Footer */
        .landing-footer {
            padding: 20px;
            text-align: center;
            font-size: 0.9rem;
            color: #636E72;
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
        }

        /* Mobile Responsive */
        @media (max-width: 968px) {
            html, body { overflow: auto; }
            .landing-content { grid-template-columns: 1fr; text-align: center; padding-top: 50px; }
            .landing-text h1 { font-size: 2.8rem; }
            .btn-group { justify-content: center; }
            .feature-badges { justify-content: center; flex-wrap: wrap; }
            .landing-image { order: -1; margin-bottom: 30px; }
            .kiko-circle { width: 250px; height: 250px; }
        }
    </style>
</head>
<body>
    <div class="blob-container">
        <div class="blob blob-1"></div>
        <div class="blob blob-2"></div>
    </div>

    <div class="landing-page">
        <nav class="landing-navbar">
            <a href="index.php" class="navbar-brand">
                <img src="assets/images/kiko_happy.svg" alt="Kiko">
                <span>EduQuiz</span>
            </a>
            </nav>

        <main class="landing-main">
            <div class="landing-content">
                <div class="landing-text">
                    <h1>Belajar Jadi <span>Petualangan</span> Seru! </h1>
                    <p>
                        Bantu Kiko si Rubah mengumpulkan pengetahuan! Selesaikan kuis interaktif, kumpulkan bintang, dan jadilah juara kelas dengan cara yang menyenangkan.
                    </p>
                    <div class="btn-group">
                        <a href="login.php" class="btn-main btn-start">Mulai Belajar 🚀</a>
                        <a href="register_siswa.php" class="btn-main btn-outline-custom">Daftar Akun ✨</a>
                    </div>

                    <div class="feature-badges">
                        <div class="f-badge"><span>🎮</span> Game Seru</div>
                        <div class="f-badge"><span>🏆</span> Papan Skor</div>
                        <div class="f-badge"><span>📚</span> Materi SD</div>
                    </div>
                </div>

                <div class="landing-image">
                    <div class="kiko-circle"></div>
                    <img src="assets/images/kiko_excited.svg" alt="Kiko" class="kiko-img">
                    
                    <div class="floating-icon" style="top: 0; right: 10%;">⭐</div>
                    <div class="floating-icon" style="bottom: 20%; left: 0; animation-delay: 0.5s;">💡</div>
                    <div class="floating-icon" style="top: 40%; right: -5%; animation-delay: 1s;">🎨</div>
                </div>
            </div>
        </main>

        <footer class="landing-footer">
            Dibuat dengan ❤️ untuk Masa Depan Indonesia
        </footer>
    </div>

    <script src="assets/js/main.js"></script>
</body>
</html>
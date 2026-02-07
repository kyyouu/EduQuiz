<?php
/**
 * EduQuiz - Configuration File
 * Database connection and session setup
 */

// Start session
session_start();

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'eduquiz');
define('DB_USER', 'root');
define('DB_PASS', '');

// Create database connection
try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
} catch (PDOException $e) {
    die("Koneksi database gagal: " . $e->getMessage());
}

// Helper function: Check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Helper function: Check user role
function checkRole($allowedRoles) {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit;
    }
    
    if (!in_array($_SESSION['role'], $allowedRoles)) {
        header('Location: login.php?error=unauthorized');
        exit;
    }
}

// Helper function: Get current user data
function getCurrentUser($pdo) {
    if (!isLoggedIn()) {
        return null;
    }
    
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch();
}

// Helper function: Sanitize input
function sanitize($input) {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

// Helper function: Calculate level from points
function calculateLevel($poin) {
    if ($poin >= 500) return 5;
    if ($poin >= 300) return 4;
    if ($poin >= 150) return 3;
    if ($poin >= 50) return 2;
    return 1;
}

// Helper function: Get level badge name
function getLevelBadge($level) {
    $badges = [
        1 => '🌱 Pemula',
        2 => '⭐ Bintang',
        3 => '🏆 Juara',
        4 => '🎯 Master',
        5 => '👑 Legenda'
    ];
    return $badges[$level] ?? $badges[1];
}
?>

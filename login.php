<?php
require_once 'config.php';

// Redirect if already logged in
if (isLoggedIn()) {
    $role = $_SESSION['role'];
    header("Location: dashboard_{$role}.php");
    exit;
}

$error = '';
$success = '';

// Handle login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitize($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = sanitize($_POST['role'] ?? '');
    
    if (empty($username) || empty($password) || empty($role)) {
        $error = 'Harap isi semua field!';
    } else {
        // Determine login field based on role
        if ($role === 'siswa') {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE nisn = ? AND role = 'siswa'");
        } else {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND role = ?");
        }
        
        if ($role === 'siswa') {
            $stmt->execute([$username]);
        } else {
            $stmt->execute([$username, $role]);
        }
        
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['nama'] = $user['nama'];
            
            header("Location: dashboard_{$role}.php");
            exit;
        } else {
            $error = 'Username atau password salah!';
        }
    }
}

// Check for registration success
if (isset($_GET['registered'])) {
    $success = 'Registrasi berhasil! Silakan login.';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - EduQuiz</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="auth-container">
        <div class="auth-box animate-pop">
            <div class="auth-header">
                <img src="assets/images/kiko_waving.svg" alt="Kiko" class="auth-logo">
                <h1 class="auth-title">Selamat Datang! 👋</h1>
                <p class="auth-subtitle">Masuk ke EduQuiz untuk mulai belajar</p>
            </div>

            <?php if ($error): ?>
            <div class="alert alert-error">
                <span class="alert-icon">❌</span>
                <?= htmlspecialchars($error) ?>
            </div>
            <?php endif; ?>

            <?php if ($success): ?>
            <div class="alert alert-success">
                <span class="alert-icon">✅</span>
                <?= htmlspecialchars($success) ?>
            </div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="form-group">
                    <label class="form-label">Pilih Peran</label>
                    <div class="role-selector">
                        <div class="role-option">
                            <input type="radio" name="role" id="role_siswa" value="siswa" checked>
                            <label for="role_siswa">
                                <span class="role-icon">👧</span>
                                <span class="role-name">Siswa</span>
                            </label>
                        </div>
                        <div class="role-option">
                            <input type="radio" name="role" id="role_guru" value="guru">
                            <label for="role_guru">
                                <span class="role-icon">👨‍🏫</span>
                                <span class="role-name">Guru</span>
                            </label>
                        </div>
                        <div class="role-option">
                            <input type="radio" name="role" id="role_ortu" value="orang_tua">
                            <label for="role_ortu">
                                <span class="role-icon">👨‍👩‍👧</span>
                                <span class="role-name">Orang Tua</span>
                            </label>
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Username</label>
                    <input type="text" name="username" class="form-control" placeholder="NISN (Siswa) atau Email" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Password</label>
                    <input type="password" name="password" class="form-control" placeholder="Masukkan password" required>
                </div>

                <button type="submit" class="btn btn-primary btn-lg" style="width: 100%;">
                    Masuk 🚀
                </button>
            </form>

            <div class="auth-footer">
                <p>Belum punya akun?</p>
                <div style="display: flex; gap: 10px; justify-content: center; flex-wrap: wrap; margin-top: 12px;">
                    <a href="register_siswa.php" class="btn btn-sm btn-outline">👧 Siswa</a>
                    <a href="register_guru.php" class="btn btn-sm btn-outline">👨‍🏫 Guru</a>
                    <a href="register_orangtua.php" class="btn btn-sm btn-outline">👨‍👩‍👧 Orang Tua</a>
                </div>
            </div>
        </div>
    </div>

    <script src="assets/js/main.js"></script>
</body>
</html>

<?php
require_once 'config.php';

// Redirect if already logged in
if (isLoggedIn()) {
    header('Location: dashboard_orangtua.php');
    exit;
}

$error = '';
$success = '';

// Handle registration
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = sanitize($_POST['nama'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $nisn_anak = sanitize($_POST['nisn_anak'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Validation
    if (empty($nama) || empty($email) || empty($nisn_anak) || empty($password) || empty($confirm_password)) {
        $error = 'Semua field wajib harus diisi!';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid!';
    } elseif (strlen($password) < 6) {
        $error = 'Password minimal 6 karakter!';
    } elseif ($password !== $confirm_password) {
        $error = 'Konfirmasi password tidak cocok!';
    } else {
        // Check if email already exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $error = 'Email sudah terdaftar!';
        } else {
            // Find child by NISN
            $stmt = $pdo->prepare("SELECT id, nama FROM users WHERE nisn = ? AND role = 'siswa'");
            $stmt->execute([$nisn_anak]);
            $anak = $stmt->fetch();
            
            if (!$anak) {
                $error = 'NISN anak tidak ditemukan! Pastikan anak sudah terdaftar.';
            } else {
                // Insert new parent user
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                
                $stmt = $pdo->prepare("
                    INSERT INTO users (nama, email, id_anak, password, role, created_at) 
                    VALUES (?, ?, ?, ?, 'orang_tua', NOW())
                ");
                
                try {
                    $stmt->execute([
                        $nama,
                        $email,
                        $anak['id'],
                        $hashedPassword
                    ]);
                    
                    header('Location: login.php?success=1');
                    exit;
                } catch (PDOException $e) {
                    $error = 'Terjadi kesalahan. Silakan coba lagi.';
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Orang Tua - EduQuiz</title>
    <meta name="description" content="Daftar sebagai orang tua di EduQuiz dan pantau progres belajar anak Anda!">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="auth-container">
        <div class="auth-box">
            <div class="auth-header">
                <a href="index.php">
                    <img src="assets/images/kiko_happy.svg" alt="Kiko" class="auth-logo">
                </a>
                <h1 class="auth-title">Daftar Orang Tua 👨‍👩‍👧</h1>
                <p class="auth-subtitle">Pantau perkembangan belajar anak Anda</p>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-error">
                    <span class="alert-icon">❌</span>
                    <?= sanitize($error) ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="register_orangtua.php">
                <div class="form-group">
                    <label for="nama" class="form-label">Nama Lengkap *</label>
                    <input type="text" id="nama" name="nama" class="form-control" 
                           placeholder="Contoh: Pak Santoso" 
                           value="<?= isset($_POST['nama']) ? sanitize($_POST['nama']) : '' ?>" required>
                </div>

                <div class="form-group">
                    <label for="email" class="form-label">Email *</label>
                    <input type="email" id="email" name="email" class="form-control" 
                           placeholder="contoh@email.com" 
                           value="<?= isset($_POST['email']) ? sanitize($_POST['email']) : '' ?>" required>
                </div>

                <div class="form-group">
                    <label for="nisn_anak" class="form-label">NISN Anak *</label>
                    <input type="text" id="nisn_anak" name="nisn_anak" class="form-control" 
                           placeholder="Masukkan NISN anak yang ingin dipantau" maxlength="20"
                           value="<?= isset($_POST['nisn_anak']) ? sanitize($_POST['nisn_anak']) : '' ?>" required>
                    <small style="color: var(--dark-gray); font-size: 0.9rem;">
                        ⚠️ Anak harus sudah terdaftar sebagai siswa terlebih dahulu
                    </small>
                </div>

                <div class="form-group">
                    <label for="password" class="form-label">Password *</label>
                    <input type="password" id="password" name="password" class="form-control" 
                           placeholder="Minimal 6 karakter" minlength="6" required>
                </div>

                <div class="form-group">
                    <label for="confirm_password" class="form-label">Konfirmasi Password *</label>
                    <input type="password" id="confirm_password" name="confirm_password" class="form-control" 
                           placeholder="Ketik ulang password" required>
                </div>

                <button type="submit" class="btn btn-danger" style="width: 100%; background: linear-gradient(135deg, var(--primary-pink), #E85555);">
                    👪 Daftar sebagai Orang Tua
                </button>
            </form>

            <div class="auth-footer">
                <p>Sudah punya akun? <a href="login.php">Masuk di sini</a></p>
                <p style="margin-top: 15px; font-size: 0.95rem;">
                    Daftar sebagai: 
                    <a href="register_siswa.php">Siswa</a> • 
                    <a href="register_guru.php">Guru</a>
                </p>
            </div>
        </div>
    </div>

    <script src="assets/js/main.js"></script>
</body>
</html>

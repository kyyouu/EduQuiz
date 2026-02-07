<?php
require_once 'config.php';

// Redirect if already logged in
if (isLoggedIn()) {
    header('Location: dashboard_siswa.php');
    exit;
}

$error = '';
$success = '';

// Handle registration
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = sanitize($_POST['nama'] ?? '');
    $nisn = sanitize($_POST['nisn'] ?? '');
    $kelas = sanitize($_POST['kelas'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Validation
    if (empty($nama) || empty($kelas) || empty($password) || empty($confirm_password)) {
        $error = 'Semua field wajib harus diisi!';
    } elseif (strlen($password) < 6) {
        $error = 'Password minimal 6 karakter!';
    } elseif ($password !== $confirm_password) {
        $error = 'Konfirmasi password tidak cocok!';
    } else {
        // Check if NISN already exists (if provided)
        if (!empty($nisn)) {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE nisn = ?");
            $stmt->execute([$nisn]);
            if ($stmt->fetch()) {
                $error = 'NISN sudah terdaftar!';
            }
        }
        
        if (empty($error)) {
            // Insert new user
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            
            $stmt = $pdo->prepare("
                INSERT INTO users (nama, nisn, kelas, password, role, total_poin, level, created_at) 
                VALUES (?, ?, ?, ?, 'siswa', 0, 1, NOW())
            ");
            
            try {
                $stmt->execute([
                    $nama,
                    !empty($nisn) ? $nisn : null,
                    $kelas,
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
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Siswa - EduQuiz</title>
    <meta name="description" content="Daftar sebagai siswa di EduQuiz dan mulai belajar bersama Kiko!">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="auth-container">
        <div class="auth-box">
            <div class="auth-header">
                <a href="index.php">
                    <img src="assets/images/kiko_excited.svg" alt="Kiko" class="auth-logo">
                </a>
                <h1 class="auth-title">Daftar Siswa 👧</h1>
                <p class="auth-subtitle">Ayo bergabung dan belajar seru bersama Kiko!</p>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-error">
                    <span class="alert-icon">❌</span>
                    <?= sanitize($error) ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="register_siswa.php">
                <div class="form-group">
                    <label for="nama" class="form-label">Nama Lengkap *</label>
                    <input type="text" id="nama" name="nama" class="form-control" 
                           placeholder="Contoh: Budi Santoso" 
                           value="<?= isset($_POST['nama']) ? sanitize($_POST['nama']) : '' ?>" required>
                </div>

                <div class="form-group">
                    <label for="kelas" class="form-label">Kelas *</label>
                    <select id="kelas" name="kelas" class="form-control" required>
                        <option value="">Pilih Kelas</option>
                        <option value="1" <?= (isset($_POST['kelas']) && $_POST['kelas'] === '1') ? 'selected' : '' ?>>Kelas 1</option>
                        <option value="2" <?= (isset($_POST['kelas']) && $_POST['kelas'] === '2') ? 'selected' : '' ?>>Kelas 2</option>
                        <option value="3" <?= (isset($_POST['kelas']) && $_POST['kelas'] === '3') ? 'selected' : '' ?>>Kelas 3</option>
                        <option value="4" <?= (isset($_POST['kelas']) && $_POST['kelas'] === '4') ? 'selected' : '' ?>>Kelas 4</option>
                        <option value="5" <?= (isset($_POST['kelas']) && $_POST['kelas'] === '5') ? 'selected' : '' ?>>Kelas 5</option>
                        <option value="6" <?= (isset($_POST['kelas']) && $_POST['kelas'] === '6') ? 'selected' : '' ?>>Kelas 6</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="nisn" class="form-label">NISN (Opsional)</label>
                    <input type="text" id="nisn" name="nisn" class="form-control" 
                           placeholder="Nomor Induk Siswa Nasional" maxlength="20"
                           value="<?= isset($_POST['nisn']) ? sanitize($_POST['nisn']) : '' ?>">
                    <small style="color: var(--dark-gray); font-size: 0.9rem;">NISN akan digunakan untuk login</small>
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

                <button type="submit" class="btn btn-primary" style="width: 100%;">
                    🎮 Daftar & Mulai Belajar
                </button>
            </form>

            <div class="auth-footer">
                <p>Sudah punya akun? <a href="login.php">Masuk di sini</a></p>
                <p style="margin-top: 15px; font-size: 0.95rem;">
                    Daftar sebagai: 
                    <a href="register_guru.php">Guru</a> • 
                    <a href="register_orangtua.php">Orang Tua</a>
                </p>
            </div>
        </div>
    </div>

    <script src="assets/js/main.js"></script>
</body>
</html>

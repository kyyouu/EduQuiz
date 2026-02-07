<?php
require_once 'config.php';

// Redirect if already logged in
if (isLoggedIn()) {
    header('Location: dashboard_guru.php');
    exit;
}

$error = '';
$success = '';

// Handle registration
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = sanitize($_POST['nama'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $nip = sanitize($_POST['nip'] ?? '');
    $mata_pelajaran = sanitize($_POST['mata_pelajaran'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Validation
    if (empty($nama) || empty($email) || empty($password) || empty($confirm_password)) {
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
            // Insert new user
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            
            $stmt = $pdo->prepare("
                INSERT INTO users (nama, email, nip, mata_pelajaran, password, role, created_at) 
                VALUES (?, ?, ?, ?, ?, 'guru', NOW())
            ");
            
            try {
                $stmt->execute([
                    $nama,
                    $email,
                    !empty($nip) ? $nip : null,
                    !empty($mata_pelajaran) ? $mata_pelajaran : null,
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
    <title>Daftar Guru - EduQuiz</title>
    <meta name="description" content="Daftar sebagai guru di EduQuiz dan pantau progres belajar siswa!">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="auth-container">
        <div class="auth-box">
            <div class="auth-header">
                <a href="index.php">
                    <img src="assets/images/kiko_waving.svg" alt="Kiko" class="auth-logo">
                </a>
                <h1 class="auth-title">Daftar Guru 👩‍🏫</h1>
                <p class="auth-subtitle">Gabung untuk memantau progres belajar siswa</p>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-error">
                    <span class="alert-icon">❌</span>
                    <?= sanitize($error) ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="register_guru.php">
                <div class="form-group">
                    <label for="nama" class="form-label">Nama Lengkap *</label>
                    <input type="text" id="nama" name="nama" class="form-control" 
                           placeholder="Contoh: Ibu Ratna Dewi" 
                           value="<?= isset($_POST['nama']) ? sanitize($_POST['nama']) : '' ?>" required>
                </div>

                <div class="form-group">
                    <label for="email" class="form-label">Email *</label>
                    <input type="email" id="email" name="email" class="form-control" 
                           placeholder="contoh@email.com" 
                           value="<?= isset($_POST['email']) ? sanitize($_POST['email']) : '' ?>" required>
                </div>

                <div class="form-group">
                    <label for="nip" class="form-label">NIP (Opsional)</label>
                    <input type="text" id="nip" name="nip" class="form-control" 
                           placeholder="Nomor Induk Pegawai" maxlength="20"
                           value="<?= isset($_POST['nip']) ? sanitize($_POST['nip']) : '' ?>">
                </div>

                <div class="form-group">
                    <label for="mata_pelajaran" class="form-label">Mata Pelajaran</label>
                    <select id="mata_pelajaran" name="mata_pelajaran" class="form-control">
                        <option value="">Pilih Mata Pelajaran</option>
                        <option value="Matematika" <?= (isset($_POST['mata_pelajaran']) && $_POST['mata_pelajaran'] === 'Matematika') ? 'selected' : '' ?>>Matematika</option>
                        <option value="Sains" <?= (isset($_POST['mata_pelajaran']) && $_POST['mata_pelajaran'] === 'Sains') ? 'selected' : '' ?>>Sains</option>
                        <option value="Bahasa Indonesia" <?= (isset($_POST['mata_pelajaran']) && $_POST['mata_pelajaran'] === 'Bahasa Indonesia') ? 'selected' : '' ?>>Bahasa Indonesia</option>
                        <option value="Semua" <?= (isset($_POST['mata_pelajaran']) && $_POST['mata_pelajaran'] === 'Semua') ? 'selected' : '' ?>>Semua Mata Pelajaran</option>
                    </select>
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
                    📊 Daftar sebagai Guru
                </button>
            </form>

            <div class="auth-footer">
                <p>Sudah punya akun? <a href="login.php">Masuk di sini</a></p>
                <p style="margin-top: 15px; font-size: 0.95rem;">
                    Daftar sebagai: 
                    <a href="register_siswa.php">Siswa</a> • 
                    <a href="register_orangtua.php">Orang Tua</a>
                </p>
            </div>
        </div>
    </div>

    <script src="assets/js/main.js"></script>
</body>
</html>

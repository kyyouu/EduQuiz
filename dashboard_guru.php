<?php
require_once 'config.php';
checkRole(['guru']);
$user = getCurrentUser($pdo);

$stmt = $pdo->query("SELECT u.*, (SELECT COUNT(*) FROM quiz_attempts WHERE user_id = u.id) as total_kuis, (SELECT AVG(skor) FROM quiz_attempts WHERE user_id = u.id) as rata_skor FROM users u WHERE u.role = 'siswa' ORDER BY u.total_poin DESC");
$students = $stmt->fetchAll();

$stmt = $pdo->query("SELECT COUNT(DISTINCT u.id) as total_siswa, AVG(u.total_poin) as rata_poin, MAX(u.total_poin) as max_poin, COUNT(DISTINCT qa.id) as total_kuis_dikerjakan FROM users u LEFT JOIN quiz_attempts qa ON u.id = qa.user_id WHERE u.role = 'siswa'");
$classStats = $stmt->fetch();

$stmt = $pdo->query("SELECT * FROM users WHERE role = 'siswa' ORDER BY total_poin DESC LIMIT 5");
$topStudents = $stmt->fetchAll();

$stmt = $pdo->query("SELECT COUNT(*) as total FROM questions");
$totalSoal = $stmt->fetch()['total'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Guru</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <nav class="navbar">
        <a href="dashboard_guru.php" class="navbar-brand">
            <img src="assets/images/kiko_happy.svg" alt="Kiko"> Panel Guru
        </a>
        <div style="display: flex; gap: 15px; align-items: center;">
            <span>👨‍🏫 <?= htmlspecialchars($user['nama']) ?></span>
            <a href="logout.php" class="btn btn-sm btn-secondary">Keluar</a>
        </div>
    </nav>

    <div class="container" style="margin-top: 30px;">
        <!-- Quick Actions -->
        <div class="greeting-card" style="background: linear-gradient(135deg, #6C63FF, #845EC2);">
            <div class="greeting-content">
                <h2 style="margin-bottom: 10px;">Selamat Datang, <?= htmlspecialchars($user['nama']) ?>! 👋</h2>
                <p style="margin-bottom: 20px;">Kelola kelas dan pantau perkembangan siswa dari sini.</p>
                <a href="create_soal.php" class="btn btn-lg" style="background: white; color: #6C63FF;">
                    ➕ Buat Soal Baru
                </a>
            </div>
            <img src="assets/images/kiko_waving.svg" alt="Kiko" class="greeting-avatar" style="width: 120px;">
        </div>

        <!-- Stats Grid -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon" style="color: #6C63FF;">👥</div>
                <div>
                    <div class="stat-value"><?= $classStats['total_siswa'] ?></div>
                    <div style="font-size: 0.9rem; color: #636e72;">Total Siswa</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon" style="color: #00b894;">📝</div>
                <div>
                    <div class="stat-value"><?= $classStats['total_kuis_dikerjakan'] ?></div>
                    <div style="font-size: 0.9rem; color: #636e72;">Kuis Selesai</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon" style="color: #fdcb6e;">📚</div>
                <div>
                    <div class="stat-value"><?= $totalSoal ?></div>
                    <div style="font-size: 0.9rem; color: #636e72;">Total Soal</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon" style="color: #e17055;">⭐</div>
                <div>
                    <div class="stat-value"><?= round($classStats['rata_poin']) ?></div>
                    <div style="font-size: 0.9rem; color: #636e72;">Rata-rata Poin</div>
                </div>
            </div>
        </div>

        <div class="dashboard-grid">
            <!-- Top Students -->
            <div class="card">
                <div class="card-header">
                    <span class="card-title">🏆 Top Siswa Berprestasi</span>
                </div>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Rank</th>
                            <th>Nama</th>
                            <th>Poin</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $no=1; foreach ($topStudents as $s): ?>
                        <tr>
                            <td>
                                <span style="display:inline-block; width:28px; height:28px; background:<?= $no==1?'#FFD700':($no==2?'#C0C0C0':'#CD7F32') ?>; border-radius:50%; text-align:center; color:white; font-size:0.85rem; line-height:28px; font-weight:700;">
                                    <?= $no ?>
                                </span>
                            </td>
                            <td><?= htmlspecialchars($s['nama']) ?></td>
                            <td style="font-weight:700; color:#6C63FF;"><?= number_format($s['total_poin']) ?></td>
                        </tr>
                        <?php $no++; endforeach; ?>
                    </tbody>
                </table>
            </div>

        <!-- Full Student List -->
        <div class="card" style="margin-top: 24px;">
            <div class="card-header">
                <span class="card-title">📋 Data Lengkap Siswa</span>
            </div>
            <div style="overflow-x: auto;">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Nama</th>
                            <th>Kelas</th>
                            <th>Kuis Selesai</th>
                            <th>Rata-rata Nilai</th>
                            <th>Level</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($students as $student): ?>
                        <tr>
                            <td><?= htmlspecialchars($student['nama']) ?></td>
                            <td>Kelas <?= $student['kelas'] ?></td>
                            <td><?= $student['total_kuis'] ?></td>
                            <td>
                                <span class="badge badge-<?= ($student['rata_skor']??0) >= 80 ? 'success' : (($student['rata_skor']??0) >= 60 ? 'warning' : 'danger') ?>">
                                    <?= round($student['rata_skor']??0) ?>%
                                </span>
                            </td>
                            <td>Level <?= $student['level'] ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($students)): ?>
                        <tr><td colspan="5" style="text-align: center; color: grey;">Belum ada siswa.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>
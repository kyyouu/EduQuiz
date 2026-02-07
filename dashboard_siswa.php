<?php
require_once 'config.php';
checkRole(['siswa']);

$user = getCurrentUser($pdo);

// (PHP LOGIC TETAP SAMA, TIDAK DIUBAH)
$stmt = $pdo->prepare("SELECT COUNT(*) as total_kuis, COALESCE(SUM(jumlah_benar), 0) as total_benar, COALESCE(SUM(total_soal), 0) as total_soal, COALESCE(AVG(skor), 0) as rata_skor FROM quiz_attempts WHERE user_id = ?");
$stmt->execute([$user['id']]);
$stats = $stmt->fetch();

$stmt = $pdo->prepare("SELECT kategori, COUNT(*) as jumlah_kuis, AVG(skor) as rata_skor FROM quiz_attempts WHERE user_id = ? GROUP BY kategori");
$stmt->execute([$user['id']]);
$categoryStatsRaw = $stmt->fetchAll();
$categoryStats = [];
foreach ($categoryStatsRaw as $c) { $categoryStats[$c['kategori']] = $c; }

$stmt = $pdo->prepare("SELECT * FROM quiz_attempts WHERE user_id = ? ORDER BY tanggal DESC LIMIT 5");
$stmt->execute([$user['id']]);
$recentQuizzes = $stmt->fetchAll();

// Level logic
$levelThresholds = [0, 50, 150, 300, 500, 1000];
$currentLevel = $user['level'];
$currentPoin = $user['total_poin'];
$nextLevelPoin = $levelThresholds[$currentLevel] ?? 1000;
$prevLevelPoin = $levelThresholds[$currentLevel - 1] ?? 0;
$progress = min(100, (($currentPoin - $prevLevelPoin) / max(1, ($nextLevelPoin - $prevLevelPoin))) * 100);

$kategoriInfo = [
    'matematika' => ['icon' => '🧮', 'name' => 'Matematika', 'color' => '#4ECDC4'],
    'sains' => ['icon' => '🧬', 'name' => 'Sains', 'color' => '#FF6B6B'],
    'bahasa' => ['icon' => '📚', 'name' => 'Bahasa', 'color' => '#FFE66D']
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Petualangan <?= htmlspecialchars($user['nama']) ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <nav class="navbar">
        <a href="dashboard_siswa.php" class="navbar-brand">
            <img src="assets/images/kiko_happy.svg" alt="Kiko"> EduQuiz
        </a>
        <div style="display: flex; gap: 15px; align-items: center;">
            <div style="background: white; padding: 5px 15px; border-radius: 20px; font-weight: 700; color: #6C63FF; box-shadow: 0 2px 5px rgba(0,0,0,0.1);">
                ⭐ <?= number_format($user['total_poin']) ?> Poin
            </div>
            <a href="logout.php" class="btn btn-sm btn-secondary">Keluar</a>
        </div>
    </nav>

    <div class="container" style="margin-top: 30px;">
        <div class="greeting-card">
            <div class="greeting-content">
                <h1 style="font-family: var(--font-display); margin-bottom: 10px;">Hai, <?= htmlspecialchars($user['nama']) ?>! 👋</h1>
                <p>Siap untuk petualangan belajar hari ini?</p>
                <div style="background: rgba(255,255,255,0.2); border-radius: 15px; padding: 15px; margin-top: 15px; max-width: 400px;">
                    <div style="display: flex; justify-content: space-between; font-size: 0.9rem; font-weight: 700; margin-bottom: 5px;">
                        <span>Level <?= $currentLevel ?></span>
                        <span><?= round($progress) ?>%</span>
                    </div>
                    <div class="progress-bar" style="background: rgba(0,0,0,0.2); height: 8px;">
                        <div class="progress-fill" style="width: <?= $progress ?>%; background: #FFE66D;"></div>
                    </div>
                    <small>Kurang <?= $nextLevelPoin - $currentPoin ?> poin lagi untuk naik level!</small>
                </div>
            </div>
            <img src="assets/images/kiko_excited.svg" alt="Kiko" class="greeting-avatar">
        </div>

        <div class="dashboard-grid">
            <div>
                <h2 style="margin-bottom: 20px; color: #2D3436;">🗺️ Pilih Misi Belajar</h2>
                <div class="category-grid">
                    <?php foreach ($kategoriInfo as $key => $info): ?>
                    <?php $catStats = $categoryStats[$key] ?? null; $avgScore = $catStats ? round($catStats['rata_skor']) : 0; ?>
                    <a href="quiz.php?kategori=<?= $key ?>" class="category-card" style="border-top: 4px solid <?= $info['color'] ?>">
                        <span class="category-icon"><?= $info['icon'] ?></span>
                        <h3 style="margin-bottom: 5px;"><?= $info['name'] ?></h3>
                        <div class="badge badge-<?= $avgScore >= 80 ? 'success' : 'warning' ?>">Skor: <?= $avgScore ?>%</div>
                        <button class="btn btn-primary btn-sm" style="margin-top: 15px; width: 100%; background: <?= $info['color'] ?>">MULAI ▶</button>
                    </a>
                    <?php endforeach; ?>
                </div>
            </div>

            <div>
                <div class="card">
                    <div class="card-header">
                        <span class="card-title">🏆 Statistik Kamu</span>
                    </div>
                    <div style="display: grid; gap: 15px;">
                        <div style="display: flex; align-items: center; gap: 15px;">
                            <div style="background: #E3F2FD; padding: 10px; border-radius: 12px;">📝</div>
                            <div>
                                <div style="font-weight: 700;"><?= $stats['total_kuis'] ?> Kuis</div>
                                <small style="color: grey;">Diselesaikan</small>
                            </div>
                        </div>
                        <div style="display: flex; align-items: center; gap: 15px;">
                            <div style="background: #E8F5E9; padding: 10px; border-radius: 12px;">✅</div>
                            <div>
                                <div style="font-weight: 700;"><?= round($stats['rata_skor']) ?>%</div>
                                <small style="color: grey;">Rata-rata Nilai</small>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <span class="card-title">📜 Riwayat</span>
                    </div>
                    <?php if (empty($recentQuizzes)): ?>
                        <p style="text-align: center; color: grey;">Belum ada kuis.</p>
                    <?php else: ?>
                        <table class="data-table">
                            <?php foreach ($recentQuizzes as $quiz): ?>
                            <tr>
                                <td><?= ucfirst($quiz['kategori']) ?></td>
                                <td style="text-align: right;"><span class="badge badge-<?= $quiz['skor'] >= 70 ? 'success' : 'danger' ?>"><?= $quiz['skor'] ?></span></td>
                            </tr>
                            <?php endforeach; ?>
                        </table>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <script src="assets/js/main.js"></script>
</body>
</html>
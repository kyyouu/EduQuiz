<?php
require_once 'config.php';
checkRole(['orang_tua']);
$user = getCurrentUser($pdo);

$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user['id_anak']]);
$child = $stmt->fetch();

if ($child) {
    $stmt = $pdo->prepare("SELECT COUNT(*) as total_kuis, COALESCE(SUM(jumlah_benar), 0) as total_benar, COALESCE(AVG(skor), 0) as rata_skor FROM quiz_attempts WHERE user_id = ?");
    $stmt->execute([$child['id']]);
    $childStats = $stmt->fetch();

    $stmt = $pdo->prepare("SELECT kategori, AVG(skor) as rata_skor FROM quiz_attempts WHERE user_id = ? GROUP BY kategori");
    $stmt->execute([$child['id']]);
    $categoryStats = $stmt->fetchAll();

    // Get recent quiz attempts
    $stmt = $pdo->prepare("SELECT * FROM quiz_attempts WHERE user_id = ? ORDER BY tanggal DESC LIMIT 10");
    $stmt->execute([$child['id']]);
    $recentQuizzes = $stmt->fetchAll();
}

// Get detail for specific attempt if requested
$attemptDetail = null;
$attemptInfo = null;
if (isset($_GET['detail']) && $child) {
    $attemptId = intval($_GET['detail']);
    
    // Get attempt info
    $stmt = $pdo->prepare("SELECT * FROM quiz_attempts WHERE id = ? AND user_id = ?");
    $stmt->execute([$attemptId, $child['id']]);
    $attemptInfo = $stmt->fetch();
    
    // Check if quiz_answer_details table exists and has data
    try {
        $stmt = $pdo->prepare("SELECT qad.*, q.soal, q.opsi_a, q.opsi_b, q.opsi_c, q.opsi_d, q.jawaban_benar
            FROM quiz_answer_details qad
            JOIN questions q ON qad.question_id = q.id
            WHERE qad.attempt_id = ?");
        $stmt->execute([$attemptId]);
        $attemptDetail = $stmt->fetchAll();
    } catch (Exception $e) {
        // Table doesn't exist yet, show basic info
        $attemptDetail = [];
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Orang Tua - EduQuiz</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .quiz-detail-card {
            padding: 20px;
            margin-bottom: 15px;
            border-radius: 16px;
            border-left: 5px solid;
            transition: transform 0.2s;
        }
        .quiz-detail-card:hover { transform: translateX(5px); }
        .quiz-detail-card.correct { background: linear-gradient(135deg, rgba(0, 201, 167, 0.15), rgba(0, 201, 167, 0.05)); border-color: #00C9A7; }
        .quiz-detail-card.wrong { background: linear-gradient(135deg, rgba(255, 107, 107, 0.15), rgba(255, 107, 107, 0.05)); border-color: #FF6B6B; }
        .option-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-top: 15px; }
        .option-item { padding: 12px 15px; border-radius: 10px; background: rgba(255,255,255,0.8); border: 2px solid transparent; font-size: 0.9rem; }
        .option-item.is-correct { background: #C8E6C9; border-color: #4CAF50; }
        .option-item.is-selected-wrong { background: #FFCDD2; border-color: #F44336; }
        .result-summary { padding: 20px; background: linear-gradient(135deg, #6C63FF, #845EC2); color: white; border-radius: 16px; margin-bottom: 25px; }
    </style>
</head>
<body>
    <nav class="navbar">
        <a href="dashboard_orang_tua.php" class="navbar-brand">
            <img src="assets/images/kiko_happy.svg" alt="Kiko"> EduParent
        </a>
        <div style="display: flex; gap: 15px; align-items: center;">
            <span>👨‍👩‍👧 <?= htmlspecialchars($user['nama']) ?></span>
            <a href="logout.php" class="btn btn-sm btn-secondary">Keluar</a>
        </div>
    </nav>

    <div class="container" style="margin-top: 30px;">
        <?php if (!$child): ?>
            <div class="card" style="text-align: center; padding: 60px;">
                <img src="assets/images/kiko_thinking.svg" alt="Kiko" style="width: 120px; margin-bottom: 20px;">
                <h2>Belum ada anak terhubung</h2>
                <p style="color: grey; margin-bottom: 20px;">Silakan hubungi admin sekolah untuk menghubungkan akun.</p>
                <a href="logout.php" class="btn btn-primary">Kembali ke Login</a>
            </div>
            
        <?php elseif ($attemptInfo): ?>
        
        <!-- Detail Jawaban Kuis -->
        <div style="margin-bottom: 25px;">
            <a href="dashboard_orang_tua.php" class="btn btn-secondary">← Kembali ke Dashboard</a>
        </div>
        
        <div class="result-summary">
            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 20px;">
                <div>
                    <h2 style="margin: 0 0 8px 0;">📝 Detail Kuis <?= ucfirst($attemptInfo['kategori']) ?></h2>
                    <p style="margin: 0; opacity: 0.9;">
                        📅 <?= date('d M Y, H:i', strtotime($attemptInfo['tanggal'])) ?> • 
                        Dikerjakan oleh <strong><?= htmlspecialchars($child['nama']) ?></strong>
                    </p>
                </div>
                <div style="text-align: center; background: rgba(255,255,255,0.2); padding: 15px 30px; border-radius: 12px;">
                    <div style="font-size: 2.5rem; font-weight: 700;"><?= $attemptInfo['skor'] ?>%</div>
                    <small><?= $attemptInfo['jumlah_benar'] ?>/<?= $attemptInfo['total_soal'] ?> Benar</small>
                </div>
            </div>
        </div>
        
        <?php if (!empty($attemptDetail)): ?>
            <!-- Detail Soal -->
            <?php $no = 1; foreach ($attemptDetail as $detail): ?>
            <div class="quiz-detail-card <?= $detail['is_correct'] ? 'correct' : 'wrong' ?>">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
                    <span style="font-weight: 700; color: #2D3436;">Soal <?= $no ?></span>
                    <?php if ($detail['is_correct']): ?>
                        <span class="badge badge-success">✓ Benar</span>
                    <?php else: ?>
                        <span class="badge badge-danger">✗ Salah</span>
                    <?php endif; ?>
                </div>
                
                <p style="font-size: 1.05rem; font-weight: 600; margin-bottom: 0; line-height: 1.5;"><?= htmlspecialchars($detail['soal']) ?></p>
                
                <div class="option-grid">
                    <?php
                    $options = ['A' => $detail['opsi_a'], 'B' => $detail['opsi_b'], 'C' => $detail['opsi_c'], 'D' => $detail['opsi_d']];
                    foreach ($options as $key => $value):
                        $isCorrect = ($key == $detail['jawaban_benar']);
                        $isSelected = ($key == $detail['jawaban_siswa']);
                        $class = '';
                        if ($isCorrect) $class = 'is-correct';
                        elseif ($isSelected && !$detail['is_correct']) $class = 'is-selected-wrong';
                    ?>
                    <div class="option-item <?= $class ?>">
                        <strong><?= $key ?>.</strong> <?= htmlspecialchars($value) ?>
                        <?php if ($isCorrect): ?> <span style="float: right; color: #4CAF50;">✓</span><?php endif; ?>
                        <?php if ($isSelected && !$detail['is_correct']): ?> <span style="float: right; color: #F44336;">✗</span><?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
                
                <?php if (!$detail['is_correct']): ?>
                <div style="margin-top: 15px; padding: 12px 15px; background: rgba(0,0,0,0.05); border-radius: 10px; font-size: 0.9rem;">
                    <strong style="color: #F44336;">Jawaban anak:</strong> <?= $detail['jawaban_siswa'] ?> &nbsp;•&nbsp;
                    <strong style="color: #4CAF50;">Jawaban benar:</strong> <?= $detail['jawaban_benar'] ?>
                </div>
                <?php endif; ?>
            </div>
            <?php $no++; endforeach; ?>
            
        <?php else: ?>
            <!-- Detail belum tersedia -->
            <div class="card" style="text-align: center; padding: 40px;">
                <img src="assets/images/kiko_thinking.svg" alt="Kiko" style="width: 80px; margin-bottom: 15px;">
                <h3>Detail Jawaban Belum Tersedia</h3>
                <p style="color: grey; margin-bottom: 20px;">
                    Data detail jawaban per soal belum tersedia untuk kuis ini.<br>
                    Kuis yang dikerjakan setelah pembaruan sistem akan menampilkan detail lengkap.
                </p>
                <div style="background: rgba(108, 99, 255, 0.1); padding: 20px; border-radius: 12px; display: inline-block;">
                    <strong>Ringkasan Hasil:</strong><br>
                    ✅ Benar: <?= $attemptInfo['jumlah_benar'] ?> soal<br>
                    ❌ Salah: <?= $attemptInfo['total_soal'] - $attemptInfo['jumlah_benar'] ?> soal<br>
                    📊 Skor: <?= $attemptInfo['skor'] ?>%
                </div>
            </div>
        <?php endif; ?>
        
        <?php else: ?>
        
        <!-- Main Dashboard -->
        <div class="greeting-card" style="background: linear-gradient(135deg, #0984e3, #74b9ff);">
            <div class="greeting-content" style="display: flex; align-items: center; gap: 20px;">
                <div style="background: white; padding: 18px; border-radius: 50%; font-size: 2.5rem; box-shadow: 0 5px 20px rgba(0,0,0,0.1);">👧</div>
                <div>
                    <h2 style="margin: 0 0 5px 0; font-size: 1.6rem;"><?= htmlspecialchars($child['nama']) ?></h2>
                    <p style="margin: 0; opacity: 0.9; font-size: 1rem;">Kelas <?= $child['kelas'] ?> • Level <?= $child['level'] ?> • ⭐ <?= number_format($child['total_poin']) ?> poin</p>
                </div>
            </div>
            <div style="text-align: right;">
                <div style="font-size: 3rem; font-weight: 700;"><?= round($childStats['rata_skor']) ?>%</div>
                <small style="opacity: 0.9;">Rata-rata Nilai</small>
            </div>
        </div>

        <!-- Stats -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon" style="font-size: 2rem;">📝</div>
                <div>
                    <div class="stat-value"><?= $childStats['total_kuis'] ?></div>
                    <div style="font-size: 0.9rem; color: #636e72;">Kuis Selesai</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon" style="font-size: 2rem;">✅</div>
                <div>
                    <div class="stat-value"><?= $childStats['total_benar'] ?></div>
                    <div style="font-size: 0.9rem; color: #636e72;">Jawaban Benar</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon" style="font-size: 2rem;">🏆</div>
                <div>
                    <div class="stat-value">Level <?= $child['level'] ?></div>
                    <div style="font-size: 0.9rem; color: #636e72;">Pencapaian</div>
                </div>
            </div>
        </div>

        <div class="dashboard-grid">
            <!-- Category Progress -->
            <div>
                <div class="card">
                    <div class="card-header">
                        <span class="card-title">📊 Progress Mata Pelajaran</span>
                    </div>
                    <?php if (empty($categoryStats)): ?>
                        <div style="text-align: center; padding: 30px;">
                            <img src="assets/images/kiko_thinking.svg" style="width: 60px; margin-bottom: 10px;">
                            <p style="color: grey; margin: 0;">Belum ada data pembelajaran.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach($categoryStats as $cat): ?>
                        <div style="margin-bottom: 20px; padding: 15px; background: rgba(108, 99, 255, 0.05); border-radius: 12px;">
                            <div style="display: flex; justify-content: space-between; font-weight: 700; margin-bottom: 10px;">
                                <span style="font-size: 1.1rem;">
                                    <?= $cat['kategori'] == 'matematika' ? '🧮' : ($cat['kategori'] == 'sains' ? '🧬' : '📚') ?>
                                    <?= ucfirst($cat['kategori']) ?>
                                </span>
                                <span style="color: <?= $cat['rata_skor'] >= 70 ? '#00b894' : '#e17055' ?>; font-size: 1.2rem;">
                                    <?= round($cat['rata_skor']) ?>%
                                </span>
                            </div>
                            <div class="progress-bar" style="height: 14px; border-radius: 7px;">
                                <div class="progress-fill" style="width: <?= round($cat['rata_skor']) ?>%; background: <?= $cat['rata_skor'] >= 70 ? 'linear-gradient(90deg, #00C9A7, #00B396)' : 'linear-gradient(90deg, #fdcb6e, #e17055)' ?>; border-radius: 7px;"></div>
                            </div>
                            <?php if ($cat['rata_skor'] < 60): ?>
                            <div style="margin-top: 8px; font-size: 0.85rem; color: #e17055;">⚠️ Perlu perhatian lebih</div>
                            <?php elseif ($cat['rata_skor'] >= 80): ?>
                            <div style="margin-top: 8px; font-size: 0.85rem; color: #00b894;">🌟 Sangat baik!</div>
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Recent Activity -->
            <div>
                <div class="card">
                    <div class="card-header">
                        <span class="card-title">🕒 Riwayat Kuis</span>
                    </div>
                    <?php if (empty($recentQuizzes)): ?>
                        <div style="text-align: center; padding: 30px;">
                            <img src="assets/images/kiko_waving.svg" style="width: 60px; margin-bottom: 10px;">
                            <p style="color: grey; margin: 0;">Belum ada aktivitas.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach($recentQuizzes as $quiz): ?>
                        <div style="display: flex; justify-content: space-between; align-items: center; padding: 15px; margin-bottom: 10px; background: rgba(0,0,0,0.02); border-radius: 12px; border-left: 4px solid <?= $quiz['skor'] >= 70 ? '#00C9A7' : '#FF6B6B' ?>;">
                            <div>
                                <div style="font-weight: 700; margin-bottom: 4px;">
                                    <?= $quiz['kategori'] == 'matematika' ? '🧮' : ($quiz['kategori'] == 'sains' ? '🧬' : '📚') ?>
                                    <?= ucfirst($quiz['kategori']) ?>
                                </div>
                                <small style="color: grey;">
                                    📅 <?= date('d M, H:i', strtotime($quiz['tanggal'])) ?> • 
                                    ✓ <?= $quiz['jumlah_benar'] ?>/<?= $quiz['total_soal'] ?>
                                </small>
                            </div>
                            <div style="display: flex; align-items: center; gap: 12px;">
                                <span class="badge badge-<?= $quiz['skor'] >= 70 ? 'success' : 'danger' ?>" style="font-size: 1rem; padding: 8px 15px;"><?= $quiz['skor'] ?>%</span>
                                <a href="?detail=<?= $quiz['id'] ?>" class="btn btn-sm btn-primary">👁️ Detail</a>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</body>
</html>
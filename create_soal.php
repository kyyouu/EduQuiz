<?php
require_once 'config.php';
checkRole(['guru']);
$user = getCurrentUser($pdo);

$success = '';
$error = '';

// Handle delete
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $stmt = $pdo->prepare("DELETE FROM questions WHERE id = ?");
    $stmt->execute([$id]);
    $success = 'Soal berhasil dihapus!';
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kategori = sanitize($_POST['kategori'] ?? '');
    $kelas = sanitize($_POST['kelas'] ?? '');
    $soal = sanitize($_POST['soal'] ?? '');
    $opsi_a = sanitize($_POST['opsi_a'] ?? '');
    $opsi_b = sanitize($_POST['opsi_b'] ?? '');
    $opsi_c = sanitize($_POST['opsi_c'] ?? '');
    $opsi_d = sanitize($_POST['opsi_d'] ?? '');
    $jawaban = strtoupper(sanitize($_POST['jawaban_benar'] ?? ''));
    
    if (empty($kategori) || empty($kelas) || empty($soal) || empty($opsi_a) || empty($opsi_b) || empty($opsi_c) || empty($opsi_d) || empty($jawaban)) {
        $error = 'Semua field harus diisi!';
    } elseif (!in_array($jawaban, ['A', 'B', 'C', 'D'])) {
        $error = 'Jawaban benar harus A, B, C, atau D!';
    } else {
        $stmt = $pdo->prepare("INSERT INTO questions (kategori, kelas, soal, opsi_a, opsi_b, opsi_c, opsi_d, jawaban_benar) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$kategori, $kelas, $soal, $opsi_a, $opsi_b, $opsi_c, $opsi_d, $jawaban]);
        $success = 'Soal berhasil ditambahkan!';
    }
}

// Get questions with filter
$filterKategori = $_GET['filter_kategori'] ?? '';
$filterKelas = $_GET['filter_kelas'] ?? '';

$sql = "SELECT * FROM questions WHERE 1=1";
$params = [];
if ($filterKategori) { $sql .= " AND kategori = ?"; $params[] = $filterKategori; }
if ($filterKelas) { $sql .= " AND kelas = ?"; $params[] = $filterKelas; }
$sql .= " ORDER BY kategori, kelas, created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$questions = $stmt->fetchAll();

// Stats
$stmt = $pdo->query("SELECT kategori, COUNT(*) as count FROM questions GROUP BY kategori");
$kategoris = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bank Soal - EduQuiz</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .filter-bar { display: flex; gap: 15px; margin-bottom: 20px; flex-wrap: wrap; align-items: center; }
        .filter-bar select { padding: 10px 15px; border: 2px solid rgba(108, 99, 255, 0.2); border-radius: 10px; font-size: 0.95rem; background: white; }
        .question-card { background: white; border-radius: 16px; padding: 20px; margin-bottom: 15px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); border-left: 5px solid; transition: transform 0.2s, box-shadow 0.2s; }
        .question-card:hover { transform: translateY(-2px); box-shadow: 0 5px 20px rgba(0,0,0,0.1); }
        .question-card.matematika { border-color: #4ECDC4; }
        .question-card.sains { border-color: #FF6B6B; }
        .question-card.bahasa { border-color: #FFE66D; }
        .options-preview { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; margin-top: 12px; font-size: 0.9rem; }
        .option-preview { padding: 8px 12px; background: #f8f9fa; border-radius: 8px; }
        .option-preview.correct { background: #C8E6C9; font-weight: 600; }
        .stats-mini { display: flex; gap: 10px; margin-bottom: 20px; }
        .stat-mini { padding: 12px 20px; background: white; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.05); text-align: center; flex: 1; }
        .stat-mini-value { font-size: 1.5rem; font-weight: 700; color: #6C63FF; }
        .stat-mini-label { font-size: 0.8rem; color: grey; }
    </style>
</head>
<body>
    <nav class="navbar">
        <a href="dashboard_guru.php" class="navbar-brand">
            <img src="assets/images/kiko_happy.svg" alt="Kiko"> Bank Soal
        </a>
        <div style="display: flex; gap: 15px; align-items: center;">
            <span>👨‍🏫 <?= htmlspecialchars($user['nama']) ?></span>
            <a href="dashboard_guru.php" class="btn btn-sm btn-secondary">← Dashboard</a>
            <a href="logout.php" class="btn btn-sm btn-danger">Keluar</a>
        </div>
    </nav>

    <div class="container" style="margin-top: 30px;">
        <!-- Mini Stats -->
        <div class="stats-mini">
            <div class="stat-mini">
                <div class="stat-mini-value"><?= count($questions) ?></div>
                <div class="stat-mini-label">Total Soal</div>
            </div>
            <div class="stat-mini">
                <div class="stat-mini-value" style="color: #4ECDC4;"><?= $kategoris['matematika'] ?? 0 ?></div>
                <div class="stat-mini-label">🧮 Matematika</div>
            </div>
            <div class="stat-mini">
                <div class="stat-mini-value" style="color: #FF6B6B;"><?= $kategoris['sains'] ?? 0 ?></div>
                <div class="stat-mini-label">🧬 Sains</div>
            </div>
            <div class="stat-mini">
                <div class="stat-mini-value" style="color: #e17055;"><?= $kategoris['bahasa'] ?? 0 ?></div>
                <div class="stat-mini-label">📚 Bahasa</div>
            </div>
        </div>

        <div class="dashboard-grid">
            <!-- Form Tambah Soal -->
            <div class="card">
                <div class="card-header" style="border-bottom: 3px solid #6C63FF;">
                    <span class="card-title">➕ Tambah Soal Baru</span>
                </div>
                
                <?php if ($success): ?>
                <div style="padding: 15px; background: #C8E6C9; border-radius: 10px; margin-bottom: 15px; display: flex; align-items: center; gap: 10px;">
                    <span style="font-size: 1.5rem;">✅</span>
                    <span style="font-weight: 600; color: #2E7D32;"><?= $success ?></span>
                </div>
                <?php endif; ?>
                
                <?php if ($error): ?>
                <div style="padding: 15px; background: #FFCDD2; border-radius: 10px; margin-bottom: 15px; display: flex; align-items: center; gap: 10px;">
                    <span style="font-size: 1.5rem;">❌</span>
                    <span style="font-weight: 600; color: #C62828;"><?= $error ?></span>
                </div>
                <?php endif; ?>
                
                <form method="POST" action="">
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px;">
                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="form-label" style="font-weight: 600; margin-bottom: 8px; display: block;">📂 Kategori</label>
                            <select name="kategori" class="form-control" required style="padding: 12px; border-radius: 10px; border: 2px solid #e9ecef;">
                                <option value="">Pilih Kategori</option>
                                <option value="matematika">🧮 Matematika</option>
                                <option value="sains">🧬 Sains</option>
                                <option value="bahasa">📚 Bahasa Indonesia</option>
                            </select>
                        </div>
                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="form-label" style="font-weight: 600; margin-bottom: 8px; display: block;">🎓 Kelas</label>
                            <select name="kelas" class="form-control" required style="padding: 12px; border-radius: 10px; border: 2px solid #e9ecef;">
                                <option value="">Pilih Kelas</option>
                                <?php for($i=1; $i<=6; $i++): ?>
                                <option value="<?= $i ?>">Kelas <?= $i ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-group" style="margin-bottom: 15px;">
                        <label class="form-label" style="font-weight: 600; margin-bottom: 8px; display: block;">❓ Pertanyaan</label>
                        <textarea name="soal" class="form-control" rows="3" placeholder="Tulis pertanyaan soal disini..." required style="padding: 12px; border-radius: 10px; border: 2px solid #e9ecef; resize: vertical;"></textarea>
                    </div>
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 15px;">
                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="form-label" style="font-weight: 600; margin-bottom: 8px; display: block;">🅰️ Opsi A</label>
                            <input type="text" name="opsi_a" class="form-control" placeholder="Jawaban A" required style="padding: 12px; border-radius: 10px; border: 2px solid #e9ecef;">
                        </div>
                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="form-label" style="font-weight: 600; margin-bottom: 8px; display: block;">🅱️ Opsi B</label>
                            <input type="text" name="opsi_b" class="form-control" placeholder="Jawaban B" required style="padding: 12px; border-radius: 10px; border: 2px solid #e9ecef;">
                        </div>
                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="form-label" style="font-weight: 600; margin-bottom: 8px; display: block;">©️ Opsi C</label>
                            <input type="text" name="opsi_c" class="form-control" placeholder="Jawaban C" required style="padding: 12px; border-radius: 10px; border: 2px solid #e9ecef;">
                        </div>
                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="form-label" style="font-weight: 600; margin-bottom: 8px; display: block;">🇩 Opsi D</label>
                            <input type="text" name="opsi_d" class="form-control" placeholder="Jawaban D" required style="padding: 12px; border-radius: 10px; border: 2px solid #e9ecef;">
                        </div>
                    </div>
                    
                    <div class="form-group" style="margin-bottom: 20px;">
                        <label class="form-label" style="font-weight: 600; margin-bottom: 8px; display: block;">✅ Jawaban Benar</label>
                        <div style="display: flex; gap: 15px;">
                            <?php foreach(['A', 'B', 'C', 'D'] as $opt): ?>
                            <label style="flex: 1; display: flex; align-items: center; justify-content: center; padding: 15px; background: #f8f9fa; border-radius: 10px; cursor: pointer; border: 2px solid #e9ecef; transition: all 0.2s;">
                                <input type="radio" name="jawaban_benar" value="<?= $opt ?>" required style="margin-right: 8px;">
                                <span style="font-weight: 700; font-size: 1.1rem;"><?= $opt ?></span>
                            </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn btn-primary" style="width: 100%; padding: 15px; font-size: 1.1rem; border-radius: 12px;">
                        💾 Simpan Soal
                    </button>
                </form>
            </div>

            <!-- Daftar Soal -->
            <div>
                <div class="card" style="margin-bottom: 0;">
                    <div class="card-header" style="border-bottom: 3px solid #4ECDC4;">
                        <span class="card-title">📋 Daftar Soal</span>
                    </div>
                    
                    <!-- Filter -->
                    <form method="GET" class="filter-bar">
                        <select name="filter_kategori" onchange="this.form.submit()">
                            <option value="">Semua Kategori</option>
                            <option value="matematika" <?= $filterKategori == 'matematika' ? 'selected' : '' ?>>🧮 Matematika</option>
                            <option value="sains" <?= $filterKategori == 'sains' ? 'selected' : '' ?>>🧬 Sains</option>
                            <option value="bahasa" <?= $filterKategori == 'bahasa' ? 'selected' : '' ?>>📚 Bahasa</option>
                        </select>
                        <select name="filter_kelas" onchange="this.form.submit()">
                            <option value="">Semua Kelas</option>
                            <?php for($i=1; $i<=6; $i++): ?>
                            <option value="<?= $i ?>" <?= $filterKelas == $i ? 'selected' : '' ?>>Kelas <?= $i ?></option>
                            <?php endfor; ?>
                        </select>
                        <?php if ($filterKategori || $filterKelas): ?>
                        <a href="create_soal.php" class="btn btn-sm btn-secondary">Reset Filter</a>
                        <?php endif; ?>
                    </form>
                </div>
                
                <div style="max-height: 600px; overflow-y: auto; padding-right: 5px;">
                    <?php if (empty($questions)): ?>
                    <div class="card" style="text-align: center; padding: 40px;">
                        <img src="assets/images/kiko_thinking.svg" style="width: 80px; margin-bottom: 15px;">
                        <p style="color: grey; margin: 0;">Belum ada soal. Tambahkan soal baru!</p>
                    </div>
                    <?php else: ?>
                    <?php foreach ($questions as $q): ?>
                    <div class="question-card <?= $q['kategori'] ?>">
                        <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 10px;">
                            <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                                <span class="badge badge-info"><?= ucfirst($q['kategori']) ?></span>
                                <span class="badge badge-secondary">Kelas <?= $q['kelas'] ?></span>
                            </div>
                            <a href="?delete=<?= $q['id'] ?>" onclick="return confirm('Hapus soal ini?')" style="color: #ff6b6b; font-size: 1.2rem; text-decoration: none;">🗑️</a>
                        </div>
                        <p style="font-weight: 600; margin-bottom: 0; line-height: 1.5;"><?= htmlspecialchars($q['soal']) ?></p>
                        <div class="options-preview">
                            <div class="option-preview <?= $q['jawaban_benar'] == 'A' ? 'correct' : '' ?>">A. <?= htmlspecialchars($q['opsi_a']) ?></div>
                            <div class="option-preview <?= $q['jawaban_benar'] == 'B' ? 'correct' : '' ?>">B. <?= htmlspecialchars($q['opsi_b']) ?></div>
                            <div class="option-preview <?= $q['jawaban_benar'] == 'C' ? 'correct' : '' ?>">C. <?= htmlspecialchars($q['opsi_c']) ?></div>
                            <div class="option-preview <?= $q['jawaban_benar'] == 'D' ? 'correct' : '' ?>">D. <?= htmlspecialchars($q['opsi_d']) ?></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</body>
</html>

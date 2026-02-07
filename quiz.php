<?php
require_once 'config.php';
checkRole(['siswa']);

$user = getCurrentUser($pdo);

// Handle AJAX save result with answer details
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_result') {
    header('Content-Type: application/json');
    
    $score = intval($_POST['score'] ?? 0);
    $total = intval($_POST['total'] ?? 0);
    $kategori = sanitize($_POST['kategori'] ?? '');
    $answers = json_decode($_POST['answers'] ?? '[]', true);
    
    if ($total > 0 && in_array($kategori, ['matematika', 'sains', 'bahasa'])) {
        $skor = round(($score / $total) * 100);
        $poinEarned = $score * 10;
        
        // Save quiz attempt
        $stmt = $pdo->prepare("INSERT INTO quiz_attempts (user_id, kategori, jumlah_benar, total_soal, skor, tanggal) VALUES (?, ?, ?, ?, ?, NOW())");
        $stmt->execute([$user['id'], $kategori, $score, $total, $skor]);
        $attemptId = $pdo->lastInsertId();
        
        // Save answer details
        if (!empty($answers)) {
            $stmt = $pdo->prepare("INSERT INTO quiz_answer_details (attempt_id, question_id, jawaban_siswa, is_correct) VALUES (?, ?, ?, ?)");
            foreach ($answers as $answer) {
                $stmt->execute([
                    $attemptId,
                    intval($answer['question_id']),
                    $answer['jawaban_siswa'],
                    $answer['is_correct'] ? 1 : 0
                ]);
            }
        }
        
        // Update user points and level
        $newPoin = $user['total_poin'] + $poinEarned;
        $newLevel = calculateLevel($newPoin);
        
        $stmt = $pdo->prepare("UPDATE users SET total_poin = ?, level = ? WHERE id = ?");
        $stmt->execute([$newPoin, $newLevel, $user['id']]);
        
        echo json_encode([
            'success' => true,
            'points' => $poinEarned,
            'newTotal' => $newPoin,
            'newLevel' => $newLevel
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Data tidak valid']);
    }
    exit;
}

// Get category
$kategori = sanitize($_GET['kategori'] ?? '');
if (!in_array($kategori, ['matematika', 'sains', 'bahasa'])) {
    header('Location: dashboard_siswa.php');
    exit;
}

$kategoriNames = [
    'matematika' => 'Matematika',
    'sains' => 'Sains',
    'bahasa' => 'Bahasa Indonesia'
];

// Get random questions for this category (5 questions)
$stmt = $pdo->prepare("SELECT * FROM questions WHERE kategori = ? ORDER BY RAND() LIMIT 5");
$stmt->execute([$kategori]);
$questions = $stmt->fetchAll();

if (empty($questions)) {
    $noQuestions = true;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kuis <?= $kategoriNames[$kategori] ?> - EduQuiz</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <nav class="navbar">
        <a href="dashboard_siswa.php" class="navbar-brand">
            <img src="assets/images/kiko_happy.svg" alt="Kiko"> EduQuiz
        </a>
        <a href="dashboard_siswa.php" class="btn btn-sm btn-secondary">← Kembali</a>
    </nav>

    <div class="container" style="margin-top: 30px;">
        <div class="quiz-container">
            <?php if (isset($noQuestions) && $noQuestions): ?>
            <div class="card" style="text-align: center; padding: 60px;">
                <img src="assets/images/kiko_thinking.svg" alt="Kiko" style="width: 150px; margin-bottom: 25px;">
                <h2>Belum Ada Soal 😅</h2>
                <p style="color: grey;">Kuis <?= $kategoriNames[$kategori] ?> belum tersedia.</p>
                <a href="dashboard_siswa.php" class="btn btn-primary">🏠 Kembali</a>
            </div>
            <?php else: ?>
            
            <div style="text-align: center; margin-bottom: 30px;">
                <h1>Kuis <?= $kategoriNames[$kategori] ?></h1>
                <p style="color: grey;">Jawab <?= count($questions) ?> soal dan kumpulkan poin!</p>
            </div>

            <div class="quiz-progress">
                <div class="quiz-progress-bar" style="width: 0%;"></div>
            </div>

            <div class="quiz-question-card">
                <div style="text-align: center; padding: 40px;">
                    <p>Memuat soal...</p>
                </div>
            </div>

            <?php endif; ?>
        </div>
    </div>

    <script src="assets/js/main.js"></script>
    
    <?php if (!isset($noQuestions)): ?>
    <script>
        const quizData = <?= json_encode($questions) ?>;
        const kategori = '<?= $kategori ?>';
        
        document.addEventListener('DOMContentLoaded', function() {
            if (quizData && quizData.length > 0) {
                const quiz = new QuizHandler({
                    questions: quizData.map(q => ({
                        id: q.id,
                        soal: q.soal,
                        opsi_a: q.opsi_a,
                        opsi_b: q.opsi_b,
                        opsi_c: q.opsi_c,
                        opsi_d: q.opsi_d,
                        jawaban_benar: q.jawaban_benar
                    })),
                    kategori: kategori
                });
                quiz.init();
            }
        });
    </script>
    <?php endif; ?>
</body>
</html>

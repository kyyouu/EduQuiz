-- ================================================================
-- Tabel untuk menyimpan detail jawaban kuis
-- ================================================================
USE eduquiz;

CREATE TABLE IF NOT EXISTS quiz_answer_details (
    id INT PRIMARY KEY AUTO_INCREMENT,
    attempt_id INT NOT NULL,
    question_id INT NOT NULL,
    jawaban_siswa ENUM('A','B','C','D') NOT NULL,
    is_correct BOOLEAN NOT NULL,
    FOREIGN KEY (attempt_id) REFERENCES quiz_attempts(id) ON DELETE CASCADE,
    FOREIGN KEY (question_id) REFERENCES questions(id) ON DELETE CASCADE
) ENGINE=InnoDB;

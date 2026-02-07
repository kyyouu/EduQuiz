-- ================================================================
-- EduQuiz Database Schema
-- Website Pembelajaran Interaktif untuk Siswa SD
-- ================================================================

CREATE DATABASE IF NOT EXISTS eduquiz CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE eduquiz;

-- ================================================================
-- Tabel Users (Siswa, Guru, Orang Tua)
-- ================================================================
DROP TABLE IF EXISTS quiz_attempts;
DROP TABLE IF EXISTS questions;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nama VARCHAR(100) NOT NULL,
    email VARCHAR(100) NULL,
    nisn VARCHAR(20) UNIQUE NULL COMMENT 'Hanya untuk siswa',
    kelas ENUM('1','2','3','4','5','6') NULL COMMENT 'Hanya untuk siswa',
    nip VARCHAR(20) NULL COMMENT 'Hanya untuk guru',
    mata_pelajaran VARCHAR(50) NULL COMMENT 'Hanya untuk guru',
    id_anak INT NULL COMMENT 'FK ke users.id, hanya untuk orang tua',
    password VARCHAR(255) NOT NULL COMMENT 'Hashed dengan password_hash()',
    role ENUM('siswa', 'guru', 'orang_tua') NOT NULL,
    total_poin INT DEFAULT 0,
    level INT DEFAULT 1,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_anak) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ================================================================
-- Tabel Questions (Soal Kuis)
-- ================================================================
CREATE TABLE questions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    kategori ENUM('matematika', 'sains', 'bahasa') NOT NULL,
    kelas ENUM('1','2','3','4','5','6') DEFAULT '1',
    soal TEXT NOT NULL,
    opsi_a VARCHAR(255) NOT NULL,
    opsi_b VARCHAR(255) NOT NULL,
    opsi_c VARCHAR(255) NOT NULL,
    opsi_d VARCHAR(255) NOT NULL,
    jawaban_benar ENUM('A','B','C','D') NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ================================================================
-- Tabel Quiz Attempts (Histori Kuis)
-- ================================================================
CREATE TABLE quiz_attempts (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    kategori VARCHAR(50) NOT NULL,
    jumlah_benar INT NOT NULL,
    total_soal INT NOT NULL,
    skor INT NOT NULL,
    tanggal DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ================================================================
-- Tabel Quiz Answer Details (Detail Jawaban per Soal)
-- ================================================================
CREATE TABLE quiz_answer_details (
    id INT PRIMARY KEY AUTO_INCREMENT,
    attempt_id INT NOT NULL,
    question_id INT NOT NULL,
    jawaban_siswa ENUM('A','B','C','D') NOT NULL,
    is_correct BOOLEAN NOT NULL DEFAULT 0,
    FOREIGN KEY (attempt_id) REFERENCES quiz_attempts(id) ON DELETE CASCADE,
    FOREIGN KEY (question_id) REFERENCES questions(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ================================================================
-- Sample Data: Users
-- ================================================================

-- Password untuk semua user: "password123"
-- Hash: $2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi

-- Siswa 1
INSERT INTO users (nama, nisn, kelas, password, role, total_poin, level) VALUES
('Budi Santoso', '0012345678', '3', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'siswa', 150, 2);

-- Siswa 2
INSERT INTO users (nama, nisn, kelas, password, role, total_poin, level) VALUES
('Siti Aminah', '0012345679', '4', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'siswa', 280, 3);

-- Siswa 3
INSERT INTO users (nama, nisn, kelas, password, role, total_poin, level) VALUES
('Ahmad Fadli', '0012345680', '5', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'siswa', 420, 4);

-- Guru
INSERT INTO users (nama, email, nip, mata_pelajaran, password, role) VALUES
('Ibu Ratna Dewi', 'ratna.dewi@eduquiz.com', '198501012010012001', 'Matematika', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'guru');

-- Orang Tua (id_anak = 1, yaitu Budi Santoso)
INSERT INTO users (nama, email, id_anak, password, role) VALUES
('Pak Santoso', 'santoso@email.com', 1, '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'orang_tua');

-- ================================================================
-- Sample Data: Questions - MATEMATIKA (5 soal)
-- ================================================================
INSERT INTO questions (kategori, kelas, soal, opsi_a, opsi_b, opsi_c, opsi_d, jawaban_benar) VALUES
('matematika', '3', 'Berapa hasil dari 25 + 17?', '32', '42', '52', '62', 'B'),
('matematika', '3', 'Ibu membeli 8 apel dan 5 jeruk. Berapa jumlah buah Ibu?', '12 buah', '13 buah', '14 buah', '15 buah', 'B'),
('matematika', '4', 'Berapa hasil dari 156 - 89?', '57', '67', '77', '87', 'B'),
('matematika', '4', '7 x 8 = ...', '54', '56', '58', '64', 'B'),
('matematika', '5', 'Berapa hasil dari 144 ÷ 12?', '10', '11', '12', '13', 'C');

-- ================================================================
-- Sample Data: Questions - SAINS (5 soal)
-- ================================================================
INSERT INTO questions (kategori, kelas, soal, opsi_a, opsi_b, opsi_c, opsi_d, jawaban_benar) VALUES
('sains', '3', 'Hewan yang bisa terbang adalah...', 'Ikan', 'Burung', 'Ular', 'Katak', 'B'),
('sains', '3', 'Matahari terbit dari arah...', 'Barat', 'Utara', 'Timur', 'Selatan', 'C'),
('sains', '4', 'Bagian tubuh yang digunakan untuk bernapas adalah...', 'Jantung', 'Paru-paru', 'Lambung', 'Ginjal', 'B'),
('sains', '4', 'Air akan membeku pada suhu...', '0°C', '10°C', '50°C', '100°C', 'A'),
('sains', '5', 'Planet terbesar di tata surya adalah...', 'Mars', 'Saturnus', 'Jupiter', 'Neptunus', 'C');

-- ================================================================
-- Sample Data: Questions - BAHASA INDONESIA (5 soal)
-- ================================================================
INSERT INTO questions (kategori, kelas, soal, opsi_a, opsi_b, opsi_c, opsi_d, jawaban_benar) VALUES
('bahasa', '3', 'Lawan kata dari "besar" adalah...', 'Tinggi', 'Kecil', 'Lebar', 'Panjang', 'B'),
('bahasa', '3', 'Huruf kapital digunakan di awal...', 'Kata', 'Paragraf', 'Kalimat', 'Baris', 'C'),
('bahasa', '4', 'Kata "berlari" termasuk jenis kata...', 'Kata benda', 'Kata sifat', 'Kata kerja', 'Kata ganti', 'C'),
('bahasa', '4', 'Sinonim dari kata "cantik" adalah...', 'Jelek', 'Indah', 'Buruk', 'Kotor', 'B'),
('bahasa', '5', 'Tanda baca yang digunakan di akhir kalimat tanya adalah...', 'Titik (.)', 'Koma (,)', 'Tanda seru (!)', 'Tanda tanya (?)', 'D');

-- ================================================================
-- Sample Data: Quiz Attempts
-- ================================================================
INSERT INTO quiz_attempts (user_id, kategori, jumlah_benar, total_soal, skor) VALUES
(1, 'matematika', 4, 5, 80),
(1, 'sains', 3, 5, 60),
(2, 'matematika', 5, 5, 100),
(2, 'bahasa', 4, 5, 80),
(3, 'sains', 5, 5, 100),
(3, 'matematika', 5, 5, 100);

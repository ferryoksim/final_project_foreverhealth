-- ============================================================================
-- Forever Health: Website Health & Wellbeing Tracker (SDGs 3)
-- Database Schema & Dummy Data (7 Hari Terakhir + 1 Admin + 2 User + 6 Artikel)
-- Password seluruh akun demo: Password123
-- ============================================================================

CREATE DATABASE IF NOT EXISTS foreverhealth CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE foreverhealth;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS articles;
DROP TABLE IF EXISTS workout_logs;
DROP TABLE IF EXISTS heart_rate_logs;
DROP TABLE IF EXISTS calorie_logs;
DROP TABLE IF EXISTS step_logs;
DROP TABLE IF EXISTS sleep_logs;
DROP TABLE IF EXISTS user_goals;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('user','admin') NOT NULL DEFAULT 'user',
  gender ENUM('male','female') NULL,
  birth_date DATE NULL,
  height_cm DECIMAL(5,1) NULL,
  weight_kg DECIMAL(5,1) NULL,
  activity_level ENUM('sedentary','light','moderate','active','very_active') NOT NULL DEFAULT 'sedentary',
  photo VARCHAR(255) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE user_goals (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL UNIQUE,
  sleep_target_hours DECIMAL(3,1) NOT NULL DEFAULT 8.0,
  step_target INT NOT NULL DEFAULT 8000,
  calorie_target INT NULL,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE sleep_logs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  sleep_date DATE NOT NULL,
  bed_time TIME NOT NULL,
  wake_time TIME NOT NULL,
  duration_minutes INT NOT NULL,
  quality TINYINT NOT NULL DEFAULT 3,
  notes VARCHAR(255) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_sleep_user_date (user_id, sleep_date),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE step_logs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  log_date DATE NOT NULL,
  steps INT NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_steps_user_date (user_id, log_date),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE calorie_logs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  log_date DATE NOT NULL,
  meal_type ENUM('breakfast','lunch','dinner','snack') NOT NULL,
  food_name VARCHAR(150) NOT NULL,
  calories INT NOT NULL,
  notes VARCHAR(255) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE heart_rate_logs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  measured_at DATETIME NOT NULL,
  bpm SMALLINT NOT NULL,
  condition_type ENUM('resting','active','post_workout') NOT NULL DEFAULT 'resting',
  notes VARCHAR(255) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE workout_logs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  workout_date DATE NOT NULL,
  workout_type ENUM('walking','running','cycling','swimming','jump_rope','gym','yoga','other') NOT NULL,
  duration_minutes INT NOT NULL,
  distance_km DECIMAL(5,2) NULL,
  calories_burned INT NOT NULL DEFAULT 0,
  notes VARCHAR(255) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE articles (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(200) NOT NULL,
  category ENUM('gizi','tidur','olahraga','jantung','mental','gaya_hidup') NOT NULL,
  summary VARCHAR(300) NOT NULL,
  content TEXT NOT NULL,
  image VARCHAR(255) NULL,
  source VARCHAR(255) NULL,
  author_id INT NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (author_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- DATA DUMMY PENGGUNA (1 Admin + 2 User Persona sesuai PRD)
-- Password semua akun: Password123
-- ============================================================================
INSERT INTO users (id, name, email, password, role, gender, birth_date, height_cm, weight_kg, activity_level) VALUES
(1, 'Admin Forever Health', 'admin@foreverhealth.local', '$2y$10$V9xgLwL4B9OdlKAII8EEfuT5WuzkIs94TqpgIfZByAq8Pj.JQLb5u', 'admin', 'male', '1995-05-14', 173.0, 68.0, 'moderate'),
(2, 'Rina Maharani', 'rina@foreverhealth.local', '$2y$10$V9xgLwL4B9OdlKAII8EEfuT5WuzkIs94TqpgIfZByAq8Pj.JQLb5u', 'user', 'female', '2006-03-18', 160.0, 53.5, 'light'),
(3, 'Dimas Pratama', 'dimas@foreverhealth.local', '$2y$10$V9xgLwL4B9OdlKAII8EEfuT5WuzkIs94TqpgIfZByAq8Pj.JQLb5u', 'user', 'male', '1998-08-22', 175.0, 82.0, 'moderate');

INSERT INTO user_goals (user_id, sleep_target_hours, step_target, calorie_target) VALUES
(1, 8.0, 8000, 2200),
(2, 8.0, 8000, 1750),
(3, 7.5, 9000, 2100);

-- ============================================================================
-- DATA DUMMY 7 HARI TERAKHIR UNTUK USER DEMO (Rina id=2 & Dimas id=3)
-- Menggunakan CURDATE() agar dashboard selalu terisi saat hari demo
-- ============================================================================

-- Sleep Logs (Rina)
INSERT INTO sleep_logs (user_id, sleep_date, bed_time, wake_time, duration_minutes, quality, notes) VALUES
(2, DATE_SUB(CURDATE(), INTERVAL 6 DAY), '23:45:00', '06:15:00', 390, 3, 'Begadang menyelesaikan tugas kuliah'),
(2, DATE_SUB(CURDATE(), INTERVAL 5 DAY), '00:15:00', '06:00:00', 345, 2, 'Tidur terlalu larut'),
(2, DATE_SUB(CURDATE(), INTERVAL 4 DAY), '22:45:00', '06:15:00', 450, 4, 'Tidur cukup nyenyak'),
(2, DATE_SUB(CURDATE(), INTERVAL 3 DAY), '23:00:00', '06:30:00', 450, 4, 'Bangun terasa segar'),
(2, DATE_SUB(CURDATE(), INTERVAL 2 DAY), '23:20:00', '06:20:00', 420, 4, 'Pas 7 jam'),
(2, DATE_SUB(CURDATE(), INTERVAL 1 DAY), '22:30:00', '06:15:00', 465, 5, 'Kualitas tidur sangat baik'),
(2, CURDATE(), '22:50:00', '06:35:00', 465, 4, 'Siap beraktivitas pagi');

-- Sleep Logs (Dimas)
INSERT INTO sleep_logs (user_id, sleep_date, bed_time, wake_time, duration_minutes, quality, notes) VALUES
(3, DATE_SUB(CURDATE(), INTERVAL 2 DAY), '23:10:00', '06:10:00', 420, 4, 'Istirahat cukup'),
(3, DATE_SUB(CURDATE(), INTERVAL 1 DAY), '22:40:00', '06:10:00', 450, 4, 'Nyenyak setelah olahraga sore'),
(3, CURDATE(), '23:00:00', '06:30:00', 450, 5, 'Bangun pagi fit');

-- Step Logs (Rina)
INSERT INTO step_logs (user_id, log_date, steps) VALUES
(2, DATE_SUB(CURDATE(), INTERVAL 6 DAY), 5400),
(2, DATE_SUB(CURDATE(), INTERVAL 5 DAY), 6850),
(2, DATE_SUB(CURDATE(), INTERVAL 4 DAY), 8200),
(2, DATE_SUB(CURDATE(), INTERVAL 3 DAY), 7400),
(2, DATE_SUB(CURDATE(), INTERVAL 2 DAY), 9150),
(2, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 8600),
(2, CURDATE(), 6450);

-- Step Logs (Dimas)
INSERT INTO step_logs (user_id, log_date, steps) VALUES
(3, DATE_SUB(CURDATE(), INTERVAL 2 DAY), 8900),
(3, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 10200),
(3, CURDATE(), 7300);

-- Calorie Logs (Rina - 7 hari terakhir + detail hari ini)
INSERT INTO calorie_logs (user_id, log_date, meal_type, food_name, calories, notes) VALUES
(2, DATE_SUB(CURDATE(), INTERVAL 6 DAY), 'lunch', 'Nasi ayam teriyaki & tumis buncis', 650, NULL),
(2, DATE_SUB(CURDATE(), INTERVAL 6 DAY), 'dinner', 'Sup ayam bening & kentang rebus', 520, NULL),
(2, DATE_SUB(CURDATE(), INTERVAL 5 DAY), 'breakfast', 'Roti gandum selai kacang & susu', 380, NULL),
(2, DATE_SUB(CURDATE(), INTERVAL 5 DAY), 'lunch', 'Gado-gado lontong porsi sedang', 580, NULL),
(2, DATE_SUB(CURDATE(), INTERVAL 5 DAY), 'dinner', 'Ikan kembung bakar & lalapan', 490, NULL),
(2, DATE_SUB(CURDATE(), INTERVAL 4 DAY), 'breakfast', 'Oatmeal pisang & madu', 340, NULL),
(2, DATE_SUB(CURDATE(), INTERVAL 4 DAY), 'lunch', 'Nasi merah, dada ayam panggang, capcay', 620, NULL),
(2, DATE_SUB(CURDATE(), INTERVAL 4 DAY), 'dinner', 'Tumis tahu tempe & sayur bayam', 460, NULL),
(2, DATE_SUB(CURDATE(), INTERVAL 3 DAY), 'breakfast', 'Telur rebus 2 butir & roti bakar', 320, NULL),
(2, DATE_SUB(CURDATE(), INTERVAL 3 DAY), 'lunch', 'Soto ayam bening & nasi', 560, NULL),
(2, DATE_SUB(CURDATE(), INTERVAL 3 DAY), 'dinner', 'Pecel sayur & tempe bacem', 510, NULL),
(2, DATE_SUB(CURDATE(), INTERVAL 2 DAY), 'breakfast', 'Smoothie mangga yogurt plain', 290, NULL),
(2, DATE_SUB(CURDATE(), INTERVAL 2 DAY), 'lunch', 'Nasi putih, pepes ikan mas, sayur asem', 640, NULL),
(2, DATE_SUB(CURDATE(), INTERVAL 2 DAY), 'dinner', 'Salad sayur & dada ayam suwir', 430, NULL),
(2, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'breakfast', 'Bubur ayam tanpa cakwe', 350, NULL),
(2, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'lunch', 'Nasi merah, rendang daging 1 potong, daun singkong', 690, NULL),
(2, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'dinner', 'Sup krim jagung & roti panggang', 440, NULL),
(2, CURDATE(), 'breakfast', 'Oatmeal susu rendah lemak & potongan apel', 340, 'Sarapan pagi sebelum kuliah'),
(2, CURDATE(), 'lunch', 'Nasi merah, ayam panggang bumbu kuning, tumis kangkung', 610, 'Makan siang di kantin'),
(2, CURDATE(), 'snack', 'Kacang almond panggang & teh tawar hangat', 180, 'Camilan sore');

-- Heart Rate Logs (Rina)
INSERT INTO heart_rate_logs (user_id, measured_at, bpm, condition_type, notes) VALUES
(2, CONCAT(DATE_SUB(CURDATE(), INTERVAL 5 DAY), ' 07:00:00'), 74, 'resting', 'Bangun tidur pagi'),
(2, CONCAT(DATE_SUB(CURDATE(), INTERVAL 4 DAY), ' 17:15:00'), 138, 'post_workout', 'Selesai jogging ringan 30 menit'),
(2, CONCAT(DATE_SUB(CURDATE(), INTERVAL 3 DAY), ' 07:10:00'), 71, 'resting', 'Kondisi rileks'),
(2, CONCAT(DATE_SUB(CURDATE(), INTERVAL 2 DAY), ' 16:45:00'), 126, 'active', 'Jalan cepat sore'),
(2, CONCAT(DATE_SUB(CURDATE(), INTERVAL 1 DAY), ' 06:50:00'), 69, 'resting', 'Istirahat pagi'),
(2, CONCAT(CURDATE(), ' 07:05:00'), 70, 'resting', 'Detak istirahat stabil pagi ini');

-- Workout Logs (Rina - berat 53.5 kg)
INSERT INTO workout_logs (user_id, workout_date, workout_type, duration_minutes, distance_km, calories_burned, notes) VALUES
(2, DATE_SUB(CURDATE(), INTERVAL 5 DAY), 'walking', 40, 2.80, 125, 'Jalan santai keliling kompleks'),
(2, DATE_SUB(CURDATE(), INTERVAL 4 DAY), 'running', 30, 4.10, 214, 'Jogging pagi di taman'),
(2, DATE_SUB(CURDATE(), INTERVAL 2 DAY), 'yoga', 45, NULL, 100, 'Stretching & relaksasi punggung'),
(2, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'cycling', 35, 9.50, 234, 'Bersepeda sore');

-- ============================================================================
-- DATA DUMMY ARTIKEL EDUKASI KESEHATAN (Minimal 6 Artikel, seluruh kategori)
-- ============================================================================
INSERT INTO articles (title, category, summary, content, image, source, author_id) VALUES
(
  'Mengapa Tidur 7–9 Jam Setiap Malam Krusial untuk Mencegah Penyakit Kronis?',
  'tidur',
  '"Kurang tidur kronis meningkatkan risiko gangguan metabolisme, tekanan darah tinggi, serta penurunan konsentrasi harian."',
  'Tidur bukan sekadar waktu istirahat pasif, melainkan fase pemulihan aktif bagi sistem saraf, hormon, dan kekebalan tubuh. Pada orang dewasa, durasi tidur ideal berada pada rentang 7 hingga 9 jam setiap malam.

Ketika seseorang rutin tidur kurang dari 6 jam, tubuh mengalami peningkatan hormon stres kortisol serta gangguan regulasi hormon lapar (ghrelin dan leptin). Akibatnya, nafsu makan terhadap makanan tinggi gula dan kalori cenderung meningkat.

Langkah praktis memperbaiki kualitas tidur meliputi: menetapkan jam tidur dan bangun yang konsisten setiap hari, mengurangi paparan layar gawai 45 menit sebelum tidur, serta menghindari konsumsi kafein pada sore hingga malam hari.',
  NULL,
  'Kementerian Kesehatan RI · Pedoman Kesehatan Tidur',
  1
),
(
  'Panduan Isi Piringku: Menyeimbangkan Karbohidrat, Protein, dan Serat Harian',
  'gizi',
  '"Prinsip gizi seimbang membantu menjaga berat badan ideal sekaligus menstabilkan kadar gula darah sepanjang hari."',
  'Pola makan seimbang tidak harus rumit atau mahal. Melalui konsep Isi Piringku, setengah bagian piring makan dianjurkan berisi sayuran dan buah-buahan yang kaya serat, vitamin, dan mineral, sedangkan setengah lainnya terbagi atas makanan pokok sumber karbohidrat serta lauk-pauk sumber protein.

Memilih karbohidrat kompleks seperti nasi merah, ubi, atau oat memberikan pelepasan energi yang lebih stabil dibandingkan gula sederhana. Kombinasikan dengan sumber protein rendah lemak seperti ikan, dada ayam tanpa kulit, telur, tahu, dan tempe.

Mencatat asupan kalori harian membantu Anda mengenali porsi makan sebenarnya tanpa perlu melakukan diet ekstrem di bawah 1.200 kkal per hari.',
  NULL,
  'Kementerian Kesehatan RI · Pedoman Gizi Seimbang',
  1
),
(
  'Target 8.000 Langkah Sehari: Dampak Nyata Jalan Kaki bagi Kesehatan Metabolik',
  'olahraga',
  '"Berjalan kaki secara rutin adalah aktivitas fisik paling mudah diakses untuk menurunkan risiko diabetes tipe 2 dan obesitas."',
  'Anda tidak selalu membutuhkan peralatan gym mahal untuk mulai aktif bergerak. Berjalan kaki dengan intensitas sedang sebanyak 7.000 hingga 10.000 langkah per hari terbukti membantu meningkatkan sensitivitas insulin, membakar kalori ekstra, serta memperkuat otot kaki dan sendi.

Bagi mahasiswa maupun pekerja kantoran yang banyak duduk, cobalah memecah target langkah menjadi sesi-sesi singkat: berjalan 10 menit setelah makan siang, memilih tangga dibanding lift untuk 2–3 lantai, dan berjalan santai di sore hari.

Konsistensi setiap hari jauh lebih bermanfaat dibandingkan olahraga berat yang hanya dilakukan sesekali.',
  NULL,
  'World Health Organization (WHO) · Physical Activity Guidelines',
  1
),
(
  'Memahami Detak Jantung Istirahat dan Zona Latihan Kardiovaskular',
  'jantung',
  '"Mengetahui denyut nadi normal saat istirahat dan zona latihan membantu menjaga kesehatan jantung tetap optimal dan aman."',
  'Detak jantung istirahat orang dewasa umumnya berkisar antara 60 hingga 100 denyut per menit (bpm). Denyut istirahat yang cenderung rendah dalam rentang normal sering kali mencerminkan efisiensi kerja otot jantung yang baik.

Saat berolahraga, detak jantung meningkat untuk menyalurkan oksigen ke otot. Menggunakan patokan estimasi detak jantung maksimum (220 dikurangi usia), zona latihan sedang berada di kisaran 70% hingga 80% HRmax—zona yang efektif melatih kebugaran jantung dan paru-paru tanpa membebani tubuh secara berlebihan.

Selalu lakukan pemanasan sebelum latihan dan pendinginan setelahnya, serta segera hentikan aktivitas bila muncul rasa pusing atau nyeri dada.',
  NULL,
  'American Heart Association (AHA) · Target Heart Rates',
  1
),
(
  'Mengelola Stres Akademik dan Pekerjaan demi Kesehatan Mental (SDGs 3.4)',
  'mental',
  '"Kesehatan mental adalah bagian tak terpisahkan dari kesejahteraan menyeluruh. Kenali teknik sederhana meredakan stres harian."',
  'Target 3.4 dalam Sustainable Development Goals (SDGs) menekankan pentingnya promosi kesehatan mental dan kesejahteraan di samping pencegahan penyakit tidak menular. Stres berkepanjangan akibat tekanan studi maupun pekerjaan dapat memicu kelelahan emosional dan gangguan tidur.

Beberapa langkah sederhana yang dapat diterapkan sehari-hari antara lain teknik pernapasan dalam (tarik napas 4 detik, tahan 4 detik, hembuskan 6 detik), meluangkan waktu 20–30 menit untuk aktivitas fisik ringan, serta menjaga batasan waktu istirahat dari layar digital.

Jangan ragu bercerita kepada teman tepercaya, keluarga, atau konselor profesional ketika beban terasa berat.',
  NULL,
  'WHO · Mental Health and Well-being Promotion',
  1
),
(
  'Hidrasi Cukup dan Mengurangi Minuman Berpemanis dalam Kemasan',
  'gaya_hidup',
  '"Mengganti minuman tinggi gula dengan air putih adalah kebiasaan kecil yang berdampak besar bagi kesehatan jangka panjang."',
  'Banyak orang tidak menyadari bahwa satu botol minuman manis dalam kemasan dapat menyumbang 150 hingga 250 kkal gula tambahan tanpa memberikan rasa kenyang. Jika dikonsumsi setiap hari, kebiasaan ini mempercepat kenaikan berat badan dan risiko resistensi insulin.

Biasakan membawa botol air minum pribadi ke kampus atau tempat kerja dengan target konsumsi sekitar 2 liter air per hari (disesuaikan dengan aktivitas fisik dan cuaca). Jika menginginkan variasi rasa, tambahkan irisan lemon, daun mint, atau teh tawar tanpa gula.',
  NULL,
  'Kementerian Kesehatan RI · Gerakan Masyarakat Hidup Sehat (GERMAS)',
  1
);

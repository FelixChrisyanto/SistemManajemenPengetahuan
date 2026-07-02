-- Database Setup for KMS Guru Platform
-- Create Database: kms_guru
-- ------------------------------------------------------

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

-- 1. Create Tables
-- ------------------------------------------------------

CREATE TABLE IF NOT EXISTS `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL UNIQUE,
  `password` varchar(255) NOT NULL,
  `role` enum('teacher','principal','admin') NOT NULL,
  `avatar` varchar(50) DEFAULT NULL,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `categories` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(50) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `materials` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text,
  `file_path` varchar(255) DEFAULT NULL,
  `status` enum('pending','approved','rejected') DEFAULT 'pending',
  `views` int(11) DEFAULT 0,
  `downloads` int(11) DEFAULT 0,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `forum_threads` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `content` text NOT NULL,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `forum_replies` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `thread_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `content` text NOT NULL,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`thread_id`) REFERENCES `forum_threads`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. Insert Sample Data (3 per table)
-- ------------------------------------------------------

-- Users (Password: password123)
INSERT INTO `users` (`name`, `email`, `password`, `role`, `avatar`) VALUES
('Budi Santoso, S.Pd.', 'guru@test.com', '$2y$10$8KqSaeS8v1YI.Z2qZ7WkzeqUUP0mO2.YpW4vU.W/z2F6uHl9x.mGy', 'teacher', 'B'),
('Drs. H. Ahmad Fauzi', 'kepsek@test.com', '$2y$10$8KqSaeS8v1YI.Z2qZ7WkzeqUUP0mO2.YpW4vU.W/z2F6uHl9x.mGy', 'principal', 'A'),
('Super Admin', 'admin@test.com', '$2y$10$8KqSaeS8v1YI.Z2qZ7WkzeqUUP0mO2.YpW4vU.W/z2F6uHl9x.mGy', 'admin', 'S');

-- Categories
INSERT INTO `categories` (`name`) VALUES
('Media Pembelajaran'),
('Modul Ajar'),
('Kurikulum Merdeka');

-- Materials
INSERT INTO `materials` (`user_id`, `category_id`, `title`, `description`, `file_path`, `status`, `views`) VALUES
(1, 1, 'Video Pembelajaran Matematika Kreatif', 'Metode baru mengajarkan perkalian dasar untuk SD.', 'math_video.mp4', 'approved', 45),
(1, 2, 'Modul P5 Kurikulum Merdeka', 'Panduan lengkap proyek penguatan profil pelajar pancasila.', 'modul_p5.pdf', 'approved', 120),
(1, 3, 'Strategi Manajemen Kelas', 'Tips menghadapi siswa yang super aktif di kelas.', 'manajemen_kelas.pdf', 'pending', 0);

-- Forum Threads
INSERT INTO `forum_threads` (`user_id`, `category_id`, `title`, `content`) VALUES
(1, 3, 'Diskusi Implementasi Kurikulum Merdeka', 'Bagaimana kabar sekolah teman-teman dalam menerapkan Kurikulum Merdeka di semester ini?'),
(2, 2, 'Pertemuan Rutin MGMP', 'Akan segera dilaksanakan pertemuan MGMP untuk wilayah Jabodetabek pada minggu depan.'),
(3, 1, 'Update Platform KMS', 'Kami telah menambahkan fitur baru untuk pencarian materi yang lebih cepat.');

-- Forum Replies
INSERT INTO `forum_replies` (`thread_id`, `user_id`, `content`) VALUES
(1, 2, 'Di sekolah kami alhamdulillah lancar, meskipun masih ada beberapa kendala pada modul ajar.'),
(1, 1, 'Terima kasih informasinya Pak Kepsek, kami para guru terus berusaha beradaptasi.'),
(2, 1, 'Siap hadir Pak Fauzi, mohon info lokasi pastinya mendetil.');

COMMIT;

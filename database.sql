CREATE DATABASE IF NOT EXISTS latihan_oop CHARACTER SET utf8mb4;
USE latihan_oop;
CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('admin','user') NOT NULL DEFAULT 'user'
);
CREATE TABLE IF NOT EXISTS artikel (
  id INT AUTO_INCREMENT PRIMARY KEY,
  judul VARCHAR(200) NOT NULL,
  isi TEXT NOT NULL
);
INSERT IGNORE INTO users (username,password,role) VALUES
('admin','$2y$10$T4qBLllC/tIwke6F8KvBY.41KfvdUr8cAy1yZOBvxZ91xtuBbaC7y','admin'),
('user','$2y$10$o6GohCM92VPIMoUJ40O2VexSjBq5ABuFeVHJvK1g5ivZqC/TAEBuS','user');
INSERT INTO artikel (judul,isi) VALUES ('Belajar API','REST API mengirim data dalam format JSON.');

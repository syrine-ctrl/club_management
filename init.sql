-- 1. Table Utilisateurs
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'organisateur', 'utilisateur') DEFAULT 'utilisateur'
) ENGINE=InnoDB;

-- 2. Table Catégories
CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    icon VARCHAR(50) DEFAULT 'fa-folder'
) ENGINE=InnoDB;

-- 3. Table Clubs
CREATE TABLE IF NOT EXISTS clubs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    id_category INT,
    id_owner INT, -- L'utilisateur (organisateur) qui a créé le club
    status ENUM('en_attente', 'accepte', 'refuse') DEFAULT 'en_attente',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_category) REFERENCES categories(id) ON DELETE SET NULL,
    FOREIGN KEY (id_owner) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 4. Table des Membres (Pour savoir qui est dans quel club)
CREATE TABLE IF NOT EXISTS club_members (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_club INT,
    id_user INT,
    date_join TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_club) REFERENCES clubs(id) ON DELETE CASCADE,
    FOREIGN KEY (id_user) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- --- INSERTIONS DE TEST ---

-- Admin (password: 123456 - d'après ton hash précédent)
INSERT IGNORE INTO users (username, email, password, role) VALUES
('isitcom', 'isitcom@club.com', '$2y$10$Kr0zX.4vSr7IA26QTNnYC.7WvQBoxM0ayTTy4Z/.i5lY2nTYJLQPC', 'admin');

-- Un organisateur de test
INSERT IGNORE INTO users (username, email, password, role) VALUES
('ahmed_org', 'ahmed@test.com', '$2y$10$Kr0zX.4vSr7IA26QTNnYC.7WvQBoxM0ayTTy4Z/.i5lY2nTYJLQPC', 'organisateur');

-- Catégories
INSERT IGNORE INTO categories (name, icon) VALUES 
('Sport', 'fa-soccer-ball'), 
('Culture', 'fa-theater-masks'), 
('Technologie', 'fa-laptop-code');

-- Clubs de test (un en attente, un accepté)
INSERT IGNORE INTO clubs (name, description, id_category, id_owner, status) VALUES 
('Club Football', 'Club de foot de l\'ISITCOM', 1, 2, 'en_attente'),
('Robotique', 'Innovation et tech', 3, 2, 'accepte');
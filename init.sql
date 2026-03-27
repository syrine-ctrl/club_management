-- 1. Table Utilisateurs (Admin, Organisateurs, Membres)
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role VARCHAR(50) NOT NULL -- 'admin', 'organisateur', 'utilisateur'
);

-- 2. Table Catégories (Doit être créée avant Clubs)
CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    icon VARCHAR(50) DEFAULT 'fa-folder'
);

-- 3. Table Clubs
CREATE TABLE IF NOT EXISTS clubs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    id_category INT,
    -- Ajout du statut pour ton Use Case "Valider Club"
    status ENUM('en_attente', 'accepte', 'refuse') DEFAULT 'en_attente',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_category) REFERENCES categories(id) ON DELETE SET NULL
);

-- --- INSERTIONS DE TEST ---

-- Admin par défaut (ton admin isitcom)
INSERT IGNORE INTO users (username, email, password, role) VALUES
('isitcom', 'isitcom@club.com', '$2y$10$Kr0zX.4vSr7IA26QTNnYC.7WvQBoxM0ayTTy4Z/.i5lY2nTYJLQPC', 'admin');

-- Catégories de base
INSERT IGNORE INTO categories (name, icon) VALUES 
('Sport', 'fa-soccer-ball'), 
('Culture', 'fa-theater-masks'), 
('Technologie', 'fa-laptop-code');

-- Un club en attente pour tester ton interface Admin
INSERT IGNORE INTO clubs (name, description, id_category, status) VALUES 
('Club Football', 'Club de foot local', 1, 'en_attente');
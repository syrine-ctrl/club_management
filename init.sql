-- ============================================
-- CLUB CONNECT - Consolidated Database Schema
-- Last Update: 2026-04-05
-- ============================================

-- 1. Table Utilisateurs
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'organisateur', 'utilisateur') DEFAULT 'utilisateur',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 2. Table Catégories (CONSOLIDATED)
CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    icon VARCHAR(50) DEFAULT 'fa-folder',
    description TEXT DEFAULT NULL,
    color_theme VARCHAR(50) DEFAULT '#4f46e5',
    cover_image VARCHAR(255) DEFAULT '',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 3. Table Clubs (CONSOLIDATED)
CREATE TABLE IF NOT EXISTS clubs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    description TEXT,
    logo VARCHAR(255) DEFAULT NULL,
    cover_image VARCHAR(255) DEFAULT NULL,
    id_category INT,
    id_owner INT,
    status ENUM('en_attente', 'accepte', 'refuse', 'actif', 'desactive') DEFAULT 'en_attente',
    rejection_reason TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (id_category) REFERENCES categories(id) ON DELETE SET NULL,
    FOREIGN KEY (id_owner) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 4. Table des Membres
CREATE TABLE IF NOT EXISTS club_members (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_club INT,
    id_user INT,
    date_join TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_club) REFERENCES clubs(id) ON DELETE CASCADE,
    FOREIGN KEY (id_user) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_membership (id_club, id_user)
) ENGINE=InnoDB;

-- 5. Table ÉVÉNEMENTS
CREATE TABLE IF NOT EXISTS events (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_club INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    event_date DATETIME NOT NULL,
    location VARCHAR(200) DEFAULT NULL,
    capacity INT DEFAULT 0,
    status ENUM('recent', 'past') DEFAULT 'recent',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (id_club) REFERENCES clubs(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 6. Table Images des Événements
CREATE TABLE IF NOT EXISTS event_images (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_event INT NOT NULL,
    image_path VARCHAR(255) NOT NULL,
    is_primary BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_event) REFERENCES events(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 7. Table RÉSERVATIONS
CREATE TABLE IF NOT EXISTS reservations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_event INT NOT NULL,
    id_user INT NOT NULL,
    status ENUM('confirmed', 'cancelled') DEFAULT 'confirmed',
    reservation_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    cancelled_at TIMESTAMP NULL,
    FOREIGN KEY (id_event) REFERENCES events(id) ON DELETE CASCADE,
    FOREIGN KEY (id_user) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_reservation (id_event, id_user)
) ENGINE=InnoDB;

-- 8. Table AVIS (Reviews)
CREATE TABLE IF NOT EXISTS reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_event INT NOT NULL,
    id_user INT NOT NULL,
    rating INT NOT NULL CHECK (rating BETWEEN 1 AND 5),
    comment TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_event) REFERENCES events(id) ON DELETE CASCADE,
    FOREIGN KEY (id_user) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_review (id_event, id_user)
) ENGINE=InnoDB;

-- 9. Table LOGS ACTIVITÉS
CREATE TABLE IF NOT EXISTS activity_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_user INT NOT NULL,
    id_club INT DEFAULT NULL,
    action_type ENUM('create', 'update', 'delete', 'validate', 'activate', 'deactivate') NOT NULL,
    entity_type ENUM('club', 'event', 'category', 'club_request') NOT NULL,
    entity_id INT,
    description TEXT,
    old_values TEXT DEFAULT NULL,
    new_values TEXT DEFAULT NULL,
    ip_address VARCHAR(45) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_user) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (id_club) REFERENCES clubs(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 10. Table STATISTIQUES DU SITE
CREATE TABLE IF NOT EXISTS site_stats (
    id INT AUTO_INCREMENT PRIMARY KEY,
    stat_date DATE NOT NULL UNIQUE,
    page_views INT DEFAULT 0,
    unique_visitors INT DEFAULT 0,
    registered_users INT DEFAULT 0,
    active_reservations INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 11. Table NOTIFICATIONS
CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT DEFAULT NULL,
    type ENUM('club_request', 'club_accepted', 'club_rejected', 'event_created', 'review_added', 'system') NOT NULL,
    title VARCHAR(200) NOT NULL,
    message TEXT,
    is_read BOOLEAN DEFAULT FALSE,
    related_id INT DEFAULT NULL,
    related_type VARCHAR(50) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 12. Table STATISTIQUES CLUBS
CREATE TABLE IF NOT EXISTS club_stats (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_club INT NOT NULL UNIQUE,
    view_count INT DEFAULT 0,
    total_participants INT DEFAULT 0,
    total_events INT DEFAULT 0,
    avg_rating DECIMAL(3,2) DEFAULT 0.00,
    last_viewed TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (id_club) REFERENCES clubs(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================
-- IDEMPOTENT DATA SEEDING
-- ============================================

-- Admin
INSERT INTO users (id, username, email, password, role) VALUES
(1, 'isitcom', 'isitcom@club.com', '$2y$10$Kr0zX.4vSr7IA26QTNnYC.7WvQBoxM0ayTTy4Z/.i5lY2nTYJLQPC', 'admin')
ON DUPLICATE KEY UPDATE username=VALUES(username);

-- Test Organizer
INSERT INTO users (id, username, email, password, role) VALUES
(2, 'ahmed_org', 'ahmed@test.com', '$2y$10$Kr0zX.4vSr7IA26QTNnYC.7WvQBoxM0ayTTy4Z/.i5lY2nTYJLQPC', 'organisateur')
ON DUPLICATE KEY UPDATE username=VALUES(username);

-- Test User
INSERT INTO users (id, username, email, password, role) VALUES
(3, 'fatima_user', 'fatima@test.com', '$2y$10$Kr0zX.4vSr7IA26QTNnYC.7WvQBoxM0ayTTy4Z/.i5lY2nTYJLQPC', 'utilisateur')
ON DUPLICATE KEY UPDATE username=VALUES(username);

-- Categories
INSERT INTO categories (id, name, icon) VALUES
(1, 'Sport', 'fa-soccer-ball'),
(2, 'Culture', 'fa-theater-masks'),
(3, 'Technologie', 'fa-laptop-code'),
(4, 'Arts', 'fa-palette'),
(5, 'Sciences', 'fa-flask'),
(6, 'Musique', 'fa-music'),
(7, 'Jeux', 'fa-gamepad'),
(8, 'Entrepreneuriat', 'fa-briefcase')
ON DUPLICATE KEY UPDATE name=VALUES(name);

-- Clubs
INSERT INTO clubs (id, name, description, id_category, id_owner, status) VALUES
(1, 'Club Football ISITCOM', 'Club de foot de l''ISITCOM', 1, 2, 'actif'),
(2, 'Club Robotique', 'Innovation et tech', 3, 2, 'actif'),
(3, 'Club Théâtre', 'Expression artistique', 2, 2, 'en_attente'),
(4, 'Club Coding', 'Apprenez à coder ensemble', 3, 2, 'desactive')
ON DUPLICATE KEY UPDATE name=VALUES(name);

-- Re-assign stats for seeded clubs
INSERT IGNORE INTO club_stats (id_club) VALUES (1), (2), (3), (4);

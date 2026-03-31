-- ============================================
-- CLUB CONNECT - Structure de la Base de Données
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

-- 2. Table Catégories
CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    icon VARCHAR(50) DEFAULT 'fa-folder',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 3. Table Clubs
CREATE TABLE IF NOT EXISTS clubs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    logo VARCHAR(255) DEFAULT NULL,
    id_category INT,
    id_owner INT,
    status ENUM('en_attente', 'accepte', 'refuse', 'actif', 'desactive') DEFAULT 'en_attente',
    rejection_reason TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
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

-- 9. Table LOGS ACTIVITÉS (pour suivre les actions des organisateurs)
CREATE TABLE IF NOT EXISTS activity_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_user INT NOT NULL,
    id_club INT DEFAULT NULL,
    action_type ENUM('create', 'update', 'delete', 'validate', 'activate', 'deactivate') NOT NULL,
    entity_type ENUM('club', 'event', 'category', 'club_request') NOT NULL,
    entity_id INT,
    description TEXT,
    old_values JSON DEFAULT NULL,
    new_values JSON DEFAULT NULL,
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
-- DONNÉES DE TEST
-- ============================================

-- Admin (password: 123456)
INSERT INTO users (username, email, password, role) VALUES
('isitcom', 'isitcom@club.com', '$2y$10$Kr0zX.4vSr7IA26QTNnYC.7WvQBoxM0ayTTy4Z/.i5lY2nTYJLQPC', 'admin')
ON DUPLICATE KEY UPDATE username=username;

-- Organisateur de test
INSERT INTO users (username, email, password, role) VALUES
('ahmed_org', 'ahmed@test.com', '$2y$10$Kr0zX.4vSr7IA26QTNnYC.7WvQBoxM0ayTTy4Z/.i5lY2nTYJLQPC', 'organisateur')
ON DUPLICATE KEY UPDATE username=username;

-- Utilisateur test
INSERT INTO users (username, email, password, role) VALUES
('fatima_user', 'fatima@test.com', '$2y$10$Kr0zX.4vSr7IA26QTNnYC.7WvQBoxM0ayTTy4Z/.i5lY2nTYJLQPC', 'utilisateur')
ON DUPLICATE KEY UPDATE username=username;

-- Catégories
INSERT INTO categories (name, icon) VALUES
('Sport', 'fa-soccer-ball'),
('Culture', 'fa-theater-masks'),
('Technologie', 'fa-laptop-code'),
('Arts', 'fa-palette'),
('Sciences', 'fa-flask'),
('Musique', 'fa-music'),
('Jeux', 'fa-gamepad'),
('Entrepreneuriat', 'fa-briefcase')
ON DUPLICATE KEY UPDATE name=name;

-- Clubs de test
INSERT INTO clubs (name, description, id_category, id_owner, status) VALUES
('Club Football ISITCOM', 'Club de foot de l''ISITCOM - Rejoignez-nous pour des matchs hebdomadaires!', 1, 2, 'actif'),
('Club Robotique', 'Innovation et tech - Construisez vos rêves robots!', 3, 2, 'actif'),
('Club Théâtre', 'Expression artistique et improvisation', 2, 2, 'en_attente'),
('Club Coding', 'Apprenez à coder ensemble', 3, 2, 'desactive')
ON DUPLICATE KEY UPDATE name=name;

-- Événements de test
INSERT INTO events (id_club, title, description, event_date, location, capacity, status) VALUES
(1, 'Tournoi Inter-Fac', 'Grand tournoi de football entre facultés', '2026-04-15 14:00:00', 'Stade Municipal', 100, 'recent'),
(1, 'Match Amical', 'Match amical contre le club de l''ENSA', '2026-03-20 10:00:00', 'Terrain ISITCOM', 50, 'past'),
(2, 'Hackathon 2026', '24h de coding intensif', '2026-04-20 09:00:00', 'Lab Informatique', 30, 'recent'),
(2, 'Workshop Python', 'Initiation à Python pour débutants', '2026-03-10 14:00:00', 'Salle A12', 25, 'past')
ON DUPLICATE KEY UPDATE title=title;

-- Mises à jour des stats clubs
INSERT INTO club_stats (id_club, view_count, total_participants, total_events, avg_rating) VALUES
(1, 450, 85, 2, 4.50),
(2, 320, 45, 2, 4.20),
(3, 0, 0, 0, 0.00),
(4, 150, 20, 0, 3.80)
ON DUPLICATE KEY UPDATE id_club=id_club;

-- Statistiques site (derniers 7 jours)
INSERT INTO site_stats (stat_date, page_views, unique_visitors, registered_users, active_reservations) VALUES
(DATE_SUB(CURDATE(), INTERVAL 6 DAY), 120, 45, 15, 8),
(DATE_SUB(CURDATE(), INTERVAL 5 DAY), 150, 52, 18, 12),
(DATE_SUB(CURDATE(), INTERVAL 4 DAY), 180, 60, 20, 15),
(DATE_SUB(CURDATE(), INTERVAL 3 DAY), 200, 70, 22, 18),
(DATE_SUB(CURDATE(), INTERVAL 2 DAY), 170, 58, 21, 14),
(DATE_SUB(CURDATE(), INTERVAL 1 DAY), 220, 75, 23, 20),
(CURDATE(), 250, 80, 25, 22)
ON DUPLICATE KEY UPDATE stat_date=stat_date;

-- Réservations de test
INSERT INTO reservations (id_event, id_user, status) VALUES
(1, 3, 'confirmed'),
(1, 2, 'confirmed'),
(3, 3, 'confirmed')
ON DUPLICATE KEY UPDATE status=status;

-- Avis de test
INSERT INTO reviews (id_event, id_user, rating, comment) VALUES
(2, 3, 5, 'Super match! L''équipe était top!'),
(4, 3, 4, 'Très bon workshop, j''ai appris beaucoup.')
ON DUPLICATE KEY UPDATE id_event=id_event;

-- Logs d'activité
INSERT INTO activity_logs (id_user, id_club, action_type, entity_type, entity_id, description) VALUES
(2, 1, 'create', 'event', 1, 'A créé l''événement "Tournoi Inter-Fac"'),
(2, 1, 'update', 'event', 1, 'A modifié la description de "Tournoi Inter-Fac"'),
(2, 2, 'create', 'event', 3, 'A créé l''événement "Hackathon 2026"')
ON DUPLICATE KEY UPDATE id_user=id_user;

-- Notifications
INSERT INTO notifications (user_id, type, title, message, related_id, related_type) VALUES
(NULL, 'club_request', 'Nouvelle demande de club', 'Ahmed a demandé à créer le club "Club Théâtre"', 3, 'club'),
(NULL, 'system', 'Bienvenue Admin', 'Bienvenue sur Club Connect!', NULL, 'system')
ON DUPLICATE KEY UPDATE type=type;

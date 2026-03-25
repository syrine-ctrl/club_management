-- Créer la table users
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role VARCHAR(50) NOT NULL
);

INSERT INTO users (username, email, password, role) VALUES
('isitcom', 'isitcom@club.com', '$2y$10$Kr0zX.4vSr7IA26QTNnYC.7WvQBoxM0ayTTy4Z/.i5lY2nTYJLQPC', 'admin');

CREATE TABLE IF NOT EXISTS clubs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT
);
INSERT INTO clubs (name, description) VALUES ('Club Football', 'Club de foot local');
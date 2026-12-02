DROP DATABASE IF EXISTS babysitter_db;
CREATE DATABASE babysitter_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE babysitter_db;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(150) NOT NULL,
    address VARCHAR(255) NOT NULL,
    phone VARCHAR(30) NOT NULL,
    role ENUM('parent', 'babysitter') NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(120) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE children (
    id INT AUTO_INCREMENT PRIMARY KEY,
    parent_id INT NOT NULL,
    full_name VARCHAR(150) NOT NULL,
    birth_date DATE NOT NULL,
    health_notes TEXT NULL,
    emergency_phone VARCHAR(30) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (parent_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE parent_babysitter (
    id INT AUTO_INCREMENT PRIMARY KEY,
    parent_id INT NOT NULL,
    babysitter_id INT NOT NULL,
    status ENUM('pending', 'accepted', 'revoked') NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_pair (parent_id, babysitter_id),
    FOREIGN KEY (parent_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (babysitter_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE activity_types (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    color_code VARCHAR(20) DEFAULT '#0f766e'
) ENGINE=InnoDB;

CREATE TABLE activities (
    id INT AUTO_INCREMENT PRIMARY KEY,
    child_id INT NOT NULL,
    babysitter_id INT NOT NULL,
    activity_type_id INT NOT NULL,
    activity_date DATE NOT NULL,
    time_slot TIME NOT NULL,
    description TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (child_id) REFERENCES children(id) ON DELETE CASCADE,
    FOREIGN KEY (babysitter_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (activity_type_id) REFERENCES activity_types(id)
) ENGINE=InnoDB;

CREATE TABLE comments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    activity_id INT NOT NULL,
    user_id INT NOT NULL,
    comment_text TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (activity_id) REFERENCES activities(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    message VARCHAR(255) NOT NULL,
    link VARCHAR(255) NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO activity_types (name, color_code) VALUES
('Хранене', '#15803d'),
('Смяна на пелени', '#d97706'),
('Сън', '#6d28d9'),
('Прием на лекарство', '#be123c'),
('Игра', '#0284c7'),
('Разходка', '#0f766e'),
('Четене на книги', '#4f46e5');

INSERT INTO users (full_name, address, phone, role, username, email, password_hash) VALUES
('Кристияна Шейтанова', 'гр. Благоевград, ул. Тодор Александров 12', '0887456123', 'parent', 'kristiyana_parent', 'k.sheytanova@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
('Симона Димитрова', 'гр. Благоевград, ж.к. Еленово 45', '0896321789', 'babysitter', 'simona_sitter', 's.dimitrova@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

INSERT INTO children (parent_id, full_name, birth_date, health_notes, emergency_phone) VALUES
(1, 'Даниел Шейтанов', '2023-03-20', 'Алергия към ядки. Задължителен следобеден сън от 13:30 ч.', '0887999888');

INSERT INTO parent_babysitter (parent_id, babysitter_id, status) VALUES
(1, 2, 'accepted');

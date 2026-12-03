CREATE DATABASE IF NOT EXISTS dictionnaire_citations
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE dictionnaire_citations;

CREATE TABLE IF NOT EXISTS users (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(80) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('visitor', 'admin') NOT NULL DEFAULT 'visitor',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS quotes (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    text TEXT NOT NULL,
    author VARCHAR(160) NULL,
    work VARCHAR(200) NULL,
    submitted_by BIGINT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_quotes_user
        FOREIGN KEY (submitted_by)
        REFERENCES users(id)
        ON DELETE SET NULL,
    INDEX idx_quotes_created (created_at)
) ENGINE=InnoDB;

-- Générer un hash de mot de passe avec :
-- php -r "echo password_hash('votre-mot-de-passe', PASSWORD_DEFAULT), PHP_EOL;"
-- Créer ensuite le compte administrateur avec ce hash :
-- INSERT INTO users (username, password_hash, role)
-- VALUES ('admin', 'COLLER_LE_HASH_ICI', 'admin');
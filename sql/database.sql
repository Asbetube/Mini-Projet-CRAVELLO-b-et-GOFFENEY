-- ============================================================================
-- 1. CRÉATION DES BASES DE DONNÉES (encodage utf8mb4)
-- ============================================================================
CREATE DATABASE IF NOT EXISTS `iyan_citations`
    DEFAULT CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

CREATE DATABASE IF NOT EXISTS `iyan_utilisateurs`
    DEFAULT CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

-- ============================================================================
-- 2. TABLE DES CITATIONS (Base iyan_citations)
-- ============================================================================
USE `iyan_citations`;

CREATE TABLE IF NOT EXISTS `citations` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `auteur` VARCHAR(100) NOT NULL,
    `texte` TEXT NOT NULL,
    `image` VARCHAR(255) NOT NULL,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `citations` (`auteur`, `texte`, `image`) VALUES
('Albert Einstein', 'L''imagination est plus importante que le savoir.', 'img/fond1.jpg'),
('Victor Hugo', 'La liberté commence où l''ignorance finit.', 'img/fond2.jpg'),
('Antoine de Saint-Exupéry', 'On ne voit bien qu''avec le cœur. L''essentiel est invisible pour les yeux.', 'img/fond3.jpg');

-- ============================================================================
-- 3. TABLE DES UTILISATEURS (Base iyan_utilisateurs)
-- ============================================================================
USE `iyan_utilisateurs`;

CREATE TABLE IF NOT EXISTS `utilisateurs` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `login` VARCHAR(50) NOT NULL,
    `mdp` VARCHAR(255) NOT NULL,
    `role` VARCHAR(20) NOT NULL DEFAULT 'visiteur',
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_utilisateurs_login` (`login`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `utilisateurs` (`login`, `mdp`, `role`) VALUES
('admin', 'admin123', 'admin'),
('visiteur', 'visiteur123', 'visiteur');

-- ============================================================================
-- 4. COMPTES MYSQL & MOINDRE PRIVILÈGE (Optionnel en local)
-- ============================================================================
/*
CREATE USER IF NOT EXISTS 'iyan_visiteur'@'localhost' IDENTIFIED BY 'MOT_DE_PASSE_FORT';
CREATE USER IF NOT EXISTS 'iyan_admin'@'localhost'    IDENTIFIED BY 'MOT_DE_PASSE_FORT';

GRANT SELECT, INSERT ON `iyan_citations`.`citations` TO 'iyan_visiteur'@'localhost';
GRANT SELECT ON `iyan_utilisateurs`.`utilisateurs`   TO 'iyan_visiteur'@'localhost';

GRANT SELECT, INSERT, UPDATE, DELETE ON `iyan_citations`.*    TO 'iyan_admin'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON `iyan_utilisateurs`.* TO 'iyan_admin'@'localhost';

FLUSH PRIVILEGES;
*/
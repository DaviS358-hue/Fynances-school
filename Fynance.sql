CREATE DATABASE IF NOT EXISTS `sistema_quests`
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `sistema_quests`;

-- 1. Tabela de Administradores
CREATE TABLE `adm` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `full_name` VARCHAR(150) NOT NULL,
    `email` VARCHAR(150) NOT NULL,
    `password` VARCHAR(255) NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_adm_email` (`email`)
) ENGINE=InnoDB;

-- 2. Tabela de Estudantes
CREATE TABLE `student` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `adm_id` INT UNSIGNED NOT NULL,
    `full_name` VARCHAR(150) NOT NULL,
    `email` VARCHAR(150) NOT NULL,
    `password` VARCHAR(255) NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_student_email` (`email`),
    KEY `idx_student_adm` (`adm_id`),
    CONSTRAINT `fk_student_adm`
        FOREIGN KEY (`adm_id`) REFERENCES `adm` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 3. Tabela de Quests (Missões / Cobranças)
CREATE TABLE `quest` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `adm_id` INT UNSIGNED NOT NULL,
    `student_id` INT UNSIGNED NOT NULL,
    `name` VARCHAR(150) NOT NULL,
    `description` TEXT NULL,
    `total_price` DECIMAL(10, 2) NOT NULL,
    `original_date` DATETIME NOT NULL,
    `limit_date` DATE NOT NULL,
    `status` VARCHAR(30) NOT NULL DEFAULT 'Pendente',
    PRIMARY KEY (`id`),
    KEY `idx_quest_adm` (`adm_id`),
    KEY `idx_quest_student` (`student_id`),
    CONSTRAINT `fk_quest_adm`
        FOREIGN KEY (`adm_id`) REFERENCES `adm` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_quest_student`
        FOREIGN KEY (`student_id`) REFERENCES `student` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 4. Tabela de Comprovantes Pix
CREATE TABLE `payment_proof` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `quest_id` INT UNSIGNED NOT NULL,
    `student_id` INT UNSIGNED NOT NULL,
    `code_pix` VARCHAR(100) NOT NULL,
    `email_sended` VARCHAR(150) NOT NULL,
    `value_paid` DECIMAL(10, 2) NOT NULL,
    `date_paid` DATETIME NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_payment_code_pix` (`code_pix`),
    KEY `idx_proof_quest` (`quest_id`),
    KEY `idx_proof_student` (`student_id`),
    CONSTRAINT `fk_proof_quest`
        FOREIGN KEY (`quest_id`) REFERENCES `quest` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_proof_student`
        FOREIGN KEY (`student_id`) REFERENCES `student` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;
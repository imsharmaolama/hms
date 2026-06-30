-- ============================================================================
--  Hospital Management System (HMS) - Database Schema
--  Engine : MySQL 8 / MariaDB 10.4+
--  Charset: utf8mb4
--
--  Apply with:
--    mysql -u hms_user -p hms_db < sql/schema.sql
-- ============================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ----------------------------------------------------------------------------
--  USERS  (authentication + role based access control)
--  roles: admin | doctor | receptionist | patient
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `full_name`     VARCHAR(120)  NOT NULL,
  `email`         VARCHAR(160)  NOT NULL,
  `phone`         VARCHAR(30)   DEFAULT NULL,
  `password_hash` VARCHAR(255)  NOT NULL,
  `role`          ENUM('admin','doctor','receptionist','patient') NOT NULL DEFAULT 'patient',
  `avatar`        VARCHAR(255)  DEFAULT NULL,
  `is_active`     TINYINT(1)    NOT NULL DEFAULT 1,
  `last_login_at` DATETIME      DEFAULT NULL,
  `created_at`    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_role` (`role`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
--  DEPARTMENTS
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `departments`;
CREATE TABLE `departments` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`        VARCHAR(120) NOT NULL,
  `description` TEXT         DEFAULT NULL,
  `icon`        VARCHAR(60)  DEFAULT 'stethoscope',
  `is_active`   TINYINT(1)   NOT NULL DEFAULT 1,
  `created_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_departments_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
--  DOCTORS  (1:1 with a user of role 'doctor')
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `doctors`;
CREATE TABLE `doctors` (
  `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`        INT UNSIGNED DEFAULT NULL,
  `department_id`  INT UNSIGNED DEFAULT NULL,
  `full_name`      VARCHAR(120) NOT NULL,
  `email`          VARCHAR(160) DEFAULT NULL,
  `phone`          VARCHAR(30)  DEFAULT NULL,
  `specialization` VARCHAR(120) DEFAULT NULL,
  `qualification`  VARCHAR(120) DEFAULT NULL,
  `experience_yrs` TINYINT UNSIGNED DEFAULT 0,
  `consultation_fee` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `gender`         ENUM('male','female','other') DEFAULT 'male',
  `bio`            TEXT DEFAULT NULL,
  `available_days` VARCHAR(60)  DEFAULT 'Mon,Tue,Wed,Thu,Fri',
  `is_active`      TINYINT(1)   NOT NULL DEFAULT 1,
  `created_at`     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_doctors_department` (`department_id`),
  KEY `idx_doctors_user` (`user_id`),
  CONSTRAINT `fk_doctors_department` FOREIGN KEY (`department_id`) REFERENCES `departments`(`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_doctors_user`       FOREIGN KEY (`user_id`)       REFERENCES `users`(`id`)       ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
--  PATIENTS
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `patients`;
CREATE TABLE `patients` (
  `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`        INT UNSIGNED DEFAULT NULL,
  `mrn`            VARCHAR(20)  NOT NULL,                   -- medical record number
  `full_name`      VARCHAR(120) NOT NULL,
  `email`          VARCHAR(160) DEFAULT NULL,
  `phone`          VARCHAR(30)  DEFAULT NULL,
  `gender`         ENUM('male','female','other') DEFAULT 'male',
  `date_of_birth`  DATE         DEFAULT NULL,
  `blood_group`    ENUM('A+','A-','B+','B-','AB+','AB-','O+','O-','unknown') DEFAULT 'unknown',
  `address`        VARCHAR(255) DEFAULT NULL,
  `emergency_contact` VARCHAR(60) DEFAULT NULL,
  `allergies`      VARCHAR(255) DEFAULT NULL,
  `created_at`     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_patients_mrn` (`mrn`),
  KEY `idx_patients_user` (`user_id`),
  CONSTRAINT `fk_patients_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
--  APPOINTMENTS
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `appointments`;
CREATE TABLE `appointments` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `patient_id`    INT UNSIGNED NOT NULL,
  `doctor_id`     INT UNSIGNED NOT NULL,
  `department_id` INT UNSIGNED DEFAULT NULL,
  `appointment_date` DATE NOT NULL,
  `appointment_time` TIME NOT NULL,
  `reason`        VARCHAR(255) DEFAULT NULL,
  `status`        ENUM('scheduled','confirmed','completed','cancelled','no_show') NOT NULL DEFAULT 'scheduled',
  `notes`         TEXT DEFAULT NULL,
  `created_by`    INT UNSIGNED DEFAULT NULL,
  `created_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_appt_patient` (`patient_id`),
  KEY `idx_appt_doctor` (`doctor_id`),
  KEY `idx_appt_date` (`appointment_date`),
  KEY `idx_appt_status` (`status`),
  CONSTRAINT `fk_appt_patient`    FOREIGN KEY (`patient_id`)    REFERENCES `patients`(`id`)    ON DELETE CASCADE,
  CONSTRAINT `fk_appt_doctor`     FOREIGN KEY (`doctor_id`)     REFERENCES `doctors`(`id`)     ON DELETE CASCADE,
  CONSTRAINT `fk_appt_department` FOREIGN KEY (`department_id`) REFERENCES `departments`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
--  MEDICINES  (pharmacy inventory)
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `medicines`;
CREATE TABLE `medicines` (
  `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`         VARCHAR(120) NOT NULL,
  `category`     VARCHAR(80)  DEFAULT NULL,
  `manufacturer` VARCHAR(120) DEFAULT NULL,
  `unit_price`   DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `stock_qty`    INT NOT NULL DEFAULT 0,
  `reorder_level` INT NOT NULL DEFAULT 10,
  `expiry_date`  DATE DEFAULT NULL,
  `created_at`   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_medicines_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
--  PRESCRIPTIONS  (+ items)
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `prescriptions`;
CREATE TABLE `prescriptions` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `patient_id`    INT UNSIGNED NOT NULL,
  `doctor_id`     INT UNSIGNED NOT NULL,
  `appointment_id` INT UNSIGNED DEFAULT NULL,
  `diagnosis`     VARCHAR(255) DEFAULT NULL,
  `notes`         TEXT DEFAULT NULL,
  `issued_at`     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_presc_patient` (`patient_id`),
  KEY `idx_presc_doctor` (`doctor_id`),
  CONSTRAINT `fk_presc_patient` FOREIGN KEY (`patient_id`) REFERENCES `patients`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_presc_doctor`  FOREIGN KEY (`doctor_id`)  REFERENCES `doctors`(`id`)  ON DELETE CASCADE,
  CONSTRAINT `fk_presc_appt`    FOREIGN KEY (`appointment_id`) REFERENCES `appointments`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `prescription_items`;
CREATE TABLE `prescription_items` (
  `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `prescription_id` INT UNSIGNED NOT NULL,
  `medicine_name`   VARCHAR(120) NOT NULL,
  `dosage`          VARCHAR(80)  DEFAULT NULL,
  `frequency`       VARCHAR(80)  DEFAULT NULL,
  `duration`        VARCHAR(80)  DEFAULT NULL,
  `instructions`    VARCHAR(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_presc_item_presc` (`prescription_id`),
  CONSTRAINT `fk_presc_item_presc` FOREIGN KEY (`prescription_id`) REFERENCES `prescriptions`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
--  INVOICES  (+ items)  - billing
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `invoices`;
CREATE TABLE `invoices` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `invoice_no`    VARCHAR(24)  NOT NULL,
  `patient_id`    INT UNSIGNED NOT NULL,
  `appointment_id` INT UNSIGNED DEFAULT NULL,
  `subtotal`      DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `tax`           DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `discount`      DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `total`         DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `status`        ENUM('unpaid','partial','paid','cancelled') NOT NULL DEFAULT 'unpaid',
  `issued_at`     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_invoice_no` (`invoice_no`),
  KEY `idx_invoice_patient` (`patient_id`),
  KEY `idx_invoice_status` (`status`),
  CONSTRAINT `fk_invoice_patient` FOREIGN KEY (`patient_id`) REFERENCES `patients`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_invoice_appt`    FOREIGN KEY (`appointment_id`) REFERENCES `appointments`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `invoice_items`;
CREATE TABLE `invoice_items` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `invoice_id`  INT UNSIGNED NOT NULL,
  `description` VARCHAR(160) NOT NULL,
  `quantity`    INT NOT NULL DEFAULT 1,
  `unit_price`  DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `amount`      DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`),
  KEY `idx_invoice_item_invoice` (`invoice_id`),
  CONSTRAINT `fk_invoice_item_invoice` FOREIGN KEY (`invoice_id`) REFERENCES `invoices`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
--  ACTIVITY LOG  (security / audit trail)
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `activity_log`;
CREATE TABLE `activity_log` (
  `id`         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`    INT UNSIGNED DEFAULT NULL,
  `action`     VARCHAR(120) NOT NULL,
  `meta`       VARCHAR(255) DEFAULT NULL,
  `ip_address` VARCHAR(45)  DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_log_user` (`user_id`),
  KEY `idx_log_action` (`action`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

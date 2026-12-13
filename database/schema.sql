CREATE DATABASE IF NOT EXISTS club_ensaj CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE club_ensaj;

CREATE TABLE users (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    role ENUM('admin','club','student') NOT NULL,
    full_name VARCHAR(160) NOT NULL,
    email VARCHAR(190) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    student_code VARCHAR(50) NULL,
    faculty VARCHAR(120) NULL,
    study_year VARCHAR(80) NULL,
    phone VARCHAR(40) NULL,
    account_status ENUM('pending','active','refused','rejected','suspended') NOT NULL DEFAULT 'pending',
    email_verified_at DATETIME NULL,
    otp_hash VARCHAR(255) NULL,
    otp_expires_at DATETIME NULL,
    otp_sent_at DATETIME NULL,
    otp_attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
    avatar_path VARCHAR(255) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    admin_guard TINYINT GENERATED ALWAYS AS (CASE WHEN role = 'admin' THEN 1 ELSE NULL END) STORED,
    UNIQUE KEY uq_users_email (email),
    UNIQUE KEY uq_users_student_code (student_code),
    UNIQUE KEY uq_single_admin (admin_guard),
    KEY idx_users_role_status (role, account_status),
    CONSTRAINT chk_student_email CHECK (role <> 'student' OR email LIKE '%@ucd.ac.ma')
) ENGINE=InnoDB;

DELIMITER $$
CREATE TRIGGER protect_admin_delete BEFORE DELETE ON users FOR EACH ROW
BEGIN
    IF OLD.role = 'admin' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Le compte administrateur AEI ne peut pas être supprimé.';
    END IF;
END$$
CREATE TRIGGER protect_admin_role BEFORE UPDATE ON users FOR EACH ROW
BEGIN
    IF OLD.role = 'admin' AND NEW.role <> 'admin' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Le rôle du compte administrateur AEI est protégé.';
    END IF;
END$$
DELIMITER ;

CREATE TABLE clubs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    account_user_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(160) NOT NULL,
    slug VARCHAR(190) NOT NULL,
    category ENUM('Technologie & IA','Entrepreneuriat','Solidaire & Social','Culture & Arts','Sport','Autre') NOT NULL DEFAULT 'Autre',
    faculty VARCHAR(120) NULL,
    founding_year SMALLINT UNSIGNED NULL,
    description TEXT NULL,
    objectives TEXT NULL,
    awards TEXT NULL,
    logo_path VARCHAR(255) NULL,
    cover_path VARCHAR(255) NULL,
    contact_email VARCHAR(190) NULL,
    contact_phone VARCHAR(40) NULL,
    status ENUM('active','suspended','archived') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_club_account (account_user_id),
    UNIQUE KEY uq_club_slug (slug),
    KEY idx_club_category_status (category, status),
    CONSTRAINT fk_club_user FOREIGN KEY (account_user_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE club_board_members (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    club_id BIGINT UNSIGNED NOT NULL,
    full_name VARCHAR(160) NOT NULL,
    title VARCHAR(100) NOT NULL,
    email VARCHAR(190) NULL,
    display_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_board_club FOREIGN KEY (club_id) REFERENCES clubs(id) ON DELETE CASCADE,
    KEY idx_board_club (club_id, display_order)
) ENGINE=InnoDB;

CREATE TABLE club_poles (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    club_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(120) NOT NULL,
    description VARCHAR(500) NULL,
    display_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    CONSTRAINT fk_pole_club FOREIGN KEY (club_id) REFERENCES clubs(id) ON DELETE CASCADE,
    KEY idx_pole_order (club_id, display_order)
) ENGINE=InnoDB;

CREATE TABLE memberships (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_id BIGINT UNSIGNED NOT NULL,
    club_id BIGINT UNSIGNED NOT NULL,
    desired_pole VARCHAR(120) NULL,
    motivation TEXT NULL,
    status ENUM('pending','accepted','refused','rejected','cancelled') NOT NULL DEFAULT 'pending',
    reviewed_by BIGINT UNSIGNED NULL,
    reviewed_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_student_club (student_id, club_id),
    KEY idx_membership_club_status (club_id, status),
    KEY idx_membership_student_status (student_id, status),
    CONSTRAINT fk_membership_student FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_membership_club FOREIGN KEY (club_id) REFERENCES clubs(id) ON DELETE CASCADE,
    CONSTRAINT fk_membership_reviewer FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE events (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    club_id BIGINT UNSIGNED NOT NULL,
    created_by BIGINT UNSIGNED NOT NULL,
    title VARCHAR(180) NOT NULL,
    category ENUM('Atelier technique','Conférence','Compétition / Hackathon','Action solidaire','Autre') NOT NULL DEFAULT 'Autre',
    description TEXT NOT NULL,
    prerequisites TEXT NULL,
    event_date DATE NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    location VARCHAR(180) NOT NULL,
    capacity SMALLINT UNSIGNED NOT NULL DEFAULT 30,
    audience ENUM('all_students','club_members') NOT NULL DEFAULT 'all_students',
    certificate_enabled TINYINT(1) NOT NULL DEFAULT 0,
    poster_path VARCHAR(255) NULL,
    status ENUM('draft','pending','accepted','refused','rejected','cancelled') NOT NULL DEFAULT 'draft',
    review_note TEXT NULL,
    reviewed_by BIGINT UNSIGNED NULL,
    reviewed_at DATETIME NULL,
    submitted_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_event_status_date (status, event_date),
    KEY idx_event_club (club_id, event_date),
    CONSTRAINT fk_event_club FOREIGN KEY (club_id) REFERENCES clubs(id) ON DELETE CASCADE,
    CONSTRAINT fk_event_creator FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT,
    CONSTRAINT fk_event_reviewer FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE event_program (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    event_id BIGINT UNSIGNED NOT NULL,
    title VARCHAR(180) NOT NULL,
    start_time TIME NULL,
    display_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    CONSTRAINT fk_program_event FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE,
    KEY idx_program_order (event_id, display_order)
) ENGINE=InnoDB;

CREATE TABLE event_registrations (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    event_id BIGINT UNSIGNED NOT NULL,
    student_id BIGINT UNSIGNED NOT NULL,
    status ENUM('registered','waitlisted','cancelled','attended','absent') NOT NULL DEFAULT 'registered',
    ticket_code VARCHAR(40) NOT NULL,
    registered_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    attended_at DATETIME NULL,
    UNIQUE KEY uq_event_student (event_id, student_id),
    UNIQUE KEY uq_ticket_code (ticket_code),
    KEY idx_event_reg_status (event_id, status),
    CONSTRAINT fk_registration_event FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE,
    CONSTRAINT fk_registration_student FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE notifications (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    title VARCHAR(180) NOT NULL,
    message TEXT NOT NULL,
    type ENUM('info','success','warning','danger') NOT NULL DEFAULT 'info',
    target_url VARCHAR(255) NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_notification_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    KEY idx_notification_user_read (user_id, is_read, created_at)
) ENGINE=InnoDB;

CREATE TABLE audit_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    actor_user_id BIGINT UNSIGNED NULL,
    action_key VARCHAR(100) NOT NULL,
    entity_type VARCHAR(80) NOT NULL,
    entity_id BIGINT UNSIGNED NULL,
    details_json JSON NULL,
    ip_address VARCHAR(45) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_audit_actor FOREIGN KEY (actor_user_id) REFERENCES users(id) ON DELETE SET NULL,
    KEY idx_audit_entity (entity_type, entity_id),
    KEY idx_audit_created (created_at)
) ENGINE=InnoDB;

-- The AEI administrator is created by seed.sql; the schema enforces a single admin account.

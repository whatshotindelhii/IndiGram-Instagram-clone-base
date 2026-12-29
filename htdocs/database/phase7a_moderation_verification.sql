CREATE TABLE IF NOT EXISTS content_reports (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 reporter_id BIGINT UNSIGNED NOT NULL,
 target_type ENUM('post','comment','user') NOT NULL,
 target_id BIGINT UNSIGNED NOT NULL,
 reason ENUM('spam','harassment','hate','nudity','violence','scam','impersonation','other') NOT NULL,
 details VARCHAR(1000) NULL,
 status ENUM('open','reviewing','resolved','dismissed') NOT NULL DEFAULT 'open',
 reviewed_by BIGINT UNSIGNED NULL,
 reviewed_at DATETIME NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_reports_status(status,created_at),
 INDEX idx_reports_target(target_type,target_id),
 CONSTRAINT fk_reports_reporter FOREIGN KEY(reporter_id) REFERENCES users(id) ON DELETE CASCADE,
 CONSTRAINT fk_reports_reviewer FOREIGN KEY(reviewed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS verification_applications (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id BIGINT UNSIGNED NOT NULL,
 badge_type ENUM('individual','creator','professional') NOT NULL,
 display_name VARCHAR(150) NOT NULL,
 profile_url VARCHAR(255) NULL,
 explanation TEXT NOT NULL,
 evidence_url VARCHAR(500) NULL,
 status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
 admin_note VARCHAR(1000) NULL,
 reviewed_by BIGINT UNSIGNED NULL,
 reviewed_at DATETIME NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_verification_pending_user (user_id,status),
 INDEX idx_verification_queue(status,created_at),
 CONSTRAINT fk_verification_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
 CONSTRAINT fk_verification_reviewer FOREIGN KEY(reviewed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS user_verification_badges (
 user_id BIGINT UNSIGNED PRIMARY KEY,
 badge_type ENUM('individual','creator','professional') NOT NULL,
 approved_by BIGINT UNSIGNED NULL,
 approved_at DATETIME NOT NULL,
 INDEX idx_badge_type(badge_type),
 CONSTRAINT fk_badge_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
 CONSTRAINT fk_badge_admin FOREIGN KEY(approved_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

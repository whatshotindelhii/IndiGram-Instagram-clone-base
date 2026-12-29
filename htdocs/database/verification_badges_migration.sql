-- IndiGram verification badge support (safe to run more than once)
CREATE TABLE IF NOT EXISTS user_verification_badges (
 user_id BIGINT UNSIGNED PRIMARY KEY,
 badge_type ENUM('individual','creator','professional') NOT NULL,
 approved_by BIGINT UNSIGNED NULL,
 approved_at DATETIME NOT NULL,
 INDEX idx_badge_type(badge_type),
 CONSTRAINT fk_badge_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
 CONSTRAINT fk_badge_admin FOREIGN KEY(approved_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

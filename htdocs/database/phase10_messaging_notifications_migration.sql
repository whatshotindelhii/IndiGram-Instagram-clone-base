-- IndiGram Phase 10: Direct messages and activity notifications
CREATE TABLE IF NOT EXISTS dm_conversations (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_one_id BIGINT UNSIGNED NOT NULL,
 user_two_id BIGINT UNSIGNED NOT NULL,
 requested_by BIGINT UNSIGNED NOT NULL,
 status ENUM('pending','accepted','rejected') NOT NULL DEFAULT 'pending',
 last_message_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_dm_pair(user_one_id,user_two_id),
 INDEX idx_dm_one(user_one_id,status,last_message_at),
 INDEX idx_dm_two(user_two_id,status,last_message_at),
 FOREIGN KEY(user_one_id) REFERENCES users(id) ON DELETE CASCADE,
 FOREIGN KEY(user_two_id) REFERENCES users(id) ON DELETE CASCADE,
 FOREIGN KEY(requested_by) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS dm_messages (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 conversation_id BIGINT UNSIGNED NOT NULL,
 sender_id BIGINT UNSIGNED NOT NULL,
 body VARCHAR(4000) NOT NULL,
 read_at DATETIME NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_dm_messages(conversation_id,id),
 INDEX idx_dm_unread(sender_id,read_at),
 FOREIGN KEY(conversation_id) REFERENCES dm_conversations(id) ON DELETE CASCADE,
 FOREIGN KEY(sender_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS notifications (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id BIGINT UNSIGNED NOT NULL,
 actor_id BIGINT UNSIGNED NULL,
 type VARCHAR(32) NOT NULL,
 entity_id BIGINT UNSIGNED NULL,
 body VARCHAR(255) NOT NULL,
 read_at DATETIME NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_notifications_user(user_id,read_at,created_at),
 FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
 FOREIGN KEY(actor_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

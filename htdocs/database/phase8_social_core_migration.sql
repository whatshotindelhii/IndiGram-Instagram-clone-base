CREATE TABLE IF NOT EXISTS follow_requests (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 requester_id BIGINT UNSIGNED NOT NULL,
 target_id BIGINT UNSIGNED NOT NULL,
 status ENUM('pending','accepted','rejected') NOT NULL DEFAULT 'pending',
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY uq_follow_request(requester_id,target_id),
 INDEX idx_follow_request_target(target_id,status,created_at),
 CONSTRAINT fk_fr_requester FOREIGN KEY(requester_id) REFERENCES users(id) ON DELETE CASCADE,
 CONSTRAINT fk_fr_target FOREIGN KEY(target_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

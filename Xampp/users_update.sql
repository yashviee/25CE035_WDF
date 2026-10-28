-- Run this SQL while the studenthub database is selected.
-- Run the ALTER TABLE statement only once.
ALTER TABLE users ADD COLUMN role VARCHAR(20) NOT NULL DEFAULT 'student';

CREATE TABLE IF NOT EXISTS remember_tokens (
    token_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    token_hash CHAR(64) NOT NULL UNIQUE,
    expires_at DATETIME NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
);

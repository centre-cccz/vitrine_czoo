-- CCCZ newsletter subscribers
-- Apply manually only after a verified production database backup.
CREATE TABLE IF NOT EXISTS newsletter_subscribers (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(120) NOT NULL DEFAULT '',
 email VARCHAR(254) NOT NULL,
 status ENUM('pending','active','unsubscribed') NOT NULL DEFAULT 'pending',
 confirmation_token_hash CHAR(64) DEFAULT NULL,
 unsubscribe_token_hash CHAR(64) DEFAULT NULL,
 consent_at TIMESTAMP NULL DEFAULT NULL,
 confirmed_at TIMESTAMP NULL DEFAULT NULL,
 unsubscribed_at TIMESTAMP NULL DEFAULT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY uq_newsletter_email(email),
 UNIQUE KEY uq_newsletter_confirmation_token(confirmation_token_hash),
 UNIQUE KEY uq_newsletter_unsubscribe_token(unsubscribe_token_hash),
 KEY idx_newsletter_status_created(status,created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- PRACTICAL 12 MIGRATION
-- Select the existing studenthub database in phpMyAdmin before running this file.
-- Run this migration ONCE. Do not import studenthub.sql again, because that is the original project schema.
USE studenthub;

ALTER TABLE events
    ADD COLUMN category VARCHAR(80) NOT NULL DEFAULT 'General',
    ADD COLUMN status ENUM('open','closed') NOT NULL DEFAULT 'open',
    ADD COLUMN poster_path VARCHAR(255) NULL;

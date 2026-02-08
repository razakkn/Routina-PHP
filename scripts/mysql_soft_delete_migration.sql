-- Migration: Add soft-delete columns for 30-day grace period feature
-- Database: ezyro_40939469_routina (MariaDB/MySQL)
-- 
-- Run in phpMyAdmin or MySQL CLI:
--   mysql -u ezyro_40939469 -p ezyro_40939469_routina < scripts/mysql_soft_delete_migration.sql

-- Add is_active column if not exists
ALTER TABLE users ADD COLUMN IF NOT EXISTS is_active TINYINT(1) DEFAULT 1;

-- Add deletion_scheduled_at column if not exists  
ALTER TABLE users ADD COLUMN IF NOT EXISTS deletion_scheduled_at DATETIME DEFAULT NULL;

-- Add deletion_token column if not exists
ALTER TABLE users ADD COLUMN IF NOT EXISTS deletion_token VARCHAR(64) DEFAULT NULL;

-- Set is_active = 1 for all existing users (they're all active)
UPDATE users SET is_active = 1 WHERE is_active IS NULL;

-- Verify columns were added
DESCRIBE users;

-- Show first few rows to verify data
SELECT id, email, is_active, deletion_scheduled_at, deletion_token FROM users LIMIT 5;

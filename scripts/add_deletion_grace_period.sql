-- Migration: Add soft-delete columns for account deletion grace period
-- Run this script to enable 30-day grace period for account deletions

-- For PostgreSQL:
ALTER TABLE users ADD COLUMN IF NOT EXISTS deletion_scheduled_at TIMESTAMP NULL;
ALTER TABLE users ADD COLUMN IF NOT EXISTS deletion_token VARCHAR(64) NULL;
ALTER TABLE users ADD COLUMN IF NOT EXISTS is_active BOOLEAN DEFAULT TRUE;

-- Create index for cleanup job
CREATE INDEX IF NOT EXISTS idx_users_deletion_scheduled ON users(deletion_scheduled_at) WHERE deletion_scheduled_at IS NOT NULL;
CREATE INDEX IF NOT EXISTS idx_users_deletion_token ON users(deletion_token) WHERE deletion_token IS NOT NULL;

-- For MySQL (run these instead if using MySQL):
-- ALTER TABLE users ADD COLUMN deletion_scheduled_at DATETIME NULL;
-- ALTER TABLE users ADD COLUMN deletion_token VARCHAR(64) NULL;
-- ALTER TABLE users ADD COLUMN is_active TINYINT(1) DEFAULT 1;
-- CREATE INDEX idx_users_deletion_scheduled ON users(deletion_scheduled_at);
-- CREATE INDEX idx_users_deletion_token ON users(deletion_token);

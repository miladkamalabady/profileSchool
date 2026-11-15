-- users.org_position_code already exists in the production schema.
-- Run only if users.is_school_staff does not already exist.
-- Check first: SHOW COLUMNS FROM users LIKE 'is_school_staff';
ALTER TABLE users
  ADD COLUMN is_school_staff TINYINT(1) NOT NULL DEFAULT 0 AFTER org_position_code;

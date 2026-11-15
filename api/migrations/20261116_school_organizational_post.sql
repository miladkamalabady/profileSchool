-- Required before deploying the school post restriction.
-- Capture school affiliation and organizational post from the trusted SSO response.
-- Existing rows are not marked as school staff until the user logs in via SSO again.
ALTER TABLE users
  ADD COLUMN org_position_code VARCHAR(32) NOT NULL DEFAULT '' AFTER position,
  ADD COLUMN is_school_staff TINYINT(1) NOT NULL DEFAULT 0 AFTER org_position_code;

-- PlatformAdmin (nataphp/admin): the tables the package reads and writes.
--
-- There is no migrations framework: copy these into the app's schema file
-- (and its updates/), renaming `organizations` / `organization_id` to the
-- app's tenant table and key (SupportAccess::TENANTS and TENANT_KEY).

-- The owner's authorization of the support access (SupportAccess).
ALTER TABLE `organizations`
  ADD COLUMN `support_access_until` datetime DEFAULT NULL COMMENT 'UTC: an owner lets the platform team in until then (PlatformAdmin SupportAccess); always allowed while being set up';

-- When each user was last seen (Presence).
ALTER TABLE `users`
  ADD COLUMN `last_seen_at` datetime DEFAULT NULL COMMENT 'UTC, the last request of the person (PlatformAdmin Presence, written at most every few minutes, outside the history)';

-- Each time a platform operator entered a tenant's area to help
-- (SupportAccess): only while it is being set up or with an owner's
-- authorization.
CREATE TABLE IF NOT EXISTS `support_sessions` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `organization_id` int unsigned NOT NULL,
  `user_id` int unsigned DEFAULT NULL COMMENT 'The platform operator',
  `operator_name` varchar(190) NOT NULL COMMENT 'Copied: still shown after the operator is gone',
  `started_at` datetime NOT NULL COMMENT 'UTC',
  `expires_at` datetime NOT NULL COMMENT 'UTC: an hour at most, never past the authorization',
  `ended_at` datetime DEFAULT NULL COMMENT 'UTC: the operator left, or the owner withdrew the authorization',
  `kind` varchar(10) CHARACTER SET ascii DEFAULT NULL COMMENT 'setup (no authorization needed) or consented; NULL before v1.1',
  `ended_reason` varchar(12) CHARACTER SET ascii DEFAULT NULL COMMENT 'left|withdrawn; NULL while running or when it expired',
  `ip_address` varchar(45) CHARACTER SET ascii DEFAULT NULL COMMENT 'The operator''s IP at the start',
  `created` datetime NOT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_support_sessions_org_started` (`organization_id`, `started_at`),
  KEY `idx_support_sessions_user` (`user_id`),
  CONSTRAINT `fk_support_sessions_organization_id` FOREIGN KEY (`organization_id`) REFERENCES `organizations` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_support_sessions_user_id` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- From v1.0 to v1.1, for an existing support_sessions:
-- ALTER TABLE `support_sessions`
--   ADD COLUMN `kind` varchar(10) CHARACTER SET ascii DEFAULT NULL AFTER `ended_at`,
--   ADD COLUMN `ended_reason` varchar(12) CHARACTER SET ascii DEFAULT NULL AFTER `kind`,
--   ADD COLUMN `ip_address` varchar(45) CHARACTER SET ascii DEFAULT NULL AFTER `ended_reason`;

-- The platform's record (PlatformEvents): what the platform did to a tenant,
-- the support access, and each request that changes something during a
-- support session (method and path, never the data). The tenant and the
-- actor have no foreign key and their names are copied: a line outlives a
-- deleted tenant or user.
CREATE TABLE IF NOT EXISTS `platform_events` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `event` varchar(40) CHARACTER SET ascii NOT NULL,
  `tenant_id` int unsigned DEFAULT NULL,
  `tenant_name` varchar(190) DEFAULT NULL,
  `actor_id` int unsigned DEFAULT NULL COMMENT 'The operator or the owner; NULL: the system',
  `actor_name` varchar(190) DEFAULT NULL,
  `support_session_id` int unsigned DEFAULT NULL,
  `subject_model` varchar(60) CHARACTER SET ascii DEFAULT NULL,
  `subject_id` int unsigned DEFAULT NULL,
  `detail` varchar(255) DEFAULT NULL COMMENT 'Short, never personal data',
  `method` varchar(10) CHARACTER SET ascii DEFAULT NULL,
  `path` varchar(255) DEFAULT NULL COMMENT 'Without the query string',
  `ip_address` varchar(45) CHARACTER SET ascii DEFAULT NULL,
  `created` datetime NOT NULL COMMENT 'UTC',
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_platform_events_created` (`created`),
  KEY `idx_platform_events_tenant` (`tenant_id`, `created`),
  KEY `idx_platform_events_session` (`support_session_id`, `created`),
  KEY `idx_platform_events_event` (`event`, `created`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Scheduled commands: the last run of each (Heartbeats), so the platform
-- and a health URL see a cron that stopped. One row per command.
CREATE TABLE IF NOT EXISTS `command_runs` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(60) CHARACTER SET ascii NOT NULL,
  `status` varchar(10) NOT NULL COMMENT 'running|ok|error',
  `message` varchar(1000) DEFAULT NULL COMMENT 'Summary of the last run, or the error',
  `started_at` datetime NOT NULL COMMENT 'UTC',
  `finished_at` datetime DEFAULT NULL COMMENT 'UTC',
  `last_success_at` datetime DEFAULT NULL COMMENT 'UTC',
  `created` datetime NOT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_command_runs_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

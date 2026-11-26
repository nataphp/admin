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
  `created` datetime NOT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_support_sessions_org_started` (`organization_id`, `started_at`),
  KEY `idx_support_sessions_user` (`user_id`),
  CONSTRAINT `fk_support_sessions_organization_id` FOREIGN KEY (`organization_id`) REFERENCES `organizations` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_support_sessions_user_id` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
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

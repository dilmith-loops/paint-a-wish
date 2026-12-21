-- Paint a Wish: upgrade an EXISTING database (one already set up from an earlier schema.sql).
-- Do NOT run this on a fresh install: schema.sql already includes these changes.
-- Adds admin Settings (wish counter) and switches wishes to store the shade code.

CREATE TABLE IF NOT EXISTS `settings` (`key` varchar(64) not null, `value` text null, `created_at` timestamp null, `updated_at` timestamp null, primary key (`key`)) default character set utf8mb4 collate 'utf8mb4_unicode_ci';

ALTER TABLE `wishes` MODIFY `shade` varchar(16) NOT NULL;
UPDATE `wishes` SET `shade` = CASE `shade`
  WHEN '0' THEN 'X122' WHEN '1' THEN '7653' WHEN '2' THEN 'X103' WHEN '3' THEN '8100'
  WHEN '4' THEN '8063' WHEN '5' THEN '8254' WHEN '6' THEN '8599' WHEN '7' THEN '7361'
  WHEN '8' THEN '8701' WHEN '9' THEN '7774' WHEN '10' THEN '8295' WHEN '11' THEN '7549' ELSE `shade` END;

INSERT INTO `migrations` (`migration`, `batch`) SELECT '2026_12_21_000004_create_settings_table', 2 FROM DUAL
  WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_12_21_000004_create_settings_table');
INSERT INTO `migrations` (`migration`, `batch`) SELECT '2026_12_21_000005_store_shade_code_on_wishes', 2 FROM DUAL
  WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_12_21_000005_store_shade_code_on_wishes');

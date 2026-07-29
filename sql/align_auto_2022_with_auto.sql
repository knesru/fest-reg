-- Приведение auto_2022 к структуре auto (host2325_reg2026)
-- Безопасно: добавляет только отсутствующие колонки

SET @db := DATABASE();

-- opyt_rally: как в auto — enum('MASTER','AMATEUR','LADA','')
ALTER TABLE `auto_2022`
  MODIFY `opyt_rally` enum('MASTER','AMATEUR','LADA','')
  COLLATE utf8_unicode_ci NOT NULL DEFAULT '';

-- pilot_has_sport_license
SET @exists := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'auto_2022' AND COLUMN_NAME = 'pilot_has_sport_license'
);
SET @sql := IF(@exists = 0,
  'ALTER TABLE `auto_2022` ADD `pilot_has_sport_license` tinyint(1) NOT NULL DEFAULT 0 AFTER `birthdate_shturman`',
  'SELECT "pilot_has_sport_license already exists"'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- pilot_sport_license_number
SET @exists := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'auto_2022' AND COLUMN_NAME = 'pilot_sport_license_number'
);
SET @sql := IF(@exists = 0,
  'ALTER TABLE `auto_2022` ADD `pilot_sport_license_number` varchar(100) COLLATE utf8_unicode_ci DEFAULT NULL AFTER `pilot_has_sport_license`',
  'SELECT "pilot_sport_license_number already exists"'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- pilot_sport_license_birthdate
SET @exists := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'auto_2022' AND COLUMN_NAME = 'pilot_sport_license_birthdate'
);
SET @sql := IF(@exists = 0,
  'ALTER TABLE `auto_2022` ADD `pilot_sport_license_birthdate` date DEFAULT NULL AFTER `pilot_sport_license_number`',
  'SELECT "pilot_sport_license_birthdate already exists"'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- pilot_sport_license_region
SET @exists := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'auto_2022' AND COLUMN_NAME = 'pilot_sport_license_region'
);
SET @sql := IF(@exists = 0,
  'ALTER TABLE `auto_2022` ADD `pilot_sport_license_region` varchar(255) COLLATE utf8_unicode_ci DEFAULT NULL AFTER `pilot_sport_license_birthdate`',
  'SELECT "pilot_sport_license_region already exists"'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- shturman_has_sport_license
SET @exists := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'auto_2022' AND COLUMN_NAME = 'shturman_has_sport_license'
);
SET @sql := IF(@exists = 0,
  'ALTER TABLE `auto_2022` ADD `shturman_has_sport_license` tinyint(1) NOT NULL DEFAULT 0 AFTER `pilot_sport_license_region`',
  'SELECT "shturman_has_sport_license already exists"'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- shturman_sport_license_number
SET @exists := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'auto_2022' AND COLUMN_NAME = 'shturman_sport_license_number'
);
SET @sql := IF(@exists = 0,
  'ALTER TABLE `auto_2022` ADD `shturman_sport_license_number` varchar(100) COLLATE utf8_unicode_ci DEFAULT NULL AFTER `shturman_has_sport_license`',
  'SELECT "shturman_sport_license_number already exists"'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- shturman_sport_license_region
SET @exists := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'auto_2022' AND COLUMN_NAME = 'shturman_sport_license_region'
);
SET @sql := IF(@exists = 0,
  'ALTER TABLE `auto_2022` ADD `shturman_sport_license_region` varchar(255) COLLATE utf8_unicode_ci DEFAULT NULL AFTER `shturman_sport_license_number`',
  'SELECT "shturman_sport_license_region already exists"'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- phone_shturman
SET @exists := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'auto_2022' AND COLUMN_NAME = 'phone_shturman'
);
SET @sql := IF(@exists = 0,
  'ALTER TABLE `auto_2022` ADD `phone_shturman` varchar(20) COLLATE utf8_unicode_ci NOT NULL DEFAULT \'\' AFTER `town_shturman`',
  'SELECT "phone_shturman already exists"'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- about
SET @exists := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'auto_2022' AND COLUMN_NAME = 'about'
);
SET @sql := IF(@exists = 0,
  'ALTER TABLE `auto_2022` ADD `about` text COLLATE utf8_unicode_ci DEFAULT NULL AFTER `color_auto`',
  'SELECT "about already exists"'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ban
SET @exists := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'auto_2022' AND COLUMN_NAME = 'ban'
);
SET @sql := IF(@exists = 0,
  'ALTER TABLE `auto_2022` ADD `ban` tinyint(1) NOT NULL DEFAULT 0 AFTER `updated_at`',
  'SELECT "ban already exists"'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ban_reason
SET @exists := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'auto_2022' AND COLUMN_NAME = 'ban_reason'
);
SET @sql := IF(@exists = 0,
  'ALTER TABLE `auto_2022` ADD `ban_reason` text COLLATE utf8_unicode_ci DEFAULT NULL AFTER `ban`',
  'SELECT "ban_reason already exists"'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

CREATE DATABASE IF NOT EXISTS portfolio_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE portfolio_db;

CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  username VARCHAR(50) NOT NULL,
  password VARCHAR(255) NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_username (username)
) ENGINE=InnoDB
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS settings (
  name VARCHAR(40) NOT NULL,
  value TEXT NULL,
  PRIMARY KEY (name)
) ENGINE=InnoDB
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS items (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  section VARCHAR(20) NOT NULL,
  title VARCHAR(150) NOT NULL,
  subtitle VARCHAR(150) NULL,
  period VARCHAR(60) NULL,
  description TEXT NULL,
  tools VARCHAR(255) NULL,
  link VARCHAR(255) NULL,
  file VARCHAR(120) NULL,
  sort INT NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  KEY idx_items_section_sort (section, sort)
) ENGINE=InnoDB
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS tools (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(100) NOT NULL,
  short_label VARCHAR(20) NOT NULL,
  description VARCHAR(255) NOT NULL DEFAULT '',
  sort_order INT NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  KEY idx_tools_sort_order (sort_order, id)
) ENGINE=InnoDB
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS skills (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  category VARCHAR(30) NOT NULL,
  name VARCHAR(150) NOT NULL,
  percentage TINYINT UNSIGNED NOT NULL,
  sort_order INT NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  KEY idx_skills_category_sort (category, sort_order, id),
  CONSTRAINT chk_skills_percentage CHECK (percentage BETWEEN 0 AND 100)
) ENGINE=InnoDB
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

ALTER TABLE skills
  ADD COLUMN IF NOT EXISTS category VARCHAR(30) NOT NULL DEFAULT 'Technology' AFTER id,
  ADD COLUMN IF NOT EXISTS percentage TINYINT UNSIGNED NOT NULL DEFAULT 0 AFTER name,
  ADD COLUMN IF NOT EXISTS sort_order INT NOT NULL DEFAULT 0 AFTER percentage;

SET @has_legacy_skill_level = (
  SELECT COUNT(*) FROM information_schema.columns
  WHERE table_schema = DATABASE() AND table_name = 'skills' AND column_name = 'level'
);
SET @migrate_legacy_skill_level = IF(
  @has_legacy_skill_level > 0,
  'UPDATE skills SET percentage = LEAST(level, 100)',
  'SELECT 1'
);
PREPARE migrate_skill_level_statement FROM @migrate_legacy_skill_level;
EXECUTE migrate_skill_level_statement;
DEALLOCATE PREPARE migrate_skill_level_statement;
SET @drop_legacy_skill_level = IF(
  @has_legacy_skill_level > 0,
  'ALTER TABLE skills DROP COLUMN level',
  'SELECT 1'
);
PREPARE drop_skill_level_statement FROM @drop_legacy_skill_level;
EXECUTE drop_skill_level_statement;
DEALLOCATE PREPARE drop_skill_level_statement;

INSERT INTO tools (name, short_label, description, sort_order)
SELECT seed.name, seed.short_label, seed.description, seed.sort_order
FROM (
  SELECT 'Blender' AS name, 'B' AS short_label, '3D design & animation' AS description, 1 AS sort_order
  UNION ALL SELECT 'Photoshop', 'Ps', 'Image editing', 2
  UNION ALL SELECT 'Canva', 'C', 'Graphic design', 3
  UNION ALL SELECT 'Lightroom', 'Lr', 'Photo editing', 4
) AS seed
WHERE NOT EXISTS (SELECT 1 FROM tools);

INSERT INTO skills (category, name, percentage, sort_order)
SELECT seed.category, seed.name, seed.percentage, seed.sort_order
FROM (
  SELECT 'Technology' AS category, 'Microsoft Office' AS name, 90 AS percentage, 1 AS sort_order
  UNION ALL SELECT 'Creativity', 'Graphic Design', 80, 1
  UNION ALL SELECT 'Creativity', 'Video Editing', 40, 2
  UNION ALL SELECT 'Creativity', '2D/3D Animation', 65, 3
  UNION ALL SELECT 'Communication', 'Public Speaking', 70, 1
  UNION ALL SELECT 'Communication', 'Teamwork & Collaboration', 90, 2
  UNION ALL SELECT 'Personal', 'Time Management', 80, 1
  UNION ALL SELECT 'Personal', 'Problem Solving', 85, 2
) AS seed
WHERE NOT EXISTS (SELECT 1 FROM skills);

CREATE TABLE IF NOT EXISTS messages (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(100) NULL,
  email VARCHAR(150) NULL,
  message TEXT NULL,
  created TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id)
) ENGINE=InnoDB
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

INSERT IGNORE INTO settings (name, value) VALUES
  ('name', 'Your Full Name'),
  ('headline', 'Your course and target job'),
  ('about', 'Write a short introduction about yourself in the admin panel.'),
  ('email', 'you@example.com'),
  ('phone', ''),
  ('location', ''),
  ('photo', ''),
  ('resume', '');

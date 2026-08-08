-- ─────────────────────────────────────────────────────────
-- AQZTools — full database schema
--
-- This is the canonical schema. db.php auto-creates these tables on first
-- connect, so you don't need to run this manually unless you want to inspect
-- it or rebuild from scratch:
--
--     mysql -u root aqztools < database/aqztools.sql
--
-- Migration from the old JSON files happens automatically on first request:
-- if a table is empty AND the matching JSON file exists, db_seed_from_json()
-- imports it once.
-- ─────────────────────────────────────────────────────────

CREATE DATABASE IF NOT EXISTS `aqztools`
    DEFAULT CHARACTER SET utf8mb4
    DEFAULT COLLATE utf8mb4_unicode_ci;

USE `aqztools`;


-- ── Categories ────────────────────────────────────────────
-- Tree-structured: each row may point at a parent_slug, so a category and
-- its sub-categories live in one self-referential table. NULL parent_slug
-- means top-level.
--
-- Columns map 1:1 to fields the admin form actually edits — no orphaned
-- fields like the legacy `short_name` or `description`.
CREATE TABLE IF NOT EXISTS `categories` (
    `slug`         VARCHAR(64)   NOT NULL PRIMARY KEY,
    `parent_slug`  VARCHAR(64)   NULL DEFAULT NULL,
    `name`         VARCHAR(128)  NOT NULL,
    `language`     VARCHAR(8)    NOT NULL DEFAULT 'en',
    `sort_order`   INT           NOT NULL DEFAULT 100,
    `status`       ENUM('active','inactive') NOT NULL DEFAULT 'active',
    `created_at`   TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
    `updated_at`   TIMESTAMP     DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_parent`         (`parent_slug`),
    INDEX `idx_status`         (`status`),
    INDEX `idx_sort`           (`sort_order`),
    INDEX `idx_parent_status`  (`parent_slug`, `status`, `sort_order`),
    CONSTRAINT `fk_categories_parent`
        FOREIGN KEY (`parent_slug`) REFERENCES `categories`(`slug`)
        ON DELETE SET NULL
        ON UPDATE CASCADE
) ENGINE=InnoDB;


-- ── Tags ──────────────────────────────────────────────────
-- Canonical list of tags. The actual tag references on posts live in
-- posts.tags_json as a flat array of names (admin renames cascade through
-- that column). This table owns name/slug/language and lets admins create
-- tags up-front before any post uses them.
CREATE TABLE IF NOT EXISTS `tags` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `slug`       VARCHAR(100) NOT NULL UNIQUE,
    `name`       VARCHAR(100) NOT NULL,
    `language`   VARCHAR(8)   NOT NULL DEFAULT 'en',
    `sort_order` INT          NOT NULL DEFAULT 100,
    `created_at` TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_lang` (`language`),
    INDEX `idx_sort` (`sort_order`)
) ENGINE=InnoDB;


-- ── Posts ─────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `posts` (
    `id`               INT UNSIGNED  NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `slug`             VARCHAR(255)  NOT NULL UNIQUE,
    `title`            VARCHAR(255)  NOT NULL,
    `excerpt`          TEXT          NOT NULL,
    `body`             LONGTEXT,
    `category_slug`    VARCHAR(64)   NOT NULL,
    `subcategory_slug` VARCHAR(64)   DEFAULT NULL,
    `tags_json`        JSON          DEFAULT NULL,
    `sections_json`    JSON          DEFAULT NULL,
    `faq_json`         JSON          DEFAULT NULL,
    `recommended_json` JSON          DEFAULT NULL,
    `image_url`        VARCHAR(500)  DEFAULT '',
    `image_alt`        VARCHAR(255)  DEFAULT '',
    `author`           VARCHAR(128)  NOT NULL DEFAULT 'AQZ Team',
    `published_at`     DATETIME      NOT NULL,
    `read_time`        INT           NOT NULL DEFAULT 0,
    `word_count`       INT           NOT NULL DEFAULT 0,
    `featured`         TINYINT(1)    NOT NULL DEFAULT 0,
    `views`            INT UNSIGNED  NOT NULL DEFAULT 0,
    `status`           ENUM('draft','published','archived') NOT NULL DEFAULT 'published',
    `created_at`       TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
    `updated_at`       TIMESTAMP     DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_category`     (`category_slug`),
    INDEX `idx_subcategory`  (`category_slug`, `subcategory_slug`),
    INDEX `idx_published`    (`status`, `published_at`),
    INDEX `idx_featured`     (`featured`),
    INDEX `idx_cat_pub`      (`category_slug`, `status`, `published_at`),
    FULLTEXT INDEX `ft_search` (`title`, `excerpt`, `body`)
) ENGINE=InnoDB;


-- ── Tools registry ────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `tools` (
    `id`         VARCHAR(64)   NOT NULL PRIMARY KEY,
    `slug`       VARCHAR(128)  NOT NULL UNIQUE,
    `name`       VARCHAR(128)  NOT NULL,
    `category`   VARCHAR(32)   NOT NULL,
    `icon`       VARCHAR(16)   DEFAULT '',
    `tagline`    VARCHAR(255)  DEFAULT '',
    `pill`       VARCHAR(16)   DEFAULT NULL,
    `body_class` VARCHAR(64)   DEFAULT '',
    `meta_title` VARCHAR(255)  DEFAULT '',
    `meta_desc`  VARCHAR(320)  DEFAULT '',
    `meta_keys`  VARCHAR(255)  DEFAULT '',
    `file`       VARCHAR(255)  NOT NULL,
    `status`     ENUM('active','inactive') NOT NULL DEFAULT 'active',
    `sort_order` INT           NOT NULL DEFAULT 100,
    `created_at` TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP     DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_tools_category` (`category`),
    INDEX `idx_tools_status`   (`status`)
) ENGINE=InnoDB;


-- ── Pages (about, contact, privacy, terms, disclaimer) ────
CREATE TABLE IF NOT EXISTS `pages` (
    `id`             VARCHAR(64)   NOT NULL PRIMARY KEY,
    `slug`           VARCHAR(128)  NOT NULL UNIQUE,
    `title`          VARCHAR(255)  NOT NULL,
    `meta_title`     VARCHAR(255)  NULL,
    `meta_desc`      VARCHAR(320)  NULL,
    `meta_keys`      VARCHAR(255)  NULL,
    `file`           VARCHAR(255)  NOT NULL,
    `status`         ENUM('active','inactive') NOT NULL DEFAULT 'active',
    `show_in_footer` TINYINT(1)    NOT NULL DEFAULT 0,
    `sort_order`     INT           NOT NULL DEFAULT 100,
    `created_at`     TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
    `updated_at`     TIMESTAMP     DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_pages_status` (`status`)
) ENGINE=InnoDB;


-- ── Comments ──────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `comments` (
    `id`            VARCHAR(32)   NOT NULL PRIMARY KEY,
    `post_slug`     VARCHAR(255)  NOT NULL,
    `parent_id`     VARCHAR(32)   DEFAULT NULL,
    `author_id`     VARCHAR(64)   DEFAULT NULL,
    `name`          VARCHAR(128)  NOT NULL,
    `body`          TEXT          NOT NULL,
    `likes`         INT UNSIGNED  NOT NULL DEFAULT 0,
    `liked_by_json` JSON          DEFAULT NULL,
    `status`        ENUM('approved','pending','spam') NOT NULL DEFAULT 'approved',
    `ip_hash`       CHAR(64)      DEFAULT NULL,
    `created_at`    BIGINT        NOT NULL,
    INDEX `idx_post`         (`post_slug`),
    INDEX `idx_status`       (`status`),
    INDEX `idx_parent`       (`parent_id`),
    INDEX `idx_post_status`  (`post_slug`, `status`, `created_at`)
) ENGINE=InnoDB;


-- ── Settings (key/value with dot-notation keys) ───────────
CREATE TABLE IF NOT EXISTS `settings` (
    `name`       VARCHAR(128)  NOT NULL PRIMARY KEY,
    `value`      LONGTEXT,
    `updated_at` TIMESTAMP     DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;


-- ── Local analytics (per-day rollups) ─────────────────────
CREATE TABLE IF NOT EXISTS `analytics_days` (
    `day`   DATE          NOT NULL PRIMARY KEY,
    `count` INT UNSIGNED  NOT NULL DEFAULT 0
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `analytics_pages` (
    `path`  VARCHAR(500)  NOT NULL PRIMARY KEY,
    `count` INT UNSIGNED  NOT NULL DEFAULT 0
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `analytics_referers` (
    `host`  VARCHAR(255)  NOT NULL PRIMARY KEY,
    `count` INT UNSIGNED  NOT NULL DEFAULT 0
) ENGINE=InnoDB;

-- Per-day de-dup ledger: one row per (day, visitor/page fingerprint). Used to
-- count a view at most once per visitor per page per day. Trimmed to today.
CREATE TABLE IF NOT EXISTS `analytics_seen` (
    `day` DATE                        NOT NULL,
    `sig` CHAR(64) CHARACTER SET ascii NOT NULL,
    PRIMARY KEY (`day`, `sig`)
) ENGINE=InnoDB;


-- ── Contact Messages (from contact form) ──────────────────
CREATE TABLE IF NOT EXISTS `contact_messages` (
    `id`         INT UNSIGNED  NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `name`       VARCHAR(128)  NOT NULL,
    `email`      VARCHAR(255)  NOT NULL,
    `subject`    VARCHAR(255)  NOT NULL,
    `message`    TEXT          NOT NULL,
    `status`     ENUM('new','read','replied') NOT NULL DEFAULT 'new',
    `created_at` TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP     DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_status`     (`status`),
    INDEX `idx_created`    (`created_at`),
    INDEX `idx_status_created` (`status`, `created_at`)
) ENGINE=InnoDB;


-- ── Newsletter Subscribers ─────────────────────────────────
CREATE TABLE IF NOT EXISTS `newsletter_subscribers` (
    `id`                INT UNSIGNED  NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `email`             VARCHAR(255)  NOT NULL UNIQUE,
    `name`              VARCHAR(128)  DEFAULT NULL,
    `status`            ENUM('subscribed','unsubscribed') NOT NULL DEFAULT 'subscribed',
    `created_at`        TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
    `unsubscribed_at`   TIMESTAMP     DEFAULT NULL,
    INDEX `idx_email`   (`email`),
    INDEX `idx_status`  (`status`),
    INDEX `idx_created` (`created_at`)
) ENGINE=InnoDB;

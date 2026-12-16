-- ==============================================================================
-- Gold Gold Help BeCare - Full Database Creation Script (MySQL / MariaDB for XAMPP)
-- Compatible with: XAMPP (MariaDB 10.4+) and MAMP / MySQL 5.7+ / 8.0+
-- Aligned with Requirement v2.7 & Back Office Admin Dashboard v3.0
-- Usage in phpMyAdmin (XAMPP):
--   1. Open http://localhost/phpmyadmin
--   2. Go to "Import" (or "SQL" tab) and run this file directly
--   3. It will create database `gogoapp_travel_db` and all 34 tables + seed data
-- ==============================================================================

SET NAMES utf8mb4;
SET time_zone = '+07:00';
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS `gogoapp_travel_db`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `gogoapp_travel_db`;

-- ==============================================================================
-- 1. USERS, AUTHENTICATION, DEVICES & PRIVACY
-- ==============================================================================

-- 1.1 User & User Profile
CREATE TABLE IF NOT EXISTS `gogo_profiles` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_code` VARCHAR(50) NOT NULL,
    `full_name` VARCHAR(150) NOT NULL,
    `display_name` VARCHAR(150) NULL,
    `email` VARCHAR(191) NULL,
    `phone` VARCHAR(30) NULL,
    `password_hash` VARCHAR(255) NULL,
    `avatar_url` VARCHAR(500) NULL,
    `avatar_initials` VARCHAR(10) NULL,
    `role` ENUM('member', 'vendor', 'admin', 'super_admin') NOT NULL DEFAULT 'member',
    `status` ENUM('active', 'suspended', 'deleted') NOT NULL DEFAULT 'active',
    `is_verified` TINYINT(1) NOT NULL DEFAULT 0,
    `preferred_lang` ENUM('th', 'en') NOT NULL DEFAULT 'th',
    `deleted_at` DATETIME NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_gogo_profiles_user_code` (`user_code`),
    UNIQUE KEY `uq_gogo_profiles_email` (`email`),
    KEY `idx_gogo_profiles_role_status` (`role`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 1.2 Admin Users & Roles
CREATE TABLE IF NOT EXISTS `gogo_admin_users` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `profile_id` BIGINT UNSIGNED NULL,
    `email` VARCHAR(191) NOT NULL,
    `full_name` VARCHAR(150) NOT NULL,
    `password_hash` VARCHAR(255) NULL,
    `admin_role` ENUM('super_admin', 'moderator', 'support', 'analyst') NOT NULL DEFAULT 'moderator',
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `last_login_at` DATETIME NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_gogo_admin_email` (`email`),
    CONSTRAINT `fk_admin_profile` FOREIGN KEY (`profile_id`) REFERENCES `gogo_profiles` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 1.3 User Devices (Push Notifications & New Device Login Alerts)
CREATE TABLE IF NOT EXISTS `gogo_user_devices` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `device_token` VARCHAR(500) NULL,
    `platform` ENUM('ios', 'android', 'web') NOT NULL,
    `device_name` VARCHAR(150) NULL,
    `os_version` VARCHAR(50) NULL,
    `app_version` VARCHAR(50) NULL,
    `is_trusted` TINYINT(1) NOT NULL DEFAULT 1,
    `last_active_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_devices_user` (`user_id`),
    CONSTRAINT `fk_devices_user` FOREIGN KEY (`user_id`) REFERENCES `gogo_profiles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 1.4 User Sessions
CREATE TABLE IF NOT EXISTS `gogo_user_sessions` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `device_id` BIGINT UNSIGNED NULL,
    `session_token` VARCHAR(191) NULL,
    `ip_address` VARCHAR(45) NULL,
    `user_agent` VARCHAR(500) NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `expires_at` DATETIME NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_sessions_user` (`user_id`, `is_active`),
    CONSTRAINT `fk_sessions_user` FOREIGN KEY (`user_id`) REFERENCES `gogo_profiles` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_sessions_device` FOREIGN KEY (`device_id`) REFERENCES `gogo_user_devices` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 1.5 OTP Verifications
CREATE TABLE IF NOT EXISTS `gogo_otp_verifications` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` BIGINT UNSIGNED NULL,
    `target` VARCHAR(191) NOT NULL,
    `channel` ENUM('sms', 'email') NOT NULL DEFAULT 'sms',
    `purpose` ENUM('register', 'login', 'reset_password', 'verify_shop') NOT NULL,
    `otp_code_hash` VARCHAR(255) NOT NULL,
    `attempts` INT NOT NULL DEFAULT 0,
    `verified_at` DATETIME NULL,
    `expires_at` DATETIME NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_otp_target` (`target`, `purpose`),
    CONSTRAINT `fk_otp_user` FOREIGN KEY (`user_id`) REFERENCES `gogo_profiles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 1.6 Password Resets
CREATE TABLE IF NOT EXISTS `gogo_password_resets` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `token_hash` VARCHAR(255) NOT NULL,
    `used_at` DATETIME NULL,
    `expires_at` DATETIME NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_pwd_reset_user` (`user_id`),
    CONSTRAINT `fk_pwd_reset_user` FOREIGN KEY (`user_id`) REFERENCES `gogo_profiles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 1.7 User Block List
CREATE TABLE IF NOT EXISTS `gogo_user_blocks` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `blocker_id` BIGINT UNSIGNED NOT NULL,
    `blocked_id` BIGINT UNSIGNED NOT NULL,
    `reason` VARCHAR(255) NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_user_block` (`blocker_id`, `blocked_id`),
    CONSTRAINT `fk_block_blocker` FOREIGN KEY (`blocker_id`) REFERENCES `gogo_profiles` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_block_blocked` FOREIGN KEY (`blocked_id`) REFERENCES `gogo_profiles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 1.8 Location Sharing Permission & Privacy Settings
CREATE TABLE IF NOT EXISTS `gogo_location_permissions` (
    `user_id` BIGINT UNSIGNED NOT NULL,
    `sharing_enabled` TINYINT(1) NOT NULL DEFAULT 0,
    `visibility_scope` ENUM('public', 'friends', 'nearby_only', 'hidden') NOT NULL DEFAULT 'nearby_only',
    `fuzzy_radius_m` INT NOT NULL DEFAULT 250,
    `share_speed` TINYINT(1) NOT NULL DEFAULT 0,
    `share_battery` TINYINT(1) NOT NULL DEFAULT 0,
    `consent_accepted_at` DATETIME NULL,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`user_id`),
    CONSTRAINT `fk_loc_perm_user` FOREIGN KEY (`user_id`) REFERENCES `gogo_profiles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 1.9 Online Presence & Heartbeat
CREATE TABLE IF NOT EXISTS `gogo_user_presence` (
    `user_id` BIGINT UNSIGNED NOT NULL,
    `is_online` TINYINT(1) NOT NULL DEFAULT 0,
    `status_text` VARCHAR(150) NULL,
    `last_heartbeat_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `battery_pct` TINYINT UNSIGNED NULL,
    `network_type` VARCHAR(30) NULL,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`user_id`),
    CONSTRAINT `fk_presence_user` FOREIGN KEY (`user_id`) REFERENCES `gogo_profiles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 1.10 Search History
CREATE TABLE IF NOT EXISTS `gogo_search_histories` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `query_text` VARCHAR(255) NOT NULL,
    `category_slug` VARCHAR(100) NULL,
    `province` VARCHAR(100) NULL,
    `lat` DECIMAL(10,7) NULL,
    `lng` DECIMAL(10,7) NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_search_user` (`user_id`, `created_at`),
    CONSTRAINT `fk_search_user` FOREIGN KEY (`user_id`) REFERENCES `gogo_profiles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==============================================================================
-- 2. CATEGORIES, STORES, PINS, HOURS, CONTACTS & VERIFICATION
-- ==============================================================================

-- 2.1 Categories
CREATE TABLE IF NOT EXISTS `gogo_categories` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `parent_id` BIGINT UNSIGNED NULL,
    `slug` VARCHAR(100) NOT NULL,
    `name` VARCHAR(150) NOT NULL,
    `name_en` VARCHAR(150) NULL,
    `icon` VARCHAR(30) NOT NULL DEFAULT '🏷️',
    `image_url` VARCHAR(500) NULL,
    `color_class` VARCHAR(100) NOT NULL DEFAULT 'bg-emerald-100 text-emerald-600',
    `sort_order` INT NOT NULL DEFAULT 0,
    `store_count` INT NOT NULL DEFAULT 0,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_gogo_categories_slug` (`slug`),
    CONSTRAINT `fk_cat_parent` FOREIGN KEY (`parent_id`) REFERENCES `gogo_categories` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2.2 Stores / Shops
CREATE TABLE IF NOT EXISTS `gogo_stores` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `external_ref` VARCHAR(120) NULL,
    `owner_id` BIGINT UNSIGNED NULL,
    `category_id` BIGINT UNSIGNED NULL,
    `name` VARCHAR(200) NOT NULL,
    `description` TEXT NULL,
    `category_name` VARCHAR(150) NOT NULL,
    `category_icon` VARCHAR(30) NOT NULL DEFAULT '🏪',
    `owner_name` VARCHAR(150) NOT NULL,
    `phone` VARCHAR(50) NULL,
    `province` VARCHAR(100) NULL DEFAULT 'กรุงเทพมหานคร',
    `district` VARCHAR(100) NULL,
    `address` VARCHAR(500) NULL,
    `lat` DECIMAL(10,7) NOT NULL DEFAULT 13.7563000,
    `lng` DECIMAL(10,7) NOT NULL DEFAULT 100.5018000,
    `cover_image_url` VARCHAR(500) NULL,
    `verified_status` ENUM('pending', 'verified', 'rejected') NOT NULL DEFAULT 'pending',
    `verified_at` DATETIME NULL,
    `is_recommended` TINYINT(1) NOT NULL DEFAULT 0,
    `live_status` ENUM('online', 'offline') NOT NULL DEFAULT 'offline',
    `is_mobile_vendor` TINYINT(1) NOT NULL DEFAULT 0,
    `rating` DECIMAL(2,1) NOT NULL DEFAULT 5.0,
    `review_count` INT NOT NULL DEFAULT 0,
    `promo_text` VARCHAR(255) NULL,
    `tags_json` JSON NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_stores_external_ref` (`external_ref`),
    KEY `idx_stores_geo` (`lat`, `lng`),
    KEY `idx_stores_status` (`verified_status`, `live_status`),
    KEY `idx_stores_province` (`province`),
    CONSTRAINT `fk_stores_owner` FOREIGN KEY (`owner_id`) REFERENCES `gogo_profiles` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_stores_category` FOREIGN KEY (`category_id`) REFERENCES `gogo_categories` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2.3 Store Verification Submissions
CREATE TABLE IF NOT EXISTS `gogo_store_verifications` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `store_id` BIGINT UNSIGNED NOT NULL,
    `submitted_by` BIGINT UNSIGNED NULL,
    `contact_phone` VARCHAR(50) NULL,
    `contact_email` VARCHAR(191) NULL,
    `document_urls` JSON NULL,
    `place_image_urls` JSON NULL,
    `status` ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
    `reviewer_id` BIGINT UNSIGNED NULL,
    `reviewer_note` TEXT NULL,
    `reviewed_at` DATETIME NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_store_verif_status` (`store_id`, `status`),
    CONSTRAINT `fk_verif_store` FOREIGN KEY (`store_id`) REFERENCES `gogo_stores` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_verif_submitter` FOREIGN KEY (`submitted_by`) REFERENCES `gogo_profiles` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_verif_reviewer` FOREIGN KEY (`reviewer_id`) REFERENCES `gogo_profiles` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2.4 Store Pins
CREATE TABLE IF NOT EXISTS `gogo_store_pins` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `store_id` BIGINT UNSIGNED NOT NULL,
    `pin_type` ENUM('shop', 'mobile_vendor', 'ad', 'attraction', 'checkin') NOT NULL DEFAULT 'shop',
    `label` VARCHAR(200) NOT NULL,
    `lat` DECIMAL(10,7) NOT NULL,
    `lng` DECIMAL(10,7) NOT NULL,
    `address_text` VARCHAR(500) NULL,
    `radius_m` INT NOT NULL DEFAULT 5000,
    `icon_url` VARCHAR(500) NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_store_pins_geo` (`lat`, `lng`, `is_active`),
    CONSTRAINT `fk_pins_store` FOREIGN KEY (`store_id`) REFERENCES `gogo_stores` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2.5 Store Gallery Images
CREATE TABLE IF NOT EXISTS `gogo_store_images` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `store_id` BIGINT UNSIGNED NOT NULL,
    `image_url` VARCHAR(500) NOT NULL,
    `caption` VARCHAR(255) NULL,
    `is_cover` TINYINT(1) NOT NULL DEFAULT 0,
    `sort_order` INT NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_store_images_store` (`store_id`),
    CONSTRAINT `fk_store_img_store` FOREIGN KEY (`store_id`) REFERENCES `gogo_stores` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2.6 Business Hours
CREATE TABLE IF NOT EXISTS `gogo_store_hours` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `store_id` BIGINT UNSIGNED NOT NULL,
    `day_of_week` TINYINT NOT NULL COMMENT '0=Sun .. 6=Sat',
    `open_time` TIME NULL,
    `close_time` TIME NULL,
    `is_closed` TINYINT(1) NOT NULL DEFAULT 0,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_store_day` (`store_id`, `day_of_week`),
    CONSTRAINT `fk_hours_store` FOREIGN KEY (`store_id`) REFERENCES `gogo_stores` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2.7 Store Contact Channels
CREATE TABLE IF NOT EXISTS `gogo_store_contacts` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `store_id` BIGINT UNSIGNED NOT NULL,
    `channel_type` ENUM('phone', 'line', 'facebook', 'instagram', 'tiktok', 'website', 'email') NOT NULL,
    `channel_value` VARCHAR(255) NOT NULL,
    `channel_url` VARCHAR(500) NULL,
    `is_primary` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_contacts_store` (`store_id`),
    CONSTRAINT `fk_contacts_store` FOREIGN KEY (`store_id`) REFERENCES `gogo_stores` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2.8 Favorite Stores
CREATE TABLE IF NOT EXISTS `gogo_favorite_stores` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `store_id` BIGINT UNSIGNED NOT NULL,
    `notify_on_promo` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_favorite_store` (`user_id`, `store_id`),
    CONSTRAINT `fk_fav_user` FOREIGN KEY (`user_id`) REFERENCES `gogo_profiles` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_fav_store` FOREIGN KEY (`store_id`) REFERENCES `gogo_stores` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==============================================================================
-- 3. REAL-TIME GPS STREAMING & LIVE LOCATIONS
-- ==============================================================================

CREATE TABLE IF NOT EXISTS `gogo_live_locations` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` BIGINT UNSIGNED NULL,
    `store_id` BIGINT UNSIGNED NULL,
    `entity_type` ENUM('store', 'member') NOT NULL DEFAULT 'member',
    `entity_name` VARCHAR(200) NOT NULL,
    `lat` DECIMAL(10,7) NOT NULL,
    `lng` DECIMAL(10,7) NOT NULL,
    `speed_kmh` DECIMAL(5,1) NOT NULL DEFAULT 0.0,
    `heading_deg` SMALLINT NOT NULL DEFAULT 0,
    `accuracy_m` INT NOT NULL DEFAULT 10,
    `battery_pct` TINYINT UNSIGNED NOT NULL DEFAULT 100,
    `network_type` VARCHAR(30) NULL DEFAULT '4G/5G',
    `alert_radius_km` INT NOT NULL DEFAULT 10,
    `event_note` VARCHAR(500) NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_live_geo` (`lat`, `lng`, `is_active`),
    KEY `idx_live_updated` (`updated_at`),
    CONSTRAINT `fk_live_user` FOREIGN KEY (`user_id`) REFERENCES `gogo_profiles` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_live_store` FOREIGN KEY (`store_id`) REFERENCES `gogo_stores` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==============================================================================
-- 4. PRODUCTS, CATALOG & TOURISM ATTRACTIONS / EVENTS
-- ==============================================================================

-- 4.1 Products & Services
CREATE TABLE IF NOT EXISTS `gogo_products` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `store_id` BIGINT UNSIGNED NOT NULL,
    `category_id` BIGINT UNSIGNED NULL,
    `name` VARCHAR(200) NOT NULL,
    `name_en` VARCHAR(200) NULL,
    `description` TEXT NULL,
    `price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `compare_at_price` DECIMAL(10,2) NULL,
    `unit` VARCHAR(50) NULL DEFAULT 'ชิ้น',
    `item_type` ENUM('product', 'food_menu', 'service') NOT NULL DEFAULT 'product',
    `options_json` JSON NULL,
    `is_available` TINYINT(1) NOT NULL DEFAULT 1,
    `sort_order` INT NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_products_store` (`store_id`, `is_available`),
    CONSTRAINT `fk_prod_store` FOREIGN KEY (`store_id`) REFERENCES `gogo_stores` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_prod_cat` FOREIGN KEY (`category_id`) REFERENCES `gogo_categories` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4.2 Product Images
CREATE TABLE IF NOT EXISTS `gogo_product_images` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `product_id` BIGINT UNSIGNED NOT NULL,
    `image_url` VARCHAR(500) NOT NULL,
    `is_primary` TINYINT(1) NOT NULL DEFAULT 0,
    `sort_order` INT NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_prod_img` (`product_id`),
    CONSTRAINT `fk_prod_img_product` FOREIGN KEY (`product_id`) REFERENCES `gogo_products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4.3 Travel Attractions, Check-ins & Tourism Events
CREATE TABLE IF NOT EXISTS `gogo_attractions` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(200) NOT NULL,
    `description` TEXT NULL,
    `category_type` ENUM('attraction', 'viewpoint', 'checkin', 'event') NOT NULL DEFAULT 'attraction',
    `province` VARCHAR(100) NOT NULL DEFAULT 'ลพบุรี',
    `district` VARCHAR(100) NULL,
    `address` VARCHAR(500) NULL,
    `lat` DECIMAL(10,7) NOT NULL,
    `lng` DECIMAL(10,7) NOT NULL,
    `cover_image_url` VARCHAR(500) NULL,
    `event_start_date` DATE NULL,
    `event_end_date` DATE NULL,
    `source_ref` ENUM('tat', 'community', 'admin') NOT NULL DEFAULT 'community',
    `is_featured` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_attractions_province` (`province`, `category_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==============================================================================
-- 5. REVIEWS, AD PACKAGES, PIN ADS, PROMOTIONS & NOTIFICATIONS
-- ==============================================================================

-- 5.1 Store Reviews
CREATE TABLE IF NOT EXISTS `gogo_reviews` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `store_id` BIGINT UNSIGNED NULL,
    `user_id` BIGINT UNSIGNED NULL,
    `store_name` VARCHAR(200) NOT NULL,
    `reviewer_name` VARCHAR(150) NOT NULL,
    `rating` TINYINT UNSIGNED NOT NULL DEFAULT 5,
    `comment` TEXT NOT NULL,
    `image_urls` JSON NULL,
    `status` ENUM('published', 'hidden', 'deleted') NOT NULL DEFAULT 'published',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_reviews_store` (`store_id`, `status`),
    CONSTRAINT `fk_rev_store` FOREIGN KEY (`store_id`) REFERENCES `gogo_stores` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_rev_user` FOREIGN KEY (`user_id`) REFERENCES `gogo_profiles` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5.2 Review Replies
CREATE TABLE IF NOT EXISTS `gogo_review_replies` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `review_id` BIGINT UNSIGNED NOT NULL,
    `store_id` BIGINT UNSIGNED NULL,
    `responder_id` BIGINT UNSIGNED NULL,
    `reply_text` TEXT NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_replies_review` (`review_id`),
    CONSTRAINT `fk_reply_review` FOREIGN KEY (`review_id`) REFERENCES `gogo_reviews` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_reply_store` FOREIGN KEY (`store_id`) REFERENCES `gogo_stores` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_reply_user` FOREIGN KEY (`responder_id`) REFERENCES `gogo_profiles` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5.3 Advertisement Packages
CREATE TABLE IF NOT EXISTS `gogo_ad_packages` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `code` VARCHAR(50) NOT NULL,
    `name` VARCHAR(150) NOT NULL,
    `description` TEXT NULL,
    `duration_days` INT NOT NULL DEFAULT 30,
    `radius_km` INT NOT NULL DEFAULT 5,
    `price_thb` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `max_pins` INT NOT NULL DEFAULT 1,
    `features_json` JSON NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_ad_pkg_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5.4 Pins & Location Ads
CREATE TABLE IF NOT EXISTS `gogo_pin_ads` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `store_id` BIGINT UNSIGNED NULL,
    `package_id` BIGINT UNSIGNED NULL,
    `title` VARCHAR(200) NOT NULL,
    `description` TEXT NULL,
    `banner_url` VARCHAR(500) NULL,
    `link_url` VARCHAR(500) NULL,
    `lat` DECIMAL(10,7) NOT NULL DEFAULT 13.7563000,
    `lng` DECIMAL(10,7) NOT NULL DEFAULT 100.5018000,
    `radius_note` VARCHAR(100) NULL DEFAULT 'รัศมี 5km',
    `badge_color` VARCHAR(30) NULL DEFAULT 'emerald',
    `status` ENUM('active', 'paused', 'expired') NOT NULL DEFAULT 'active',
    `impressions` INT NOT NULL DEFAULT 0,
    `clicks` INT NOT NULL DEFAULT 0,
    `starts_at` DATETIME NULL DEFAULT CURRENT_TIMESTAMP,
    `expires_at` DATE NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_pin_ads_status` (`status`, `expires_at`),
    CONSTRAINT `fk_pin_ad_store` FOREIGN KEY (`store_id`) REFERENCES `gogo_stores` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_pin_ad_pkg` FOREIGN KEY (`package_id`) REFERENCES `gogo_ad_packages` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5.5 Promotions & Coupons
CREATE TABLE IF NOT EXISTS `gogo_promotions` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `store_id` BIGINT UNSIGNED NULL,
    `code` VARCHAR(50) NOT NULL,
    `title` VARCHAR(200) NOT NULL,
    `description` TEXT NULL,
    `discount_type` ENUM('percent', 'fixed', 'special') NOT NULL DEFAULT 'percent',
    `discount_value` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `discount_text` VARCHAR(100) NULL,
    `min_spend` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `used_count` INT NOT NULL DEFAULT 0,
    `max_quota` INT NOT NULL DEFAULT 1000,
    `status` ENUM('active', 'paused', 'expired') NOT NULL DEFAULT 'active',
    `starts_at` DATETIME NULL DEFAULT CURRENT_TIMESTAMP,
    `expires_at` DATETIME NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_promo_code` (`code`),
    CONSTRAINT `fk_promo_store` FOREIGN KEY (`store_id`) REFERENCES `gogo_stores` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5.6 Notifications
CREATE TABLE IF NOT EXISTS `gogo_notifications` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` BIGINT UNSIGNED NULL,
    `store_id` BIGINT UNSIGNED NULL,
    `notif_type` ENUM(
        'new_promo', 'new_product', 'new_review', 'pin_approved',
        'pin_rejected', 'promo_expiring', 'new_device_login',
        'password_changed', 'system_broadcast'
    ) NOT NULL,
    `title` VARCHAR(200) NOT NULL,
    `body` TEXT NOT NULL,
    `payload` JSON NULL,
    `is_read` TINYINT(1) NOT NULL DEFAULT 0,
    `read_at` DATETIME NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_notif_user` (`user_id`, `is_read`, `created_at`),
    CONSTRAINT `fk_notif_user` FOREIGN KEY (`user_id`) REFERENCES `gogo_profiles` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_notif_store` FOREIGN KEY (`store_id`) REFERENCES `gogo_stores` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==============================================================================
-- 6. MODERATION, REPORTS, SETTINGS & AUDIT LOGS
-- ==============================================================================

-- 6.1 Flagged Reports & Abuse Moderation
CREATE TABLE IF NOT EXISTS `gogo_reports` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `reporter_id` BIGINT UNSIGNED NULL,
    `target_type` ENUM('pin', 'store', 'review', 'user', 'image') NOT NULL DEFAULT 'pin',
    `target_id` BIGINT UNSIGNED NULL,
    `target_title` VARCHAR(255) NOT NULL,
    `reporter_name` VARCHAR(150) NOT NULL,
    `report_category` ENUM(
        'fake_pin', 'nonexistent_shop', 'inappropriate_image', 'scam',
        'abusive_review', 'harassment', 'suspicious_account'
    ) NOT NULL DEFAULT 'fake_pin',
    `reason` TEXT NOT NULL,
    `evidence_urls` JSON NULL,
    `severity` ENUM('high', 'medium', 'low') NOT NULL DEFAULT 'high',
    `status` ENUM('open', 'removed', 'dismissed') NOT NULL DEFAULT 'open',
    `resolved_by` BIGINT UNSIGNED NULL,
    `resolved_at` DATETIME NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_reports_status` (`status`, `severity`),
    CONSTRAINT `fk_rep_reporter` FOREIGN KEY (`reporter_id`) REFERENCES `gogo_profiles` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_rep_resolver` FOREIGN KEY (`resolved_by`) REFERENCES `gogo_profiles` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6.2 System Settings
CREATE TABLE IF NOT EXISTS `gogo_settings` (
    `setting_key` VARCHAR(100) NOT NULL,
    `setting_value` TEXT NOT NULL,
    `description` VARCHAR(255) NULL,
    `updated_by` BIGINT UNSIGNED NULL,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`setting_key`),
    CONSTRAINT `fk_settings_user` FOREIGN KEY (`updated_by`) REFERENCES `gogo_profiles` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6.3 Audit Logs
CREATE TABLE IF NOT EXISTS `gogo_audit_logs` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `actor_id` BIGINT UNSIGNED NULL,
    `actor` VARCHAR(150) NOT NULL,
    `action` VARCHAR(500) NOT NULL,
    `target_table` VARCHAR(100) NULL,
    `target_id` VARCHAR(100) NULL,
    `metadata` JSON NULL,
    `ip_address` VARCHAR(45) NULL,
    `result` VARCHAR(30) NOT NULL DEFAULT 'SUCCESS',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_audit_created` (`created_at`),
    CONSTRAINT `fk_audit_actor` FOREIGN KEY (`actor_id`) REFERENCES `gogo_profiles` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==============================================================================
-- 7. PHASE 3 COMMERCIAL PLATFORM TABLES (ORDERS & LOYALTY)
-- ==============================================================================

-- 7.1 Orders / Queue Bookings
CREATE TABLE IF NOT EXISTS `gogo_orders` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `order_no` VARCHAR(50) NOT NULL,
    `buyer_id` BIGINT UNSIGNED NULL,
    `store_id` BIGINT UNSIGNED NULL,
    `promotion_id` BIGINT UNSIGNED NULL,
    `subtotal` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `discount_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `delivery_fee` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `total_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `payment_method` ENUM('cash', 'promptpay', 'card', 'wallet') NOT NULL DEFAULT 'cash',
    `payment_status` ENUM('pending', 'paid', 'failed', 'refunded') NOT NULL DEFAULT 'pending',
    `order_status` ENUM('pending', 'confirmed', 'preparing', 'delivering', 'completed', 'cancelled') NOT NULL DEFAULT 'pending',
    `delivery_address` VARCHAR(500) NULL,
    `delivery_lat` DECIMAL(10,7) NULL,
    `delivery_lng` DECIMAL(10,7) NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_order_no` (`order_no`),
    CONSTRAINT `fk_order_buyer` FOREIGN KEY (`buyer_id`) REFERENCES `gogo_profiles` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_order_store` FOREIGN KEY (`store_id`) REFERENCES `gogo_stores` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_order_promo` FOREIGN KEY (`promotion_id`) REFERENCES `gogo_promotions` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7.2 Order Items
CREATE TABLE IF NOT EXISTS `gogo_order_items` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `order_id` BIGINT UNSIGNED NOT NULL,
    `product_id` BIGINT UNSIGNED NULL,
    `product_name` VARCHAR(200) NOT NULL,
    `quantity` INT NOT NULL DEFAULT 1,
    `unit_price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `options_json` JSON NULL,
    `line_total` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    PRIMARY KEY (`id`),
    KEY `idx_order_items_order` (`order_id`),
    CONSTRAINT `fk_oi_order` FOREIGN KEY (`order_id`) REFERENCES `gogo_orders` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_oi_product` FOREIGN KEY (`product_id`) REFERENCES `gogo_products` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7.3 Loyalty Points Ledger
CREATE TABLE IF NOT EXISTS `gogo_loyalty_points` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `store_id` BIGINT UNSIGNED NULL,
    `order_id` BIGINT UNSIGNED NULL,
    `points_delta` INT NOT NULL,
    `reason` VARCHAR(255) NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_loyalty_user` (`user_id`),
    CONSTRAINT `fk_loyalty_user` FOREIGN KEY (`user_id`) REFERENCES `gogo_profiles` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_loyalty_store` FOREIGN KEY (`store_id`) REFERENCES `gogo_stores` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_loyalty_order` FOREIGN KEY (`order_id`) REFERENCES `gogo_orders` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==============================================================================
-- 8. INITIAL SEED DATA
-- ==============================================================================

INSERT IGNORE INTO `gogo_categories` (`id`, `slug`, `name`, `name_en`, `icon`, `color_class`, `sort_order`, `store_count`) VALUES
    (1, 'food-drink', 'ร้านอาหาร & เครื่องดื่ม', 'Food & Beverage', '🍜', 'bg-amber-100 text-amber-600', 1, 240),
    (2, 'minimart', 'สินค้าทั่วไป & มินิมาร์ท', 'Minimart & Retail', '🛒', 'bg-blue-100 text-blue-600', 2, 150),
    (3, 'tourism', 'จุดน่าสนใจ & ท่องเที่ยว', 'Attractions & Travel', '🏞️', 'bg-emerald-100 text-emerald-600', 3, 95),
    (4, 'repair-service', 'บริการช่าง & ซ่อมบำรุง', 'Repair & Maintenance', '🛠️', 'bg-purple-100 text-purple-600', 4, 80),
    (5, 'laundry-spa', 'ซักรีด & นวด/สปา', 'Laundry & Wellness', '💆', 'bg-pink-100 text-pink-600', 5, 45);

INSERT IGNORE INTO `gogo_profiles` (`id`, `user_code`, `full_name`, `display_name`, `email`, `phone`, `role`, `status`, `is_verified`, `avatar_initials`) VALUES
    (1, 'u_000001', 'Super Admin', 'Super Admin', 'admin@becare.go.th', '080-000-0001', 'super_admin', 'active', 1, 'AD'),
    (2, 'u_882910', 'สมชาย ใจดี', 'สมชาย ฟาร์ม', 'somchai@email.com', '089-999-7788', 'vendor', 'active', 1, 'สม'),
    (3, 'u_771920', 'นภา มีสุข', 'นภา', 'napha.m@email.com', '084-555-8899', 'member', 'active', 1, 'นภ'),
    (4, 'u_661045', 'วิชัย สุขใจ', 'ช่างวิชัย', 'wichai@email.com', '062-111-2233', 'vendor', 'active', 0, 'วิ');

INSERT IGNORE INTO `gogo_admin_users` (`id`, `profile_id`, `email`, `full_name`, `admin_role`, `is_active`) VALUES
    (1, 1, 'admin@becare.go.th', 'Super Admin', 'super_admin', 1);

INSERT IGNORE INTO `gogo_stores` (`id`, `owner_id`, `category_id`, `name`, `description`, `category_name`, `category_icon`, `owner_name`, `phone`, `province`, `lat`, `lng`, `verified_status`, `is_recommended`, `live_status`, `is_mobile_vendor`, `rating`, `promo_text`) VALUES
    (1, 2, 3, 'วิสาหกิจชุมชนวัลลภาฟาร์ม', 'ท่องเที่ยวเชิงเกษตร & โฮมสเตย์', 'สถานที่ท่องเที่ยว', '🏞️', 'สมชาย ใจดี', '089-999-7788', 'ลพบุรี', 15.2415000, 101.0254000, 'pending', 0, 'offline', 0, 4.7, NULL),
    (2, 4, 4, 'ช่างแอร์บริการด่วน 24 ชม.', 'บริการช่างซ่อมบำรุงในพื้นที่', 'บริการช่าง & ซ่อม', '🛠️', 'วิชัย สุขใจ', '062-111-2233', 'กรุงเทพมหานคร', 13.7563000, 100.5018000, 'pending', 0, 'offline', 1, 4.6, NULL),
    (3, 2, 1, 'ร้านก๋วยเตี๋ยวเรือโกโก้ สาขาหลัก', 'ร้านอาหารพาร์ทเนอร์ยอดนิยม', 'ร้านอาหารแท้', '🍜', 'โกโก้ พาร์ทเนอร์', '081-234-5678', 'กรุงเทพมหานคร', 13.7420000, 100.5310000, 'verified', 1, 'online', 1, 4.8, 'ลด 10% เมนูแนะนำ'),
    (4, 2, 2, 'มินิมาร์ทชุมชน ดินแดง', 'สินค้าทั่วไปและของใช้ประจำวัน', 'สินค้าทั่วไป', '🛒', 'สมศรี มินิมาร์ท', '081-987-6543', 'กรุงเทพมหานคร', 13.7610000, 100.5250000, 'verified', 1, 'online', 0, 4.9, NULL),
    (5, 3, 5, 'สปาผ่อนคลายชุมชน', 'นวดแผนไทยและสปาเพื่อสุขภาพ', 'ความงาม & สปา', '💆', 'สุภาพร สปา', '084-555-8899', 'กรุงเทพมหานคร', 13.7650000, 100.4910000, 'verified', 0, 'offline', 0, 4.5, NULL);

INSERT IGNORE INTO `gogo_ad_packages` (`id`, `code`, `name`, `description`, `duration_days`, `radius_km`, `price_thb`, `max_pins`) VALUES
    (1, 'PKG_STARTER_7D', 'แพ็กเกจเริ่มต้น 7 วัน', 'ปักหมุดโฆษณารัศมี 3 กม. นาน 7 วัน', 7, 3, 199.00, 1),
    (2, 'PKG_COMMUNITY_30D', 'แพ็กเกจชุมชน 30 วัน', 'ปักหมุดโฆษณารัศมี 5 กม. พร้อมป้ายโปรโมชั่น', 30, 5, 599.00, 3),
    (3, 'PKG_PROVINCE_30D', 'แพ็กเกจเด่นประจำจังหวัด 30 วัน', 'แสดงแบนเนอร์แนะนำรัศมี 30 กม.', 30, 30, 1490.00, 5);

INSERT IGNORE INTO `gogo_promotions` (`id`, `store_id`, `code`, `title`, `description`, `discount_type`, `discount_value`, `discount_text`, `used_count`, `max_quota`, `status`) VALUES
    (1, 3, 'GOGO2026', 'ส่วนลด 10% สำหรับสั่งซื้ออาหารพาร์ทเนอร์', 'ใช้ได้กับร้านอาหาร Verified ในชุมชน', 'percent', 10.00, 'ลด 10%', 1240, 2000, 'active');

INSERT IGNORE INTO `gogo_pin_ads` (`id`, `store_id`, `package_id`, `title`, `lat`, `lng`, `radius_note`, `badge_color`, `status`, `impressions`, `expires_at`) VALUES
    (1, 3, 2, 'โปรโมชั่นก๋วยเตี๋ยวเรือ ลด 10%', 13.7563000, 100.5018000, 'รัศมี 5km', 'emerald', 'active', 4520, '2026-12-30'),
    (2, 1, 3, 'แบนเนอร์แนะนำสวนรุกขชาติวังก้านเหลือง', 15.2415000, 101.0254000, 'แนะนำท่องเที่ยว', 'blue', 'active', 8190, '2026-12-31');

INSERT IGNORE INTO `gogo_attractions` (`id`, `name`, `description`, `category_type`, `province`, `district`, `lat`, `lng`, `source_ref`, `is_featured`) VALUES
    (1, 'วัดเสาธงทอง พระอารามหลวง', 'สถานที่สำคัญทางประวัติศาสตร์ใจกลางเมืองลพบุรี', 'attraction', 'ลพบุรี', 'เมืองลพบุรี', 14.8012000, 100.6184000, 'tat', 1),
    (2, 'สวนรุกขชาติวังก้านเหลือง', 'น้ำตกธรรมชาติและจุดพักผ่อนชุมชน อ.ชัยบาดาล', 'viewpoint', 'ลพบุรี', 'ชัยบาดาล', 15.2255000, 101.0731000, 'tat', 1);

INSERT IGNORE INTO `gogo_reviews` (`id`, `store_id`, `user_id`, `store_name`, `reviewer_name`, `rating`, `comment`, `status`) VALUES
    (1, 3, 3, 'ร้านก๋วยเตี๋ยวเรือโกโก้', 'คุณนภา', 5, 'ก๋วยเตี๋ยวอร่อยมาก สตรีมพิกัดแม่นยำ ตามไปซื้อถึงรถเคลื่อนที่ได้ถูกจุดเลยค่ะ', 'published');

INSERT IGNORE INTO `gogo_reports` (`id`, `reporter_id`, `target_type`, `target_title`, `reporter_name`, `report_category`, `reason`, `severity`, `status`) VALUES
    (1, 3, 'pin', 'หมุดป้ายโฆษณา "ร้านซ่อมรถหลอก"', 'Member_391', 'fake_pin', 'หมุดตำแหน่งไม่ตรงจริง / หมุดหลอกลวง', 'high', 'open');

INSERT IGNORE INTO `gogo_settings` (`setting_key`, `setting_value`, `description`) VALUES
    ('gps_interval_sec', '3', 'ความถี่ในการอัปเดต GPS (วินาที)'),
    ('gps_accuracy_m', '15', 'ระยะคลาดเคลื่อนพิกัดยอมรับได้ (เมตร)'),
    ('presence_timeout_sec', '60', 'เวลาตัดสถานะ Offline เมื่อขาด Heartbeat (วินาที)'),
    ('default_fuzzy_radius_m', '250', 'ระยะเบลอพิกัดสาธารณะเพื่อความเป็นส่วนตัว (เมตร)');

INSERT IGNORE INTO `gogo_audit_logs` (`id`, `actor_id`, `actor`, `action`, `ip_address`, `result`) VALUES
    (1, 1, 'Super Admin', 'อนุมัติตรา Verified ร้านค้า \'ร้านก๋วยเตี๋ยวเรือโกโก้ สาขาหลัก\'', '127.0.0.1', 'SUCCESS'),
    (2, 1, 'Admin_System', 'อัปเดตสวิตช์สถานะสตรีมพิกัดสด', '127.0.0.1', 'SUCCESS');

SET FOREIGN_KEY_CHECKS = 1;

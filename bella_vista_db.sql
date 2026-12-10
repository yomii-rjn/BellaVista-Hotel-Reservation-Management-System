-- =====================================================================
--  BELLA VISTA HOTEL & EVENTS PLACE  |  Complete database schema + seed
--  Import in phpMyAdmin (SQL tab) or:  mysql -u root < bella_vista_db.sql
-- =====================================================================
SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS `bella_vista_db`
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `bella_vista_db`;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `password_resets`;
DROP TABLE IF EXISTS `staff_activity`;
DROP TABLE IF EXISTS `overstay_charges`;
DROP TABLE IF EXISTS `payments`;
DROP TABLE IF EXISTS `reservations`;
DROP TABLE IF EXISTS `hotel_images`;
DROP TABLE IF EXISTS `rooms`;
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `system_settings`;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE `users` (
  `id`                   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `first_name`           VARCHAR(60)  NOT NULL DEFAULT '',
  `last_name`            VARCHAR(60)  NOT NULL DEFAULT '',
  `username`             VARCHAR(50)  NOT NULL,
  `email`                VARCHAR(120) NOT NULL,
  `password`             VARCHAR(255) NOT NULL,
  `role`                 ENUM('guest','receptionist','superadmin') NOT NULL DEFAULT 'guest',
  `age`                  TINYINT UNSIGNED NULL,
  `phone`                VARCHAR(30)  NOT NULL DEFAULT '',
  `address`              VARCHAR(255) NOT NULL DEFAULT '',
  `photo`                VARCHAR(255) NOT NULL DEFAULT '',
  `status`               ENUM('active','inactive') NOT NULL DEFAULT 'active',
  `must_change_password` TINYINT(1)   NOT NULL DEFAULT 0,
  `password_changed_at`  DATETIME     NULL,
  `last_login`           DATETIME     NULL,
  `created_at`           TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_username` (`username`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_role` (`role`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `rooms` (
  `id`               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `room_no`          VARCHAR(20)  NOT NULL,
  `room_type`        VARCHAR(60)  NOT NULL,
  `room_category`    ENUM('standard','family','hall') NULL DEFAULT NULL,
  `description`      TEXT         NULL,
  `inclusions`       TEXT         NULL,
  `pax`              TINYINT UNSIGNED NOT NULL DEFAULT 2,
  `base_pax`         TINYINT UNSIGNED NOT NULL DEFAULT 2,
  `extra_person_fee` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `price`            DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `image`            VARCHAR(255) NOT NULL DEFAULT '',
  `status`           ENUM('available','reserved','occupied','cleaning','maintenance') NOT NULL DEFAULT 'available',
  `is_active`        TINYINT(1)   NOT NULL DEFAULT 1,
  `created_at`       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_rooms_no` (`room_no`),
  KEY `idx_rooms_type` (`room_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `reservations` (
  `id`               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ref_no`           VARCHAR(24)  NOT NULL DEFAULT '',
  `qr_token`         VARCHAR(64)  NOT NULL DEFAULT '',
  `user_id`          INT UNSIGNED NULL,
  `room_id`          INT UNSIGNED NOT NULL,
  `room_type`        VARCHAR(60)  NOT NULL DEFAULT '',
  `room_no`          VARCHAR(20)  NOT NULL DEFAULT '',
  `check_in`         DATE         NOT NULL,
  `check_out`        DATE         NOT NULL,
  `total_days`       INT UNSIGNED NOT NULL DEFAULT 1,
  `price`            DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `extra_person_fee` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `total_amount`     DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `reservation_fee`  DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `balance`          DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `first_name`       VARCHAR(60)  NOT NULL DEFAULT '',
  `last_name`        VARCHAR(60)  NOT NULL DEFAULT '',
  `phone`            VARCHAR(30)  NOT NULL DEFAULT '',
  `email`            VARCHAR(120) NOT NULL DEFAULT '',
  `address`          VARCHAR(255) NOT NULL DEFAULT '',
  `guest_count`      TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `valid_id_photo`   VARCHAR(255) NOT NULL DEFAULT '',
  `status`           ENUM('pending','confirmed','checked_in','completed','cancelled') NOT NULL DEFAULT 'pending',
  `source`           ENUM('online','walkin') NOT NULL DEFAULT 'online',
  `terms_accepted`   TINYINT(1)   NOT NULL DEFAULT 0,
  `terms_accepted_at` DATETIME    NULL,
  `cancel_reason`    VARCHAR(255) NOT NULL DEFAULT '',
  `checked_in_at`    DATETIME     NULL,
  `checked_out_at`   DATETIME     NULL,
  `created_at`       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_res_ref` (`ref_no`),
  KEY `idx_res_token` (`qr_token`),
  KEY `idx_res_room_dates` (`room_id`,`check_in`,`check_out`),
  KEY `idx_res_email` (`email`),
  KEY `idx_res_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `payments` (
  `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `reservation_id` INT UNSIGNED NOT NULL,
  `amount`         DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `balance`        DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `status`         ENUM('partial','full') NOT NULL DEFAULT 'partial',
  `payment_date`   DATETIME     NOT NULL,
  `payment_method` VARCHAR(40)  NOT NULL DEFAULT 'Cash',
  `reference_no`   VARCHAR(60)  NOT NULL DEFAULT '',
  `verified`       TINYINT(1)   NOT NULL DEFAULT 0,
  `received_by`    VARCHAR(80)  NOT NULL DEFAULT '',
  `notes`          VARCHAR(255) NOT NULL DEFAULT '',
  `payment_state`  ENUM('pending','verified','failed') NOT NULL DEFAULT 'verified',
  `gateway`        VARCHAR(40)  NOT NULL DEFAULT '',
  `gateway_ref`    VARCHAR(120) NOT NULL DEFAULT '',
  `proof_path`     VARCHAR(255) NOT NULL DEFAULT '',
  PRIMARY KEY (`id`),
  KEY `idx_pay_res` (`reservation_id`),
  KEY `idx_pay_state` (`payment_state`),
  KEY `idx_pay_ref` (`reference_no`),
  KEY `idx_pay_date` (`payment_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `overstay_charges` (
  `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `reservation_id` INT UNSIGNED NOT NULL,
  `extra_days`     INT UNSIGNED NOT NULL DEFAULT 1,
  `charge_amount`  DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `created_at`     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_over_res` (`reservation_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `system_settings` (
  `setting_name`  VARCHAR(80) NOT NULL,
  `setting_value` TEXT        NULL,
  `updated_at`    TIMESTAMP   NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`setting_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `hotel_images` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title`      VARCHAR(120) NOT NULL DEFAULT '',
  `category`   ENUM('exterior','lobby','pool','restaurant','facilities','other') NOT NULL DEFAULT 'exterior',
  `image_path` VARCHAR(255) NOT NULL DEFAULT '',
  `sort_order` INT NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `room_images` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `room_id`    INT UNSIGNED NOT NULL,
  `image_path` VARCHAR(255) NOT NULL DEFAULT '',
  `caption`    VARCHAR(120) NOT NULL DEFAULT '',
  `sort_order` INT NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_rimg_room` (`room_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `hotel_history` (
  `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title`        VARCHAR(150) NOT NULL DEFAULT '',
  `body`         TEXT NULL,
  `image_path`   VARCHAR(255) NOT NULL DEFAULT '',
  `year_label`   VARCHAR(40)  NOT NULL DEFAULT '',
  `is_published` TINYINT(1)   NOT NULL DEFAULT 1,
  `sort_order`   INT NOT NULL DEFAULT 0,
  `created_at`   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_hh_pub` (`is_published`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `remember_tokens` (
  `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`        INT UNSIGNED NOT NULL,
  `selector`       VARCHAR(32) NOT NULL,
  `validator_hash` VARCHAR(64) NOT NULL,
  `portal`         VARCHAR(12) NOT NULL DEFAULT 'guest',
  `expires_at`     DATETIME    NOT NULL,
  `created_at`     TIMESTAMP   NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_remember_selector` (`selector`),
  KEY `idx_remember_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `staff_activity` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`    INT UNSIGNED NULL,
  `username`   VARCHAR(50) NOT NULL DEFAULT '',
  `action`     VARCHAR(80) NOT NULL DEFAULT '',
  `details`    VARCHAR(255) NOT NULL DEFAULT '',
  `ip_address` VARCHAR(45) NOT NULL DEFAULT '',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_act_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `password_resets` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`    INT UNSIGNED NOT NULL,
  `token`      VARCHAR(64) NOT NULL,
  `expires_at` DATETIME NOT NULL,
  `used`       TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_pr_token` (`token`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `users`
 (`first_name`,`last_name`,`username`,`email`,`password`,`role`,`age`,`phone`,`status`,`password_changed_at`)
VALUES
 ('Bella','Vista','superadmin','superadmin@bellavista.com','$2y$10$2ndYCb7spkMmLBenL7aeDui772Ke68mHZefVJqv0S4G/yHxF1kKhq','superadmin',NULL,'0917 000 0000','active',NOW()),
 ('Reception','Desk','receptionist','reception@bellavista.com','$2y$10$FTco6WmIHMpYFniv5jqPWuPqknfGjtrpepwaO7oL8VWLUlhmywtBC','receptionist',NULL,'0917 000 0001','active',NOW()),
 ('Nicole','Gonzales','guest','guest@example.com','$2y$10$AaOq3Qg6mLio28tlGPYYDeRh1Jor.lETUDWBZFj7mlqL2puVMuwhK','guest',24,'0917 000 0002','active',NOW());

INSERT INTO `system_settings` (`setting_name`,`setting_value`) VALUES
 ('hotel_name','Bella Vista Hotel & Events Place'),
 ('hotel_tagline','Where every stay feels like home'),
 ('hotel_description','Bella Vista Hotel & Events Place is a boutique hotel and events venue offering comfortable rooms, a swimming pool, a garden restaurant, and flexible event spaces for weddings, debuts, and corporate gatherings.'),
 ('hotel_contact','(02) 8123 4567 / 0917 123 4567'),
 ('hotel_email','reservations@bellavista.com'),
 ('hotel_address','123 Ridgeview Avenue, Antipolo City, Rizal, Philippines'),
 ('hotel_logo',''),
 ('gcash_qr',''),
 ('gcash_name',''),
 ('gcash_number',''),
 ('gcash_instructions','Open your GCash app, scan the QR, send the exact amount, then type the reference number from your GCash receipt.'),
 ('minimum_age','18'),
 ('check_in_time','2:00 PM'),
 ('check_out_time','12:00 NN'),
 ('max_guests_per_room','6'),
 ('payment_deadline_days','2'),
 ('partial_payment_percent','30'),
 ('password_expiry_days','90'),
 ('password_warning_days','7'),
 ('cancellation_policy','Cancellations made 3 days or more before check-in are refundable in full. Cancellations within 3 days forfeit the initial payment. No-shows are charged the full first night.'),
 ('require_confirmation','1'),
 ('manager_pin_hash','583741'),
 ('terms_and_conditions','1. Guests must meet the minimum age set by the hotel before a reservation can be created.\n2. A reservation is only confirmed once the required initial payment has been received.\n3. Check-in is from 2:00 PM and check-out is until 12:00 NN. Late check-out may be charged.\n4. Any remaining balance must be settled before or upon check-in.\n5. Only the number of guests declared in the reservation may stay in the room.\n6. Smoking, pets, and cooking inside rooms are not allowed.\n7. Guests are responsible for any damage to hotel property.\n8. A valid identification card must be presented at check-in.\n9. Cancellations follow the hotel cancellation policy stated on this page.\n10. The hotel is not liable for valuables left unsecured inside the room.');

INSERT INTO `rooms`
 (`room_no`,`room_type`,`room_category`,`description`,`inclusions`,`pax`,`base_pax`,`extra_person_fee`,`price`,`status`)
VALUES
 ('Room A','Standard Room','standard','A warm corner room with a queen bed, garden view, and a private balcony.','Queen bed, air-conditioning, 43-inch smart TV, Wi-Fi, hot and cold shower, breakfast for 2, pool access',2,2,650.00,2500.00,'available'),
 ('Room B','Standard Room','standard','A bright second-floor room overlooking the pool deck.','Queen bed, air-conditioning, 43-inch smart TV, Wi-Fi, hot and cold shower, breakfast for 2, pool access',2,2,650.00,2500.00,'available'),
 ('Room C','Standard Room','standard','A cozy room for short stays with a double bed and city view.','Double bed, air-conditioning, 32-inch TV, Wi-Fi, hot and cold shower, breakfast for 2',2,2,500.00,1800.00,'available'),
 ('Room D','Standard Room','standard','A quiet room on the top floor with a work desk.','Double bed, air-conditioning, 32-inch TV, Wi-Fi, hot and cold shower, breakfast for 2',2,2,500.00,1800.00,'available'),
 ('FR1','Family Room','family','A spacious room with two queen beds and a sitting area.','2 queen beds, air-conditioning, 55-inch smart TV, Wi-Fi, bathtub, breakfast for 4, pool access',4,4,600.00,4200.00,'available'),
 ('FR2','Family Room','family','A corner room with a private living area and mountain-facing windows.','2 queen beds, air-conditioning, 55-inch smart TV, Wi-Fi, bathtub, breakfast for 4, pool access',4,4,600.00,4200.00,'available'),
 ('Hall 1','Event Hall','hall','A flexible function hall for weddings, debuts, and corporate events, up to 120 seated guests.','Tables and chairs, sound system, projector, stage, air-conditioning, parking, 4-hour use',120,60,150.00,15000.00,'available');

/* Only three categories exist: Standard Room, Family Room and Event Hall. */

INSERT INTO `hotel_history` (`title`,`body`,`year_label`,`is_published`,`sort_order`) VALUES
 ('A house on the ridge','Bella Vista began as a family rest house on the ridge above Antipolo, built for weekends away from the city. The first guests were friends and relatives who came for the view, the cool air, and long dinners on the terrace.','2016',1,1),
 ('The garden restaurant','What started as one long table under the trees became the garden restaurant. Herbs and vegetables grown on the property still reach the kitchen the same morning, and the menu follows what is in season.','2019',1,2),
 ('Room to celebrate','The events hall opened so weddings, debuts and company gatherings could happen without leaving the property. Rooms were added around it, one by one, each facing the mountain.','2023',1,3);

INSERT INTO `hotel_images` (`title`,`category`,`image_path`,`sort_order`) VALUES
 ('Hotel Exterior','exterior','',1),
 ('Lobby','lobby','',2),
 ('Swimming Pool','pool','',3),
 ('Garden Restaurant','restaurant','',4),
 ('Facilities','facilities','',5),
 ('Events Venue','other','',6);

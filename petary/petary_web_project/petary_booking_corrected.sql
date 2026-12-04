-- PeTARY Discussion Room Booking System
-- Corrected seven-entity relational schema, clean install (MySQL 8.0.16+)
-- IMPORTANT: Use on a NEW/EMPTY database. It does not migrate existing records.
-- No plaintext credentials, real student records, or unsafe demo logins are included.
-- Based on the uploaded seven-entity ERD and petary_booking.sql.
-- Keep PHP code consistent with the exact table/column names below.

CREATE DATABASE IF NOT EXISTS `petary_booking`
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `petary_booking`;

-- Fail instead of silently overlooking accidental repeated imports.
-- Tables are created in parent-before-child order.

CREATE TABLE `role` (
  `role_id` INT NOT NULL AUTO_INCREMENT,
  `role_name` VARCHAR(30) NOT NULL,
  `description` VARCHAR(150) NULL,
  PRIMARY KEY (`role_id`),
  CONSTRAINT `uq_role_name` UNIQUE (`role_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `user` (
  `user_id` INT NOT NULL AUTO_INCREMENT,
  `role_id` INT NOT NULL,
  `student_id` VARCHAR(20) NULL,
  `full_name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(100) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `account_status` ENUM('Active','Inactive') NOT NULL DEFAULT 'Active',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`),
  CONSTRAINT `uq_user_email` UNIQUE (`email`),
  CONSTRAINT `uq_user_student_id` UNIQUE (`student_id`),
  KEY `idx_user_role` (`role_id`),
  CONSTRAINT `fk_user_role` FOREIGN KEY (`role_id`)
    REFERENCES `role` (`role_id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `room` (
  `room_id` INT NOT NULL AUTO_INCREMENT,
  `room_name` VARCHAR(50) NOT NULL,
  `location` VARCHAR(100) NOT NULL,
  `capacity` INT NOT NULL,
  `description` TEXT NULL,
  `room_status` ENUM('Active','Inactive') NOT NULL DEFAULT 'Active',
  PRIMARY KEY (`room_id`),
  CONSTRAINT `uq_room_name` UNIQUE (`room_name`),
  CONSTRAINT `chk_room_positive_capacity` CHECK (`capacity` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `booking` (
  `booking_id` INT NOT NULL AUTO_INCREMENT,
  `user_id` INT NOT NULL,
  `room_id` INT NOT NULL,
  `booking_date` DATE NOT NULL,
  `start_time` TIME NOT NULL,
  `end_time` TIME NOT NULL,
  `booking_status` ENUM('Pending','Approved','Rejected','Cancelled') NOT NULL DEFAULT 'Pending',
  `booking_purpose` VARCHAR(200) NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`booking_id`),
  KEY `idx_booking_user` (`user_id`),
  KEY `idx_booking_conflicts` (`room_id`, `booking_date`, `booking_status`, `start_time`, `end_time`),
  CONSTRAINT `chk_booking_times` CHECK (`start_time` < `end_time`),
  CONSTRAINT `fk_booking_user` FOREIGN KEY (`user_id`)
    REFERENCES `user` (`user_id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_booking_room` FOREIGN KEY (`room_id`)
    REFERENCES `room` (`room_id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- This table records blocked/unavailable periods; free slots are computed.
CREATE TABLE `room_availability` (
  `availability_id` INT NOT NULL AUTO_INCREMENT,
  `room_id` INT NOT NULL,
  `availability_date` DATE NOT NULL,
  `start_time` TIME NOT NULL,
  `end_time` TIME NOT NULL,
  `availability_status` ENUM('Blocked','Closed') NOT NULL,
  `reason` VARCHAR(150) NULL,
  PRIMARY KEY (`availability_id`),
  KEY `idx_room_availability_lookup` (`room_id`, `availability_date`, `start_time`, `end_time`),
  CONSTRAINT `chk_availability_times` CHECK (`start_time` < `end_time`),
  CONSTRAINT `fk_availability_room` FOREIGN KEY (`room_id`)
    REFERENCES `room` (`room_id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `booking_log` (
  `log_id` INT NOT NULL AUTO_INCREMENT,
  `booking_id` INT NOT NULL,
  `changed_by` INT NOT NULL,
  `action` VARCHAR(50) NOT NULL,
  `previous_status` VARCHAR(20) NULL,
  `new_status` VARCHAR(20) NULL,
  `changed_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`log_id`),
  KEY `idx_booking_log_history` (`booking_id`, `changed_at`),
  KEY `idx_booking_log_actor` (`changed_by`),
  CONSTRAINT `fk_log_booking` FOREIGN KEY (`booking_id`)
    REFERENCES `booking` (`booking_id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_log_actor` FOREIGN KEY (`changed_by`)
    REFERENCES `user` (`user_id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `notification` (
  `notification_id` INT NOT NULL AUTO_INCREMENT,
  `booking_id` INT NULL,
  `user_id` INT NOT NULL,
  `notification_message` TEXT NOT NULL,
  `notification_type` VARCHAR(30) NOT NULL,
  `is_read` BOOLEAN NOT NULL DEFAULT FALSE,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`notification_id`),
  KEY `idx_notification_inbox` (`user_id`, `is_read`, `created_at`),
  KEY `idx_notification_booking` (`booking_id`),
  CONSTRAINT `fk_notification_booking` FOREIGN KEY (`booking_id`)
    REFERENCES `booking` (`booking_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_notification_user` FOREIGN KEY (`user_id`)
    REFERENCES `user` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Non-sensitive reference/example data. Room names and details are placeholders,
-- not verified official PeTARY room records.
INSERT INTO `role` (`role_id`, `role_name`, `description`) VALUES
  (1, 'Student', 'Can request and manage own discussion-room bookings'),
  (2, 'Admin', 'Can manage rooms, availability and booking decisions');

INSERT INTO `room` (`room_id`, `room_name`, `location`, `capacity`, `description`, `room_status`) VALUES
  (1, 'Discussion Room 1', 'Level 1, PeTARY', 6, 'Whiteboard and power sockets', 'Active'),
  (2, 'Discussion Room 2', 'Level 1, PeTARY', 8, 'Smart TV and HDMI cable', 'Active'),
  (3, 'Discussion Room 3', 'Level 2, PeTARY', 10, 'Large group room with projector', 'Active');

-- No USER, BOOKING, BOOKING_LOG, ROOM_AVAILABILITY or NOTIFICATION seed records.
-- Create Student/Admin test accounts via your PHP registration/administration flow,
-- using password_hash(PASSWORD_BCRYPT/ARGON2ID), prepared statements and RBAC.
-- Do not insert plaintext passwords in password_hash, even for testing.

-- Important backend obligations NOT guaranteed by this schema:
-- 1. Validate booking dates, permitted hours, student role and room Active state.
-- 2. Prevent overlap for Pending/Approved bookings with a transaction and
--    a per-room lock (e.g. SELECT room_id FROM room WHERE room_id=? FOR UPDATE)
--    BEFORE querying/inserting bookings, or use equivalent serialization.
-- 3. For a new interval [new_start,new_end), reject conflicting existing rows:
--    existing.start_time < new_end AND existing.end_time > new_start.
--    Apply this to booking and room_availability for the selected date.
-- 4. Ensure only authorized users can create/update/delete their own records;
--    admin endpoints require server-side RBAC checks.
-- 5. Use password_verify(), regenerate session IDs on login, and parameterize SQL.
-- 6. Record status changes in booking_log; deliver notifications as needed.
-- 7. CHECK constraints are enforced only in MySQL >=8.0.16. Old MySQL 5.1
--    from the uploaded dump is unsupported and cannot enforce this design.

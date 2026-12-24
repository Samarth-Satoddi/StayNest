-- =====================================================================
-- Non-Destructive Migration 001: HostelHub -> StayNest Enhancements
-- Safe to run on an existing copy of hostelhub_db migrated to staynest_db
-- =====================================================================

USE `staynest_db`;

-- Extend users table safely
ALTER TABLE `users`
  ADD COLUMN IF NOT EXISTS `phone` VARCHAR(20) DEFAULT NULL AFTER `role`,
  ADD COLUMN IF NOT EXISTS `avatar_path` VARCHAR(255) DEFAULT NULL AFTER `phone`,
  ADD COLUMN IF NOT EXISTS `is_active` TINYINT(1) NOT NULL DEFAULT 1 AFTER `avatar_path`,
  ADD COLUMN IF NOT EXISTS `last_login_at` TIMESTAMP NULL DEFAULT NULL AFTER `is_active`,
  ADD COLUMN IF NOT EXISTS `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER `created_at`;

-- Extend student_profiles table safely
ALTER TABLE `student_profiles`
  ADD COLUMN IF NOT EXISTS `emergency_contact_name` VARCHAR(100) DEFAULT '' AFTER `mobile`,
  ADD COLUMN IF NOT EXISTS `emergency_contact_phone` VARCHAR(15) DEFAULT '' AFTER `emergency_contact_name`,
  ADD COLUMN IF NOT EXISTS `blood_group` VARCHAR(10) DEFAULT '' AFTER `emergency_contact_phone`,
  ADD COLUMN IF NOT EXISTS `academic_year` VARCHAR(20) DEFAULT '1st Year' AFTER `course`,
  ADD COLUMN IF NOT EXISTS `checkin_status` ENUM('Not Checked In', 'Checked In', 'Checked Out') NOT NULL DEFAULT 'Not Checked In' AFTER `academic_details`,
  ADD COLUMN IF NOT EXISTS `last_checkin_at` DATETIME NULL DEFAULT NULL AFTER `checkin_status`,
  ADD COLUMN IF NOT EXISTS `last_checkout_at` DATETIME NULL DEFAULT NULL AFTER `last_checkin_at`,
  ADD COLUMN IF NOT EXISTS `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP AFTER `last_checkout_at`;

-- Extend hostel_rooms table safely
ALTER TABLE `hostel_rooms`
  ADD COLUMN IF NOT EXISTS `floor_no` TINYINT NOT NULL DEFAULT 1 AFTER `block_name`,
  ADD COLUMN IF NOT EXISTS `amenities` VARCHAR(255) DEFAULT 'Study Desk, Wardrobe, Ceiling Fan, High-Speed Wi-Fi' AFTER `hostel_fee`,
  ADD COLUMN IF NOT EXISTS `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP AFTER `status`,
  ADD COLUMN IF NOT EXISTS `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER `created_at`;

-- Extend hostel_applications table safely
ALTER TABLE `hostel_applications`
  ADD COLUMN IF NOT EXISTS `preferred_block` VARCHAR(50) DEFAULT NULL AFTER `preferred_room_type`,
  ADD COLUMN IF NOT EXISTS `bed_number` TINYINT NULL DEFAULT NULL AFTER `room_id`,
  ADD COLUMN IF NOT EXISTS `remarks` TEXT NULL AFTER `application_date`,
  ADD COLUMN IF NOT EXISTS `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER `created_at`;

-- Extend fee_payments table safely
ALTER TABLE `fee_payments`
  ADD COLUMN IF NOT EXISTS `transaction_ref` VARCHAR(60) DEFAULT NULL AFTER `payment_method`,
  ADD COLUMN IF NOT EXISTS `notes` VARCHAR(255) DEFAULT NULL AFTER `transaction_ref`,
  ADD COLUMN IF NOT EXISTS `due_date` DATE NULL DEFAULT NULL AFTER `notes`,
  ADD COLUMN IF NOT EXISTS `verified_by` INT NULL DEFAULT NULL AFTER `due_date`,
  ADD COLUMN IF NOT EXISTS `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP AFTER `status`,
  ADD COLUMN IF NOT EXISTS `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER `created_at`;

-- Extend leave_applications table safely
ALTER TABLE `leave_applications`
  ADD COLUMN IF NOT EXISTS `destination` VARCHAR(150) DEFAULT '' AFTER `end_date`,
  ADD COLUMN IF NOT EXISTS `emergency_phone` VARCHAR(15) DEFAULT '' AFTER `destination`,
  ADD COLUMN IF NOT EXISTS `gate_pass_code` VARCHAR(32) NULL DEFAULT NULL AFTER `status`,
  ADD COLUMN IF NOT EXISTS `gate_pass_expires_at` DATETIME NULL DEFAULT NULL AFTER `gate_pass_code`,
  ADD COLUMN IF NOT EXISTS `reviewed_by` INT NULL DEFAULT NULL AFTER `gate_pass_expires_at`,
  ADD COLUMN IF NOT EXISTS `review_note` VARCHAR(255) DEFAULT NULL AFTER `reviewed_by`,
  ADD COLUMN IF NOT EXISTS `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER `created_at`;

-- Extend room_requests table safely
ALTER TABLE `room_requests`
  ADD COLUMN IF NOT EXISTS `reviewed_by` INT NULL DEFAULT NULL AFTER `status`,
  ADD COLUMN IF NOT EXISTS `review_note` VARCHAR(255) DEFAULT NULL AFTER `reviewed_by`,
  ADD COLUMN IF NOT EXISTS `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER `created_at`;

-- Note: For all new tables (complaints, mess_menu, mess_ratings, visitors, attendance,
-- announcements, notifications, lost_found_items, lost_found_claims, activity_logs,
-- password_resets, login_attempts), execute database/staynest_db.sql which uses CREATE TABLE IF NOT EXISTS.

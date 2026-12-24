-- =====================================================================
-- StayNest: Smart Hostel and Student Management System
-- Complete MySQL Database Schema (staynest_db)
-- Character Set: utf8mb4 / InnoDB
-- =====================================================================

CREATE DATABASE IF NOT EXISTS `staynest_db`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `staynest_db`;

-- 1. Users Table
CREATE TABLE IF NOT EXISTS `users` (
  `user_id` INT NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(120) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('student', 'warden', 'admin') NOT NULL DEFAULT 'student',
  `phone` VARCHAR(20) DEFAULT NULL,
  `avatar_path` VARCHAR(255) DEFAULT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `last_login_at` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_role` (`role`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Password Resets Table
CREATE TABLE IF NOT EXISTS `password_resets` (
  `reset_id` INT NOT NULL AUTO_INCREMENT,
  `user_id` INT NOT NULL,
  `token_hash` CHAR(64) NOT NULL,
  `expires_at` DATETIME NOT NULL,
  `used_at` DATETIME NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`reset_id`),
  UNIQUE KEY `uq_pw_reset_token` (`token_hash`),
  KEY `idx_pw_reset_user` (`user_id`),
  CONSTRAINT `fk_pw_reset_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Login Attempts Table (Rate Limiting)
CREATE TABLE IF NOT EXISTS `login_attempts` (
  `attempt_id` INT NOT NULL AUTO_INCREMENT,
  `email` VARCHAR(120) NOT NULL,
  `ip_address` VARCHAR(45) NOT NULL,
  `succeeded` TINYINT(1) NOT NULL DEFAULT 0,
  `attempted_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`attempt_id`),
  KEY `idx_login_attempts_lookup` (`email`, `ip_address`, `attempted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Student Profiles Table
CREATE TABLE IF NOT EXISTS `student_profiles` (
  `profile_id` INT NOT NULL AUTO_INCREMENT,
  `user_id` INT NOT NULL,
  `register_no` VARCHAR(30) NOT NULL,
  `full_name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(120) NOT NULL,
  `mobile` VARCHAR(15) DEFAULT '',
  `emergency_contact_name` VARCHAR(100) DEFAULT '',
  `emergency_contact_phone` VARCHAR(15) DEFAULT '',
  `blood_group` VARCHAR(10) DEFAULT '',
  `address` TEXT NULL,
  `course` VARCHAR(100) DEFAULT '',
  `academic_year` VARCHAR(20) DEFAULT '1st Year',
  `academic_details` TEXT NULL,
  `checkin_status` ENUM('Not Checked In', 'Checked In', 'Checked Out') NOT NULL DEFAULT 'Not Checked In',
  `last_checkin_at` DATETIME NULL DEFAULT NULL,
  `last_checkout_at` DATETIME NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`profile_id`),
  UNIQUE KEY `uq_profiles_user` (`user_id`),
  UNIQUE KEY `uq_profiles_reg_no` (`register_no`),
  KEY `idx_profiles_course` (`course`),
  CONSTRAINT `fk_profiles_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Admissions Table
CREATE TABLE IF NOT EXISTS `admissions` (
  `admission_id` INT NOT NULL AUTO_INCREMENT,
  `user_id` INT NOT NULL,
  `application_no` VARCHAR(30) NOT NULL,
  `dob` DATE NOT NULL,
  `gender` VARCHAR(20) NOT NULL,
  `mobile` VARCHAR(15) NOT NULL,
  `address` TEXT NOT NULL,
  `qualifying_exam` VARCHAR(100) NOT NULL,
  `percentage_cgpa` DECIMAL(5,2) NOT NULL,
  `course` VARCHAR(100) NOT NULL,
  `study_mode` VARCHAR(30) NOT NULL,
  `total_course_fee` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `remarks` TEXT NULL,
  `status` ENUM('Pending', 'Approved', 'Rejected') NOT NULL DEFAULT 'Pending',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`admission_id`),
  UNIQUE KEY `uq_admissions_app_no` (`application_no`),
  KEY `idx_admissions_user` (`user_id`),
  KEY `idx_admissions_status` (`status`),
  CONSTRAINT `fk_admissions_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Hostel Rooms Table (Enhanced with floor_no & amenities)
CREATE TABLE IF NOT EXISTS `hostel_rooms` (
  `room_id` INT NOT NULL AUTO_INCREMENT,
  `room_number` VARCHAR(20) NOT NULL,
  `block_name` VARCHAR(50) NOT NULL,
  `floor_no` TINYINT NOT NULL DEFAULT 1,
  `room_type` VARCHAR(30) NOT NULL,
  `capacity` INT NOT NULL,
  `occupied_beds` INT NOT NULL DEFAULT 0,
  `hostel_fee` DECIMAL(10,2) NOT NULL,
  `amenities` VARCHAR(255) DEFAULT 'Study Desk, Wardrobe, Ceiling Fan, High-Speed Wi-Fi',
  `status` ENUM('Available', 'Full', 'Maintenance') NOT NULL DEFAULT 'Available',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`room_id`),
  UNIQUE KEY `uq_rooms_number` (`room_number`),
  KEY `idx_rooms_block_floor` (`block_name`, `floor_no`),
  KEY `idx_rooms_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Hostel Applications Table (Enhanced with bed_number)
CREATE TABLE IF NOT EXISTS `hostel_applications` (
  `hostel_app_id` INT NOT NULL AUTO_INCREMENT,
  `user_id` INT NOT NULL,
  `application_no` VARCHAR(30) NOT NULL,
  `preferred_room_type` VARCHAR(30) NOT NULL,
  `preferred_block` VARCHAR(50) DEFAULT NULL,
  `room_id` INT NULL DEFAULT NULL,
  `bed_number` TINYINT NULL DEFAULT NULL,
  `application_date` DATE NOT NULL,
  `remarks` TEXT NULL,
  `status` ENUM('Pending', 'Approved', 'Rejected') NOT NULL DEFAULT 'Pending',
  `hostel_fee` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`hostel_app_id`),
  UNIQUE KEY `uq_hostel_apps_no` (`application_no`),
  UNIQUE KEY `uq_room_bed` (`room_id`, `bed_number`),
  KEY `idx_hostel_apps_user` (`user_id`),
  KEY `idx_hostel_apps_status` (`status`),
  CONSTRAINT `fk_hostel_apps_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_hostel_apps_room` FOREIGN KEY (`room_id`) REFERENCES `hostel_rooms` (`room_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Fee Payments Table (Enhanced with due_date, reference, notes, verified_by)
CREATE TABLE IF NOT EXISTS `fee_payments` (
  `payment_id` INT NOT NULL AUTO_INCREMENT,
  `user_id` INT NOT NULL,
  `receipt_no` VARCHAR(30) NOT NULL,
  `fee_type` VARCHAR(30) NOT NULL,
  `amount` DECIMAL(10,2) NOT NULL,
  `payment_method` VARCHAR(30) NOT NULL,
  `transaction_ref` VARCHAR(60) DEFAULT NULL,
  `notes` VARCHAR(255) DEFAULT NULL,
  `due_date` DATE NULL DEFAULT NULL,
  `verified_by` INT NULL DEFAULT NULL,
  `payment_date` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `status` ENUM('Pending Verification', 'Success', 'Failed') NOT NULL DEFAULT 'Success',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`payment_id`),
  UNIQUE KEY `uq_payments_receipt` (`receipt_no`),
  KEY `idx_payments_user` (`user_id`),
  KEY `idx_payments_date` (`payment_date`),
  KEY `idx_payments_status` (`status`),
  CONSTRAINT `fk_payments_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_payments_verifier` FOREIGN KEY (`verified_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. Leave Applications & Digital Gate Pass Table
CREATE TABLE IF NOT EXISTS `leave_applications` (
  `leave_id` INT NOT NULL AUTO_INCREMENT,
  `user_id` INT NOT NULL,
  `leave_ref_no` VARCHAR(30) NOT NULL,
  `register_no` VARCHAR(30) NOT NULL,
  `leave_type` VARCHAR(50) NOT NULL,
  `start_date` DATE NOT NULL,
  `end_date` DATE NOT NULL,
  `destination` VARCHAR(150) DEFAULT '',
  `emergency_phone` VARCHAR(15) DEFAULT '',
  `reason` TEXT NOT NULL,
  `status` ENUM('Pending', 'Approved', 'Rejected') NOT NULL DEFAULT 'Pending',
  `gate_pass_code` VARCHAR(32) NULL DEFAULT NULL,
  `gate_pass_expires_at` DATETIME NULL DEFAULT NULL,
  `reviewed_by` INT NULL DEFAULT NULL,
  `review_note` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`leave_id`),
  UNIQUE KEY `uq_leave_ref` (`leave_ref_no`),
  UNIQUE KEY `uq_gate_pass_code` (`gate_pass_code`),
  KEY `idx_leave_user` (`user_id`),
  KEY `idx_leave_status` (`status`),
  CONSTRAINT `fk_leave_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_leave_reviewer` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. Room Change Requests Table
CREATE TABLE IF NOT EXISTS `room_requests` (
  `request_id` INT NOT NULL AUTO_INCREMENT,
  `user_id` INT NOT NULL,
  `current_room_id` INT NOT NULL,
  `requested_room_id` INT NULL DEFAULT NULL,
  `request_ref_no` VARCHAR(30) NOT NULL,
  `reason` TEXT NOT NULL,
  `status` ENUM('Pending', 'Approved', 'Rejected') NOT NULL DEFAULT 'Pending',
  `reviewed_by` INT NULL DEFAULT NULL,
  `review_note` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`request_id`),
  UNIQUE KEY `uq_room_req_ref` (`request_ref_no`),
  KEY `idx_room_req_user` (`user_id`),
  KEY `idx_room_req_curr` (`current_room_id`),
  KEY `idx_room_req_target` (`requested_room_id`),
  CONSTRAINT `fk_room_req_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_room_req_curr` FOREIGN KEY (`current_room_id`) REFERENCES `hostel_rooms` (`room_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_room_req_target` FOREIGN KEY (`requested_room_id`) REFERENCES `hostel_rooms` (`room_id`) ON DELETE SET NULL,
  CONSTRAINT `fk_room_req_reviewer` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 11. Complaints Management Table (NEW)
CREATE TABLE IF NOT EXISTS `complaints` (
  `complaint_id` INT NOT NULL AUTO_INCREMENT,
  `tracking_no` VARCHAR(30) NOT NULL,
  `user_id` INT NOT NULL,
  `room_number` VARCHAR(20) DEFAULT NULL,
  `category` ENUM('Electrical', 'Water', 'Cleaning', 'Internet', 'Furniture', 'Security', 'Other') NOT NULL,
  `priority` ENUM('Low', 'Medium', 'High', 'Urgent') NOT NULL DEFAULT 'Medium',
  `subject` VARCHAR(150) NOT NULL,
  `description` TEXT NOT NULL,
  `attachment_path` VARCHAR(255) DEFAULT NULL,
  `status` ENUM('Pending', 'In Progress', 'Resolved') NOT NULL DEFAULT 'Pending',
  `admin_response` TEXT NULL,
  `resolved_by` INT NULL DEFAULT NULL,
  `resolved_at` DATETIME NULL DEFAULT NULL,
  `student_rating` TINYINT NULL DEFAULT NULL,
  `student_feedback` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`complaint_id`),
  UNIQUE KEY `uq_complaints_tracking` (`tracking_no`),
  KEY `idx_complaints_user` (`user_id`),
  KEY `idx_complaints_status` (`status`),
  KEY `idx_complaints_priority` (`priority`),
  CONSTRAINT `fk_complaints_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_complaints_resolver` FOREIGN KEY (`resolved_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 12. Hostel Mess Menu Table (NEW)
CREATE TABLE IF NOT EXISTS `mess_menu` (
  `menu_id` INT NOT NULL AUTO_INCREMENT,
  `day_of_week` ENUM('Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday') NOT NULL,
  `meal_type` ENUM('Breakfast', 'Lunch', 'Snacks', 'Dinner') NOT NULL,
  `menu_items` VARCHAR(255) NOT NULL,
  `serving_time` VARCHAR(40) NOT NULL,
  `calories_info` VARCHAR(50) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`menu_id`),
  UNIQUE KEY `uq_mess_day_meal` (`day_of_week`, `meal_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 13. Mess Meal Ratings & Feedback Table (NEW)
CREATE TABLE IF NOT EXISTS `mess_ratings` (
  `rating_id` INT NOT NULL AUTO_INCREMENT,
  `menu_id` INT NOT NULL,
  `user_id` INT NOT NULL,
  `rating` TINYINT NOT NULL,
  `feedback` VARCHAR(255) DEFAULT NULL,
  `rating_date` DATE NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`rating_id`),
  UNIQUE KEY `uq_mess_rating_once` (`menu_id`, `user_id`, `rating_date`),
  KEY `idx_mess_rating_menu` (`menu_id`),
  CONSTRAINT `fk_mess_rating_menu` FOREIGN KEY (`menu_id`) REFERENCES `mess_menu` (`menu_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_mess_rating_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 14. Visitor Management Table (NEW)
CREATE TABLE IF NOT EXISTS `visitors` (
  `visitor_id` INT NOT NULL AUTO_INCREMENT,
  `visitor_name` VARCHAR(100) NOT NULL,
  `visitor_phone` VARCHAR(15) NOT NULL,
  `id_proof_type` VARCHAR(40) DEFAULT 'Government ID',
  `student_user_id` INT NOT NULL,
  `relationship` VARCHAR(50) NOT NULL,
  `purpose` VARCHAR(255) DEFAULT NULL,
  `entry_time` DATETIME NOT NULL,
  `exit_time` DATETIME NULL DEFAULT NULL,
  `approval_status` ENUM('Pending', 'Approved', 'Rejected', 'Checked Out') NOT NULL DEFAULT 'Approved',
  `approved_by` INT NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`visitor_id`),
  KEY `idx_visitors_student` (`student_user_id`),
  KEY `idx_visitors_status` (`approval_status`),
  KEY `idx_visitors_entry` (`entry_time`),
  CONSTRAINT `fk_visitors_student` FOREIGN KEY (`student_user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_visitors_approver` FOREIGN KEY (`approved_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 15. Daily Attendance Table (NEW)
CREATE TABLE IF NOT EXISTS `attendance` (
  `attendance_id` INT NOT NULL AUTO_INCREMENT,
  `user_id` INT NOT NULL,
  `attendance_date` DATE NOT NULL,
  `status` ENUM('Present', 'Absent', 'On Leave') NOT NULL DEFAULT 'Present',
  `remarks` VARCHAR(150) DEFAULT NULL,
  `marked_by` INT NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`attendance_id`),
  UNIQUE KEY `uq_attendance_user_date` (`user_id`, `attendance_date`),
  KEY `idx_attendance_date` (`attendance_date`),
  CONSTRAINT `fk_attendance_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_attendance_marker` FOREIGN KEY (`marked_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 16. Announcements Table (NEW)
CREATE TABLE IF NOT EXISTS `announcements` (
  `announcement_id` INT NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(150) NOT NULL,
  `content` TEXT NOT NULL,
  `category` ENUM('General', 'Urgent', 'Maintenance', 'Event', 'Mess') NOT NULL DEFAULT 'General',
  `audience` ENUM('All', 'Students', 'Wardens') NOT NULL DEFAULT 'All',
  `created_by` INT NOT NULL,
  `is_pinned` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`announcement_id`),
  KEY `idx_announcements_audience` (`audience`),
  CONSTRAINT `fk_announcements_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 17. Notifications Table (NEW)
CREATE TABLE IF NOT EXISTS `notifications` (
  `notification_id` INT NOT NULL AUTO_INCREMENT,
  `user_id` INT NOT NULL,
  `title` VARCHAR(150) NOT NULL,
  `message` VARCHAR(255) NOT NULL,
  `type` ENUM('info', 'success', 'warning', 'danger') NOT NULL DEFAULT 'info',
  `link` VARCHAR(255) DEFAULT NULL,
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`notification_id`),
  KEY `idx_notifications_user_read` (`user_id`, `is_read`),
  CONSTRAINT `fk_notifications_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 18. Lost and Found Items Table (NEW)
CREATE TABLE IF NOT EXISTS `lost_found_items` (
  `item_id` INT NOT NULL AUTO_INCREMENT,
  `item_ref_no` VARCHAR(30) NOT NULL,
  `reported_by` INT NOT NULL,
  `item_type` ENUM('Lost', 'Found') NOT NULL,
  `title` VARCHAR(120) NOT NULL,
  `category` VARCHAR(50) NOT NULL DEFAULT 'Electronics',
  `description` TEXT NOT NULL,
  `location` VARCHAR(150) NOT NULL,
  `item_date` DATE NOT NULL,
  `image_path` VARCHAR(255) DEFAULT NULL,
  `status` ENUM('Open', 'Claim Pending', 'Returned') NOT NULL DEFAULT 'Open',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`item_id`),
  UNIQUE KEY `uq_lost_found_ref` (`item_ref_no`),
  KEY `idx_lost_found_type_status` (`item_type`, `status`),
  CONSTRAINT `fk_lost_found_reporter` FOREIGN KEY (`reported_by`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 19. Lost and Found Claims Table (NEW)
CREATE TABLE IF NOT EXISTS `lost_found_claims` (
  `claim_id` INT NOT NULL AUTO_INCREMENT,
  `item_id` INT NOT NULL,
  `claimant_user_id` INT NOT NULL,
  `proof_details` TEXT NOT NULL,
  `status` ENUM('Pending', 'Approved', 'Rejected') NOT NULL DEFAULT 'Pending',
  `verified_by` INT NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`claim_id`),
  UNIQUE KEY `uq_lf_claim_once` (`item_id`, `claimant_user_id`),
  CONSTRAINT `fk_lf_claim_item` FOREIGN KEY (`item_id`) REFERENCES `lost_found_items` (`item_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_lf_claim_user` FOREIGN KEY (`claimant_user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_lf_claim_verifier` FOREIGN KEY (`verified_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 20. Activity Logs Table (NEW)
CREATE TABLE IF NOT EXISTS `activity_logs` (
  `log_id` INT NOT NULL AUTO_INCREMENT,
  `user_id` INT NULL DEFAULT NULL,
  `action` VARCHAR(100) NOT NULL,
  `details` VARCHAR(255) NOT NULL,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`log_id`),
  KEY `idx_activity_user` (`user_id`),
  KEY `idx_activity_created` (`created_at`),
  CONSTRAINT `fk_activity_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- Seed Data: Hostel Rooms (Buildings A, B, C across Floors 1-3)
-- =====================================================================
INSERT IGNORE INTO `hostel_rooms` (`room_number`, `block_name`, `floor_no`, `room_type`, `capacity`, `occupied_beds`, `hostel_fee`, `amenities`, `status`) VALUES
('A-101', 'Block A (Emerald Wing)', 1, 'Single', 1, 0, 45000.00, 'AC, Attached Bath, Study Desk, Wardrobe, High-Speed Wi-Fi', 'Available'),
('A-102', 'Block A (Emerald Wing)', 1, 'Single', 1, 0, 45000.00, 'AC, Attached Bath, Study Desk, Wardrobe, High-Speed Wi-Fi', 'Available'),
('A-103', 'Block A (Emerald Wing)', 1, 'Double', 2, 0, 32000.00, 'Balcony, Study Desks, Wardrobes, Ceiling Fan, Wi-Fi', 'Available'),
('A-201', 'Block A (Emerald Wing)', 2, 'Double', 2, 0, 32000.00, 'Attached Bath, Study Desks, Wardrobes, Wi-Fi', 'Available'),
('A-202', 'Block A (Emerald Wing)', 2, 'Double', 2, 0, 32000.00, 'Attached Bath, Study Desks, Wardrobes, Wi-Fi', 'Available'),
('A-203', 'Block A (Emerald Wing)', 2, 'Shared', 3, 0, 26000.00, 'Spacious Shared, Study Desks, Lockers, Wi-Fi', 'Available'),
('B-101', 'Block B (Central Wing)', 1, 'Double', 2, 0, 32000.00, 'Study Desks, Wardrobes, Ventilation, High-Speed Wi-Fi', 'Available'),
('B-102', 'Block B (Central Wing)', 1, 'Double', 2, 0, 32000.00, 'Study Desks, Wardrobes, Balcony, Wi-Fi', 'Available'),
('B-201', 'Block B (Central Wing)', 2, 'Shared', 4, 0, 22000.00, '4 Bunk/Twin Beds, Lockers, Study Table, Wi-Fi', 'Available'),
('B-202', 'Block B (Central Wing)', 2, 'Shared', 4, 0, 22000.00, '4 Beds, Lockers, Study Table, Ceiling Fans, Wi-Fi', 'Available'),
('C-101', 'Block C (Scholars Wing)', 1, 'Single', 1, 0, 48000.00, 'Quiet Zone, AC, Attached Bath, Bookshelf, Wi-Fi', 'Available'),
('C-102', 'Block C (Scholars Wing)', 1, 'Shared', 3, 0, 25000.00, 'Study Pods, Wardrobes, Reading Lamps, Wi-Fi', 'Available'),
('C-201', 'Block C (Scholars Wing)', 2, 'Double', 2, 0, 34000.00, 'Quiet Zone, Balcony, Attached Bath, Wi-Fi', 'Maintenance'),
('C-202', 'Block C (Scholars Wing)', 2, 'Single', 1, 0, 48000.00, 'AC, Private Balcony, Ergonomic Chair, Wi-Fi', 'Available');

-- =====================================================================
-- Seed Data: Weekly Mess Menu
-- =====================================================================
INSERT IGNORE INTO `mess_menu` (`day_of_week`, `meal_type`, `menu_items`, `serving_time`, `calories_info`) VALUES
('Monday', 'Breakfast', 'Idli, Sambar, Coconut Chutney, Poha, Tea / Coffee', '7:30 AM - 9:30 AM', '~420 kcal'),
('Monday', 'Lunch', 'Steamed Rice, Dal Tadka, Paneer Butter Masala, Phulka, Salad, Curd', '12:30 PM - 2:30 PM', '~680 kcal'),
('Monday', 'Snacks', 'Veg Samosa, Mint Chutney, Masala Chai', '4:30 PM - 6:00 PM', '~290 kcal'),
('Monday', 'Dinner', 'Jeera Rice, Mixed Veg Curry, Chana Masala, Chapati, Gulab Jamun', '7:30 PM - 9:30 PM', '~640 kcal'),
('Tuesday', 'Breakfast', 'Aloo Paratha, Curd, Pickle, Sprouts Salad, Tea / Coffee', '7:30 AM - 9:30 AM', '~460 kcal'),
('Tuesday', 'Lunch', 'Rice, Rajma Masala, Aloo Gobhi, Roti, Boondi Raita, Papad', '12:30 PM - 2:30 PM', '~650 kcal'),
('Tuesday', 'Snacks', 'Bhel Puri, Roasted Chana, Ginger Tea', '4:30 PM - 6:00 PM', '~240 kcal'),
('Tuesday', 'Dinner', 'Veg Pulao, Kadhai Paneer, Dal Fry, Roti, Kheer', '7:30 PM - 9:30 PM', '~670 kcal'),
('Wednesday', 'Breakfast', 'Masala Dosa, Sambar, Tomato Chutney, Boiled Eggs / Banana, Coffee', '7:30 AM - 9:30 AM', '~430 kcal'),
('Wednesday', 'Lunch', 'Steamed Rice, Sambar, Bhindi Fry, Dal Makhani, Chapati, Buttermilk', '12:30 PM - 2:30 PM', '~640 kcal'),
('Wednesday', 'Snacks', 'Veg Puff, Tomato Ketchup, Filter Coffee', '4:30 PM - 6:00 PM', '~310 kcal'),
('Wednesday', 'Dinner', 'Fried Rice, Veg Manchurian, Dal Tadka, Phulka, Ice Cream', '7:30 PM - 9:30 PM', '~690 kcal'),
('Thursday', 'Breakfast', 'Upma, Vada, Chutney, Bread Toast & Butter, Tea / Coffee', '7:30 AM - 9:30 AM', '~440 kcal'),
('Thursday', 'Lunch', 'Lemon Rice, Dal Palak, Dum Aloo, Roti, Cucumber Salad, Curd', '12:30 PM - 2:30 PM', '~620 kcal'),
('Thursday', 'Snacks', 'Sweet Corn Chaat, Biscuits, Lemon Tea', '4:30 PM - 6:00 PM', '~230 kcal'),
('Thursday', 'Dinner', 'Rice, Chole, Seasonal Veg, Tandoori Roti, Fruit Custard', '7:30 PM - 9:30 PM', '~660 kcal'),
('Friday', 'Breakfast', 'Puri Bhaji, Vermicelli Kheer, Fresh Fruit, Tea / Coffee', '7:30 AM - 9:30 AM', '~490 kcal'),
('Friday', 'Lunch', 'Veg Biryani, Mirchi Ka Salan, Onion Raita, Green Salad', '12:30 PM - 2:30 PM', '~710 kcal'),
('Friday', 'Snacks', 'Bread Pakora, Green Chutney, Masala Chai', '4:30 PM - 6:00 PM', '~320 kcal'),
('Friday', 'Dinner', 'Steamed Rice, Malai Kofta, Dal Fry, Phulka, Rasgulla', '7:30 PM - 9:30 PM', '~680 kcal'),
('Saturday', 'Breakfast', 'Uttapam, Sambar, Peanut Chutney, Cornflakes & Milk, Tea', '8:00 AM - 10:00 AM', '~440 kcal'),
('Saturday', 'Lunch', 'Khichdi, Kadhi Pakora, Aloo Jeera, Papad, Pickle, Curd', '12:30 PM - 2:30 PM', '~610 kcal'),
('Saturday', 'Snacks', 'Pav Bhaji (Mini), Iced Tea / Chai', '4:30 PM - 6:00 PM', '~330 kcal'),
('Saturday', 'Dinner', 'Jeera Rice, Matar Paneer, Dal Tadka, Chapati, Brownie', '7:30 PM - 9:30 PM', '~700 kcal'),
('Sunday', 'Breakfast', 'Chole Bhature, Pickle, Fresh Juice, Tea / Coffee', '8:30 AM - 10:30 AM', '~540 kcal'),
('Sunday', 'Lunch', 'Special Pulao, Shahi Paneer, Dal Makhani, Naan, Raita, Salad', '1:00 PM - 3:00 PM', '~740 kcal'),
('Sunday', 'Snacks', 'Veg Sandwich, French Fries, Cold Coffee', '4:30 PM - 6:00 PM', '~350 kcal'),
('Sunday', 'Dinner', 'Steamed Rice, Mixed Dal, Light Sabzi, Phulka, Sooji Halwa', '7:30 PM - 9:30 PM', '~600 kcal');

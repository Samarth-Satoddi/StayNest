-- =====================================================================
-- Non-Destructive Migration 002: Additional Indexes & Safety Checks
-- =====================================================================

USE `staynest_db`;

-- Add helpful lookup indexes (ignore if already present)
ALTER TABLE `hostel_applications`
  ADD INDEX IF NOT EXISTS `idx_ha_user_status` (`user_id`, `status`);

ALTER TABLE `complaints`
  ADD INDEX IF NOT EXISTS `idx_complaints_cat_status` (`category`, `status`);

ALTER TABLE `attendance`
  ADD INDEX IF NOT EXISTS `idx_attendance_user_month` (`user_id`, `attendance_date`);

ALTER TABLE `notifications`
  ADD INDEX IF NOT EXISTS `idx_notifications_created` (`created_at`);

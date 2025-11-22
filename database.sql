-- FILE: /database.sql
-- SplashCourses Multi-Tenant LMS Database Schema
-- Compatible with MySQL 5.7+

SET FOREIGN_KEY_CHECKS = 0;
SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+00:00";

-- =====================================================
-- 1. TENANTS & SUBSCRIPTION PLANS
-- =====================================================

CREATE TABLE IF NOT EXISTS `plans` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `billing_cycle` ENUM('monthly','yearly') NOT NULL DEFAULT 'monthly',
  `max_courses` INT NOT NULL DEFAULT 10,
  `max_students` INT NOT NULL DEFAULT 100,
  `max_instructors` INT NOT NULL DEFAULT 5,
  `max_storage_bytes` BIGINT NOT NULL DEFAULT 5368709120 COMMENT '5GB default',
  `max_membership_tiers` INT NOT NULL DEFAULT 3,
  `features_json` TEXT,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL,
  `updated_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_is_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `tenants` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(255) NOT NULL,
  `code` VARCHAR(50) NOT NULL COMMENT 'Unique subdomain/identifier',
  `logo_path` VARCHAR(255),
  `primary_contact_name` VARCHAR(255),
  `primary_contact_email` VARCHAR(255),
  `phone` VARCHAR(50),
  `address` TEXT,
  `default_timezone` VARCHAR(50) NOT NULL DEFAULT 'UTC',
  `default_language` VARCHAR(10) NOT NULL DEFAULT 'en',
  `default_currency` VARCHAR(3) NOT NULL DEFAULT 'USD',
  `custom_domain` VARCHAR(255),
  `theme_settings_json` TEXT,
  `status` ENUM('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` DATETIME NOT NULL,
  `updated_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_code` (`code`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `tenant_subscriptions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tenant_id` INT UNSIGNED NOT NULL,
  `plan_id` INT UNSIGNED NOT NULL,
  `status` ENUM('trialing','active','past_due','canceled','expired') NOT NULL DEFAULT 'trialing',
  `start_date` DATE NOT NULL,
  `end_date` DATE,
  `renewal_date` DATE,
  `created_at` DATETIME NOT NULL,
  `updated_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_tenant_sub_tenant` (`tenant_id`),
  KEY `fk_tenant_sub_plan` (`plan_id`),
  KEY `idx_status` (`status`),
  CONSTRAINT `fk_tenant_sub_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_tenant_sub_plan` FOREIGN KEY (`plan_id`) REFERENCES `plans` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `tenant_usage` (
  `tenant_id` INT UNSIGNED NOT NULL,
  `courses_count` INT NOT NULL DEFAULT 0,
  `students_count` INT NOT NULL DEFAULT 0,
  `instructors_count` INT NOT NULL DEFAULT 0,
  `storage_bytes_used` BIGINT NOT NULL DEFAULT 0,
  `api_calls_this_month` INT NOT NULL DEFAULT 0,
  `updated_at` DATETIME NOT NULL,
  PRIMARY KEY (`tenant_id`),
  CONSTRAINT `fk_usage_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `invoices` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tenant_id` INT UNSIGNED NOT NULL,
  `amount` DECIMAL(10,2) NOT NULL,
  `currency` VARCHAR(3) NOT NULL DEFAULT 'USD',
  `due_date` DATE NOT NULL,
  `status` ENUM('unpaid','paid','overdue') NOT NULL DEFAULT 'unpaid',
  `description` TEXT,
  `created_at` DATETIME NOT NULL,
  `updated_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_invoice_tenant` (`tenant_id`),
  KEY `idx_status` (`status`),
  CONSTRAINT `fk_invoice_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `payments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tenant_id` INT UNSIGNED NOT NULL,
  `invoice_id` INT UNSIGNED,
  `amount` DECIMAL(10,2) NOT NULL,
  `currency` VARCHAR(3) NOT NULL DEFAULT 'USD',
  `method` VARCHAR(50) NOT NULL COMMENT 'card, bank_transfer, etc',
  `paid_at` DATETIME NOT NULL,
  `transaction_reference` VARCHAR(255),
  `created_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_payment_tenant` (`tenant_id`),
  KEY `fk_payment_invoice` (`invoice_id`),
  CONSTRAINT `fk_payment_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_payment_invoice` FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 2. USERS & AUTHENTICATION
-- =====================================================

CREATE TABLE IF NOT EXISTS `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tenant_id` INT UNSIGNED,
  `name` VARCHAR(255) NOT NULL,
  `email` VARCHAR(255) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('platform_admin','tenant_owner','instructor','support_staff','student') NOT NULL DEFAULT 'student',
  `status` ENUM('active','inactive') NOT NULL DEFAULT 'active',
  `avatar_path` VARCHAR(255),
  `last_login_at` DATETIME,
  `created_at` DATETIME NOT NULL,
  `updated_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_email` (`email`),
  KEY `fk_user_tenant` (`tenant_id`),
  KEY `idx_role` (`role`),
  KEY `idx_status` (`status`),
  CONSTRAINT `fk_user_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 3. COURSES & CONTENT
-- =====================================================

CREATE TABLE IF NOT EXISTS `course_categories` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tenant_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(255) NOT NULL,
  `slug` VARCHAR(255) NOT NULL,
  `description` TEXT,
  `parent_id` INT UNSIGNED,
  `created_at` DATETIME NOT NULL,
  `updated_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_category_tenant` (`tenant_id`),
  KEY `fk_category_parent` (`parent_id`),
  KEY `idx_slug` (`slug`),
  CONSTRAINT `fk_category_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_category_parent` FOREIGN KEY (`parent_id`) REFERENCES `course_categories` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `courses` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tenant_id` INT UNSIGNED NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `slug` VARCHAR(255) NOT NULL,
  `subtitle` VARCHAR(255),
  `description_html` TEXT,
  `level` ENUM('beginner','intermediate','advanced') NOT NULL DEFAULT 'beginner',
  `language` VARCHAR(10) NOT NULL DEFAULT 'en',
  `category_id` INT UNSIGNED,
  `cover_image_path` VARCHAR(255),
  `promo_video_url` VARCHAR(500),
  `status` ENUM('draft','published','archived') NOT NULL DEFAULT 'draft',
  `is_free` TINYINT(1) NOT NULL DEFAULT 0,
  `price_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `price_currency` VARCHAR(3) NOT NULL DEFAULT 'USD',
  `is_subscription_only` TINYINT(1) NOT NULL DEFAULT 0,
  `access_type` ENUM('lifetime','time_limited') NOT NULL DEFAULT 'lifetime',
  `access_days` INT,
  `instructor_id` INT UNSIGNED NOT NULL,
  `published_at` DATETIME,
  `created_at` DATETIME NOT NULL,
  `updated_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_course_tenant` (`tenant_id`),
  KEY `fk_course_category` (`category_id`),
  KEY `fk_course_instructor` (`instructor_id`),
  KEY `idx_slug` (`slug`),
  KEY `idx_status` (`status`),
  CONSTRAINT `fk_course_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_course_category` FOREIGN KEY (`category_id`) REFERENCES `course_categories` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_course_instructor` FOREIGN KEY (`instructor_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `course_modules` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tenant_id` INT UNSIGNED NOT NULL,
  `course_id` INT UNSIGNED NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `description` TEXT,
  `position` INT NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL,
  `updated_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_module_tenant` (`tenant_id`),
  KEY `fk_module_course` (`course_id`),
  KEY `idx_position` (`position`),
  CONSTRAINT `fk_module_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_module_course` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `course_lessons` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tenant_id` INT UNSIGNED NOT NULL,
  `module_id` INT UNSIGNED NOT NULL,
  `course_id` INT UNSIGNED NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `slug` VARCHAR(255) NOT NULL,
  `content_type` ENUM('video','text','download','quiz') NOT NULL DEFAULT 'text',
  `video_url` VARCHAR(500),
  `video_file_path` VARCHAR(255),
  `content_html` TEXT,
  `download_file_path` VARCHAR(255),
  `is_preview` TINYINT(1) NOT NULL DEFAULT 0,
  `position` INT NOT NULL DEFAULT 0,
  `duration_minutes` INT,
  `created_at` DATETIME NOT NULL,
  `updated_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_lesson_tenant` (`tenant_id`),
  KEY `fk_lesson_module` (`module_id`),
  KEY `fk_lesson_course` (`course_id`),
  KEY `idx_slug` (`slug`),
  KEY `idx_position` (`position`),
  CONSTRAINT `fk_lesson_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_lesson_module` FOREIGN KEY (`module_id`) REFERENCES `course_modules` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_lesson_course` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 4. QUIZZES & ASSESSMENTS
-- =====================================================

CREATE TABLE IF NOT EXISTS `quizzes` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tenant_id` INT UNSIGNED NOT NULL,
  `course_id` INT UNSIGNED NOT NULL,
  `lesson_id` INT UNSIGNED,
  `title` VARCHAR(255) NOT NULL,
  `description` TEXT,
  `passing_score` INT NOT NULL DEFAULT 70 COMMENT 'Percentage',
  `attempts_allowed` INT NOT NULL DEFAULT 0 COMMENT '0 = unlimited',
  `created_at` DATETIME NOT NULL,
  `updated_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_quiz_tenant` (`tenant_id`),
  KEY `fk_quiz_course` (`course_id`),
  KEY `fk_quiz_lesson` (`lesson_id`),
  CONSTRAINT `fk_quiz_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_quiz_course` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_quiz_lesson` FOREIGN KEY (`lesson_id`) REFERENCES `course_lessons` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `quiz_questions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tenant_id` INT UNSIGNED NOT NULL,
  `quiz_id` INT UNSIGNED NOT NULL,
  `question_text` TEXT NOT NULL,
  `question_type` ENUM('mcq_single','mcq_multi','true_false','short_text') NOT NULL DEFAULT 'mcq_single',
  `options_json` TEXT COMMENT 'JSON array of options for MCQ',
  `correct_answer_json` TEXT COMMENT 'JSON with correct answer(s)',
  `points` INT NOT NULL DEFAULT 1,
  `position` INT NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL,
  `updated_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_question_tenant` (`tenant_id`),
  KEY `fk_question_quiz` (`quiz_id`),
  KEY `idx_position` (`position`),
  CONSTRAINT `fk_question_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_question_quiz` FOREIGN KEY (`quiz_id`) REFERENCES `quizzes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `quiz_attempts` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tenant_id` INT UNSIGNED NOT NULL,
  `quiz_id` INT UNSIGNED NOT NULL,
  `student_id` INT UNSIGNED NOT NULL,
  `score` INT NOT NULL DEFAULT 0,
  `passed` TINYINT(1) NOT NULL DEFAULT 0,
  `started_at` DATETIME NOT NULL,
  `completed_at` DATETIME,
  `created_at` DATETIME NOT NULL,
  `updated_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_attempt_tenant` (`tenant_id`),
  KEY `fk_attempt_quiz` (`quiz_id`),
  KEY `fk_attempt_student` (`student_id`),
  CONSTRAINT `fk_attempt_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_attempt_quiz` FOREIGN KEY (`quiz_id`) REFERENCES `quizzes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_attempt_student` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `quiz_answers` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tenant_id` INT UNSIGNED NOT NULL,
  `attempt_id` INT UNSIGNED NOT NULL,
  `question_id` INT UNSIGNED NOT NULL,
  `answer_json` TEXT COMMENT 'Student answer(s) as JSON',
  `is_correct` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL,
  `updated_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_answer_tenant` (`tenant_id`),
  KEY `fk_answer_attempt` (`attempt_id`),
  KEY `fk_answer_question` (`question_id`),
  CONSTRAINT `fk_answer_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_answer_attempt` FOREIGN KEY (`attempt_id`) REFERENCES `quiz_attempts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_answer_question` FOREIGN KEY (`question_id`) REFERENCES `quiz_questions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 5. ENROLLMENTS & PROGRESS
-- =====================================================

CREATE TABLE IF NOT EXISTS `enrollments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tenant_id` INT UNSIGNED NOT NULL,
  `course_id` INT UNSIGNED NOT NULL,
  `student_id` INT UNSIGNED NOT NULL,
  `enrollment_type` ENUM('purchase','subscription','free') NOT NULL DEFAULT 'free',
  `price_paid` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `currency` VARCHAR(3) NOT NULL DEFAULT 'USD',
  `started_at` DATETIME NOT NULL,
  `expires_at` DATETIME,
  `status` ENUM('active','expired','canceled') NOT NULL DEFAULT 'active',
  `created_at` DATETIME NOT NULL,
  `updated_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_enrollment` (`tenant_id`, `course_id`, `student_id`),
  KEY `fk_enrollment_tenant` (`tenant_id`),
  KEY `fk_enrollment_course` (`course_id`),
  KEY `fk_enrollment_student` (`student_id`),
  KEY `idx_status` (`status`),
  CONSTRAINT `fk_enrollment_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_enrollment_course` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_enrollment_student` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `lesson_progress` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tenant_id` INT UNSIGNED NOT NULL,
  `course_id` INT UNSIGNED NOT NULL,
  `lesson_id` INT UNSIGNED NOT NULL,
  `student_id` INT UNSIGNED NOT NULL,
  `is_completed` TINYINT(1) NOT NULL DEFAULT 0,
  `completed_at` DATETIME,
  `created_at` DATETIME NOT NULL,
  `updated_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_lesson_progress` (`tenant_id`, `lesson_id`, `student_id`),
  KEY `fk_progress_tenant` (`tenant_id`),
  KEY `fk_progress_course` (`course_id`),
  KEY `fk_progress_lesson` (`lesson_id`),
  KEY `fk_progress_student` (`student_id`),
  CONSTRAINT `fk_progress_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_progress_course` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_progress_lesson` FOREIGN KEY (`lesson_id`) REFERENCES `course_lessons` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_progress_student` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `course_completions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tenant_id` INT UNSIGNED NOT NULL,
  `course_id` INT UNSIGNED NOT NULL,
  `student_id` INT UNSIGNED NOT NULL,
  `completed_at` DATETIME NOT NULL,
  `created_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_completion` (`tenant_id`, `course_id`, `student_id`),
  KEY `fk_completion_tenant` (`tenant_id`),
  KEY `fk_completion_course` (`course_id`),
  KEY `fk_completion_student` (`student_id`),
  CONSTRAINT `fk_completion_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_completion_course` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_completion_student` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 6. CERTIFICATES
-- =====================================================

CREATE TABLE IF NOT EXISTS `certificate_templates` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tenant_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(255) NOT NULL,
  `background_image_path` VARCHAR(255),
  `html_template` TEXT NOT NULL,
  `created_at` DATETIME NOT NULL,
  `updated_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_cert_template_tenant` (`tenant_id`),
  CONSTRAINT `fk_cert_template_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `certificates` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tenant_id` INT UNSIGNED NOT NULL,
  `course_id` INT UNSIGNED NOT NULL,
  `student_id` INT UNSIGNED NOT NULL,
  `certificate_template_id` INT UNSIGNED NOT NULL,
  `certificate_code` VARCHAR(100) NOT NULL,
  `issued_at` DATETIME NOT NULL,
  `pdf_path` VARCHAR(255),
  `created_at` DATETIME NOT NULL,
  `updated_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_certificate_code` (`certificate_code`),
  KEY `fk_cert_tenant` (`tenant_id`),
  KEY `fk_cert_course` (`course_id`),
  KEY `fk_cert_student` (`student_id`),
  KEY `fk_cert_template` (`certificate_template_id`),
  CONSTRAINT `fk_cert_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cert_course` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cert_student` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cert_template` FOREIGN KEY (`certificate_template_id`) REFERENCES `certificate_templates` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 7. MEMBERSHIPS & BUNDLES
-- =====================================================

CREATE TABLE IF NOT EXISTS `membership_plans` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tenant_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(255) NOT NULL,
  `slug` VARCHAR(255) NOT NULL,
  `description` TEXT,
  `price_amount` DECIMAL(10,2) NOT NULL,
  `price_currency` VARCHAR(3) NOT NULL DEFAULT 'USD',
  `billing_cycle` ENUM('monthly','yearly') NOT NULL DEFAULT 'monthly',
  `access_rules_json` TEXT COMMENT 'Access rules (all courses, specific categories, etc)',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL,
  `updated_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_membership_tenant` (`tenant_id`),
  KEY `idx_slug` (`slug`),
  CONSTRAINT `fk_membership_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `membership_subscriptions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tenant_id` INT UNSIGNED NOT NULL,
  `membership_plan_id` INT UNSIGNED NOT NULL,
  `student_id` INT UNSIGNED NOT NULL,
  `status` ENUM('trialing','active','past_due','canceled','expired') NOT NULL DEFAULT 'active',
  `start_date` DATE NOT NULL,
  `end_date` DATE,
  `renewal_date` DATE,
  `created_at` DATETIME NOT NULL,
  `updated_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_member_sub_tenant` (`tenant_id`),
  KEY `fk_member_sub_plan` (`membership_plan_id`),
  KEY `fk_member_sub_student` (`student_id`),
  KEY `idx_status` (`status`),
  CONSTRAINT `fk_member_sub_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_member_sub_plan` FOREIGN KEY (`membership_plan_id`) REFERENCES `membership_plans` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_member_sub_student` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `course_bundles` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tenant_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(255) NOT NULL,
  `slug` VARCHAR(255) NOT NULL,
  `description` TEXT,
  `price_amount` DECIMAL(10,2) NOT NULL,
  `price_currency` VARCHAR(3) NOT NULL DEFAULT 'USD',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL,
  `updated_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_bundle_tenant` (`tenant_id`),
  KEY `idx_slug` (`slug`),
  CONSTRAINT `fk_bundle_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `bundle_courses` (
  `bundle_id` INT UNSIGNED NOT NULL,
  `course_id` INT UNSIGNED NOT NULL,
  `tenant_id` INT UNSIGNED NOT NULL,
  `created_at` DATETIME NOT NULL,
  PRIMARY KEY (`bundle_id`, `course_id`),
  KEY `fk_bundle_course_bundle` (`bundle_id`),
  KEY `fk_bundle_course_course` (`course_id`),
  KEY `fk_bundle_course_tenant` (`tenant_id`),
  CONSTRAINT `fk_bundle_course_bundle` FOREIGN KEY (`bundle_id`) REFERENCES `course_bundles` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_bundle_course_course` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_bundle_course_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 8. ORDERS & PAYMENTS
-- =====================================================

CREATE TABLE IF NOT EXISTS `orders` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tenant_id` INT UNSIGNED NOT NULL,
  `student_id` INT UNSIGNED,
  `order_number` VARCHAR(50) NOT NULL,
  `total_amount` DECIMAL(10,2) NOT NULL,
  `currency` VARCHAR(3) NOT NULL DEFAULT 'USD',
  `payment_status` ENUM('pending','paid','failed','refunded') NOT NULL DEFAULT 'pending',
  `payment_method` VARCHAR(50),
  `paid_at` DATETIME,
  `created_at` DATETIME NOT NULL,
  `updated_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_order_number` (`order_number`),
  KEY `fk_order_tenant` (`tenant_id`),
  KEY `fk_order_student` (`student_id`),
  KEY `idx_payment_status` (`payment_status`),
  CONSTRAINT `fk_order_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_order_student` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `order_items` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tenant_id` INT UNSIGNED NOT NULL,
  `order_id` INT UNSIGNED NOT NULL,
  `item_type` ENUM('course','bundle','membership') NOT NULL,
  `item_id` INT UNSIGNED NOT NULL,
  `unit_price` DECIMAL(10,2) NOT NULL,
  `quantity` INT NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL,
  `updated_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_order_item_tenant` (`tenant_id`),
  KEY `fk_order_item_order` (`order_id`),
  CONSTRAINT `fk_order_item_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_order_item_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 9. AFFILIATE SYSTEM
-- =====================================================

CREATE TABLE IF NOT EXISTS `affiliates` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tenant_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED,
  `name` VARCHAR(255) NOT NULL,
  `email` VARCHAR(255) NOT NULL,
  `referral_code` VARCHAR(50) NOT NULL,
  `referral_link` VARCHAR(500),
  `commission_type` ENUM('percent','fixed') NOT NULL DEFAULT 'percent',
  `commission_value` DECIMAL(10,2) NOT NULL,
  `payout_method` VARCHAR(100),
  `payout_details_json` TEXT,
  `status` ENUM('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` DATETIME NOT NULL,
  `updated_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_referral_code` (`tenant_id`, `referral_code`),
  KEY `fk_affiliate_tenant` (`tenant_id`),
  KEY `fk_affiliate_user` (`user_id`),
  KEY `idx_status` (`status`),
  CONSTRAINT `fk_affiliate_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_affiliate_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `affiliate_clicks` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tenant_id` INT UNSIGNED NOT NULL,
  `affiliate_id` INT UNSIGNED NOT NULL,
  `ip_address` VARCHAR(45),
  `user_agent` VARCHAR(500),
  `landing_page` VARCHAR(500),
  `created_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_click_tenant` (`tenant_id`),
  KEY `fk_click_affiliate` (`affiliate_id`),
  KEY `idx_created_at` (`created_at`),
  CONSTRAINT `fk_click_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_click_affiliate` FOREIGN KEY (`affiliate_id`) REFERENCES `affiliates` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `affiliate_referrals` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tenant_id` INT UNSIGNED NOT NULL,
  `affiliate_id` INT UNSIGNED NOT NULL,
  `student_id` INT UNSIGNED,
  `order_id` INT UNSIGNED,
  `commission_amount` DECIMAL(10,2) NOT NULL,
  `currency` VARCHAR(3) NOT NULL DEFAULT 'USD',
  `status` ENUM('pending','approved','paid','rejected') NOT NULL DEFAULT 'pending',
  `created_at` DATETIME NOT NULL,
  `updated_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_referral_tenant` (`tenant_id`),
  KEY `fk_referral_affiliate` (`affiliate_id`),
  KEY `fk_referral_student` (`student_id`),
  KEY `fk_referral_order` (`order_id`),
  KEY `idx_status` (`status`),
  CONSTRAINT `fk_referral_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_referral_affiliate` FOREIGN KEY (`affiliate_id`) REFERENCES `affiliates` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_referral_student` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_referral_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 10. PAGES & CONTENT
-- =====================================================

CREATE TABLE IF NOT EXISTS `pages` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tenant_id` INT UNSIGNED NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `slug` VARCHAR(255) NOT NULL,
  `content_html` TEXT,
  `is_public` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL,
  `updated_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_page_tenant` (`tenant_id`),
  KEY `idx_slug` (`slug`),
  CONSTRAINT `fk_page_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 11. NOTIFICATIONS
-- =====================================================

CREATE TABLE IF NOT EXISTS `notifications` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tenant_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED,
  `type` VARCHAR(50) NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `message` TEXT,
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `read_at` DATETIME,
  `created_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_notification_tenant` (`tenant_id`),
  KEY `fk_notification_user` (`user_id`),
  KEY `idx_is_read` (`is_read`),
  CONSTRAINT `fk_notification_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_notification_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 12. ACTIVITY LOGS
-- =====================================================

CREATE TABLE IF NOT EXISTS `activity_logs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tenant_id` INT UNSIGNED,
  `user_id` INT UNSIGNED,
  `entity_type` VARCHAR(50),
  `entity_id` INT UNSIGNED,
  `action` VARCHAR(50) NOT NULL,
  `description` TEXT,
  `ip_address` VARCHAR(45),
  `user_agent` VARCHAR(500),
  `created_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_activity_tenant` (`tenant_id`),
  KEY `fk_activity_user` (`user_id`),
  KEY `idx_entity` (`entity_type`, `entity_id`),
  KEY `idx_action` (`action`),
  KEY `idx_created_at` (`created_at`),
  CONSTRAINT `fk_activity_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_activity_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 13. API KEYS
-- =====================================================

CREATE TABLE IF NOT EXISTS `tenant_api_keys` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tenant_id` INT UNSIGNED NOT NULL,
  `api_key` VARCHAR(64) NOT NULL,
  `label` VARCHAR(255),
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_api_key` (`api_key`),
  KEY `fk_api_key_tenant` (`tenant_id`),
  KEY `idx_is_active` (`is_active`),
  CONSTRAINT `fk_api_key_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- =====================================================
-- SEED DATA
-- =====================================================

-- Insert Plans
INSERT INTO `plans` (`id`, `name`, `price`, `billing_cycle`, `max_courses`, `max_students`, `max_instructors`, `max_storage_bytes`, `max_membership_tiers`, `features_json`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Free', 0.00, 'monthly', 3, 50, 2, 1073741824, 1, '{"community": false, "affiliate_program": false, "drip_content": false, "api_access": false, "custom_domain": false}', 1, NOW(), NOW()),
(2, 'Starter', 49.00, 'monthly', 10, 500, 5, 10737418240, 3, '{"community": true, "affiliate_program": false, "drip_content": true, "api_access": false, "custom_domain": false}', 1, NOW(), NOW()),
(3, 'Professional', 99.00, 'monthly', 50, 5000, 20, 53687091200, 10, '{"community": true, "affiliate_program": true, "drip_content": true, "api_access": true, "custom_domain": true}', 1, NOW(), NOW()),
(4, 'Enterprise', 299.00, 'monthly', 999, 999999, 100, 1073741824000, 50, '{"community": true, "affiliate_program": true, "drip_content": true, "api_access": true, "custom_domain": true, "white_label": true}', 1, NOW(), NOW());

-- Insert Demo Tenant
INSERT INTO `tenants` (`id`, `name`, `code`, `logo_path`, `primary_contact_name`, `primary_contact_email`, `phone`, `address`, `default_timezone`, `default_language`, `default_currency`, `custom_domain`, `theme_settings_json`, `status`, `created_at`, `updated_at`) VALUES
(1, 'Demo Academy', 'demo', NULL, 'John Smith', 'admin@demoacademy.com', '+1-555-0100', '123 Education St, San Francisco, CA 94102', 'America/Los_Angeles', 'en', 'USD', NULL, '{"primary_color": "#4F46E5", "secondary_color": "#10B981"}', 'active', NOW(), NOW());

-- Insert Tenant Subscription
INSERT INTO `tenant_subscriptions` (`id`, `tenant_id`, `plan_id`, `status`, `start_date`, `end_date`, `renewal_date`, `created_at`, `updated_at`) VALUES
(1, 1, 3, 'active', CURDATE(), DATE_ADD(CURDATE(), INTERVAL 1 YEAR), DATE_ADD(CURDATE(), INTERVAL 1 MONTH), NOW(), NOW());

-- Insert Tenant Usage
INSERT INTO `tenant_usage` (`tenant_id`, `courses_count`, `students_count`, `instructors_count`, `storage_bytes_used`, `api_calls_this_month`, `updated_at`) VALUES
(1, 2, 3, 1, 524288000, 150, NOW());

-- Insert Users
-- Password for all users: password123
INSERT INTO `users` (`id`, `tenant_id`, `name`, `email`, `password_hash`, `role`, `status`, `avatar_path`, `last_login_at`, `created_at`, `updated_at`) VALUES
(1, NULL, 'Platform Admin', 'platform@splashcourses.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'platform_admin', 'active', NULL, NULL, NOW(), NOW()),
(2, 1, 'Demo Owner', 'owner@demoacademy.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'tenant_owner', 'active', NULL, NOW(), NOW(), NOW()),
(3, 1, 'Sarah Johnson', 'instructor@demoacademy.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'instructor', 'active', NULL, NOW(), NOW(), NOW()),
(4, 1, 'Michael Brown', 'student1@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 'active', NULL, NOW(), NOW(), NOW()),
(5, 1, 'Emily Davis', 'student2@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 'active', NULL, NOW(), NOW(), NOW()),
(6, 1, 'James Wilson', 'student3@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 'active', NULL, NULL, NOW(), NOW());

-- Insert Course Categories
INSERT INTO `course_categories` (`id`, `tenant_id`, `name`, `slug`, `description`, `parent_id`, `created_at`, `updated_at`) VALUES
(1, 1, 'Web Development', 'web-development', 'Learn modern web development technologies', NULL, NOW(), NOW()),
(2, 1, 'Business', 'business', 'Business and entrepreneurship courses', NULL, NOW(), NOW()),
(3, 1, 'Design', 'design', 'Graphic design, UI/UX, and creative skills', NULL, NOW(), NOW()),
(4, 1, 'Marketing', 'marketing', 'Digital marketing and growth strategies', NULL, NOW(), NOW());

-- Insert Courses
INSERT INTO `courses` (`id`, `tenant_id`, `title`, `slug`, `subtitle`, `description_html`, `level`, `language`, `category_id`, `cover_image_path`, `promo_video_url`, `status`, `is_free`, `price_amount`, `price_currency`, `is_subscription_only`, `access_type`, `access_days`, `instructor_id`, `published_at`, `created_at`, `updated_at`) VALUES
(1, 1, 'Complete Web Development Bootcamp', 'complete-web-development-bootcamp', 'Learn HTML, CSS, JavaScript, PHP and MySQL from scratch', '<h2>Course Overview</h2><p>This comprehensive bootcamp will take you from beginner to advanced web developer. You\'ll learn modern web technologies and build real-world projects.</p><h3>What you\'ll learn:</h3><ul><li>HTML5 and CSS3</li><li>JavaScript ES6+</li><li>PHP and MySQL</li><li>Responsive design</li><li>Version control with Git</li></ul>', 'beginner', 'en', 1, NULL, NULL, 'published', 0, 99.99, 'USD', 0, 'lifetime', NULL, 3, NOW(), NOW(), NOW()),
(2, 1, 'Digital Marketing Mastery', 'digital-marketing-mastery', 'Master SEO, Social Media, Email Marketing and Analytics', '<h2>About This Course</h2><p>Learn how to create effective digital marketing campaigns that drive real results. This course covers all major digital marketing channels.</p><h3>Topics covered:</h3><ul><li>Search Engine Optimization (SEO)</li><li>Social Media Marketing</li><li>Email Marketing</li><li>Google Analytics</li><li>Paid Advertising (PPC)</li></ul>', 'intermediate', 'en', 4, NULL, NULL, 'published', 0, 79.99, 'USD', 0, 'lifetime', NULL, 3, NOW(), NOW(), NOW());

-- Insert Course Modules
INSERT INTO `course_modules` (`id`, `tenant_id`, `course_id`, `title`, `description`, `position`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 'Introduction to Web Development', 'Get started with the basics of web development', 1, NOW(), NOW()),
(2, 1, 1, 'HTML Fundamentals', 'Learn the structure of web pages with HTML5', 2, NOW(), NOW()),
(3, 1, 1, 'CSS Styling', 'Style your web pages with CSS3', 3, NOW(), NOW()),
(4, 1, 2, 'Introduction to Digital Marketing', 'Understanding the digital marketing landscape', 1, NOW(), NOW()),
(5, 1, 2, 'SEO Fundamentals', 'Master search engine optimization techniques', 2, NOW(), NOW());

-- Insert Course Lessons
INSERT INTO `course_lessons` (`id`, `tenant_id`, `module_id`, `course_id`, `title`, `slug`, `content_type`, `video_url`, `video_file_path`, `content_html`, `download_file_path`, `is_preview`, `position`, `duration_minutes`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 1, 'Welcome to the Course', 'welcome-to-the-course', 'video', 'https://www.youtube.com/watch?v=example1', NULL, NULL, NULL, 1, 1, 5, NOW(), NOW()),
(2, 1, 1, 1, 'Course Overview and Setup', 'course-overview-and-setup', 'text', NULL, NULL, '<h2>Welcome!</h2><p>In this lesson, we\'ll cover what you need to get started with web development.</p><h3>Requirements:</h3><ul><li>A computer with internet access</li><li>A text editor (we recommend VS Code)</li><li>A modern web browser</li></ul>', NULL, 1, 2, 10, NOW(), NOW()),
(3, 1, 2, 1, 'Introduction to HTML', 'introduction-to-html', 'video', 'https://www.youtube.com/watch?v=example2', NULL, NULL, NULL, 0, 1, 15, NOW(), NOW()),
(4, 1, 2, 1, 'HTML Tags and Elements', 'html-tags-and-elements', 'text', NULL, NULL, '<h2>HTML Tags</h2><p>HTML uses tags to define the structure of a web page. Tags are enclosed in angle brackets.</p><pre><code>&lt;h1&gt;This is a heading&lt;/h1&gt;\n&lt;p&gt;This is a paragraph.&lt;/p&gt;</code></pre>', NULL, 0, 2, 20, NOW(), NOW()),
(5, 1, 3, 1, 'CSS Basics', 'css-basics', 'video', 'https://www.youtube.com/watch?v=example3', NULL, NULL, NULL, 0, 1, 18, NOW(), NOW()),
(6, 1, 4, 2, 'What is Digital Marketing?', 'what-is-digital-marketing', 'video', 'https://www.youtube.com/watch?v=example4', NULL, NULL, NULL, 1, 1, 12, NOW(), NOW()),
(7, 1, 5, 2, 'SEO Introduction', 'seo-introduction', 'text', NULL, NULL, '<h2>Search Engine Optimization</h2><p>SEO is the practice of optimizing your website to rank higher in search engine results.</p>', NULL, 0, 1, 15, NOW(), NOW());

-- Insert Quizzes
INSERT INTO `quizzes` (`id`, `tenant_id`, `course_id`, `lesson_id`, `title`, `description`, `passing_score`, `attempts_allowed`, `created_at`, `updated_at`) VALUES
(1, 1, 1, NULL, 'HTML Fundamentals Quiz', 'Test your knowledge of HTML basics', 70, 3, NOW(), NOW()),
(2, 1, 2, NULL, 'Digital Marketing Basics Quiz', 'Assess your understanding of digital marketing', 80, 0, NOW(), NOW());

-- Insert Quiz Questions
INSERT INTO `quiz_questions` (`id`, `tenant_id`, `quiz_id`, `question_text`, `question_type`, `options_json`, `correct_answer_json`, `points`, `position`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 'What does HTML stand for?', 'mcq_single', '["Hyper Text Markup Language", "High Tech Modern Language", "Home Tool Markup Language", "Hyperlinks and Text Markup Language"]', '["Hyper Text Markup Language"]', 1, 1, NOW(), NOW()),
(2, 1, 1, 'Which HTML tag is used for the largest heading?', 'mcq_single', '["<h1>", "<h6>", "<head>", "<heading>"]', '["<h1>"]', 1, 2, NOW(), NOW()),
(3, 1, 1, 'HTML is a programming language.', 'true_false', '["True", "False"]', '["False"]', 1, 3, NOW(), NOW()),
(4, 1, 2, 'What does SEO stand for?', 'mcq_single', '["Search Engine Optimization", "Social Engine Optimization", "Search Engine Operation", "Social Engine Operation"]', '["Search Engine Optimization"]', 1, 1, NOW(), NOW());

-- Insert Enrollments
INSERT INTO `enrollments` (`id`, `tenant_id`, `course_id`, `student_id`, `enrollment_type`, `price_paid`, `currency`, `started_at`, `expires_at`, `status`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 4, 'purchase', 99.99, 'USD', NOW(), NULL, 'active', NOW(), NOW()),
(2, 1, 1, 5, 'purchase', 99.99, 'USD', NOW(), NULL, 'active', NOW(), NOW()),
(3, 1, 2, 4, 'purchase', 79.99, 'USD', NOW(), NULL, 'active', NOW(), NOW());

-- Insert Lesson Progress
INSERT INTO `lesson_progress` (`id`, `tenant_id`, `course_id`, `lesson_id`, `student_id`, `is_completed`, `completed_at`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 1, 4, 1, NOW(), NOW(), NOW()),
(2, 1, 1, 2, 4, 1, NOW(), NOW(), NOW()),
(3, 1, 1, 3, 4, 1, NOW(), NOW(), NOW()),
(4, 1, 1, 4, 4, 0, NULL, NOW(), NOW()),
(5, 1, 1, 1, 5, 1, NOW(), NOW(), NOW()),
(6, 1, 1, 2, 5, 0, NULL, NOW(), NOW());

-- Insert Quiz Attempts
INSERT INTO `quiz_attempts` (`id`, `tenant_id`, `quiz_id`, `student_id`, `score`, `passed`, `started_at`, `completed_at`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 4, 85, 1, DATE_SUB(NOW(), INTERVAL 2 DAY), DATE_SUB(NOW(), INTERVAL 2 DAY), NOW(), NOW());

-- Insert Certificate Templates
INSERT INTO `certificate_templates` (`id`, `tenant_id`, `name`, `background_image_path`, `html_template`, `created_at`, `updated_at`) VALUES
(1, 1, 'Default Certificate', NULL, '<div style="text-align:center; padding: 50px; border: 5px solid #4F46E5;"><h1 style="color: #4F46E5; font-size: 48px;">Certificate of Completion</h1><p style="font-size: 24px; margin: 30px 0;">This is to certify that</p><h2 style="font-size: 36px; color: #333;">{{student_name}}</h2><p style="font-size: 20px; margin: 30px 0;">has successfully completed</p><h3 style="font-size: 30px; color: #333;">{{course_title}}</h3><p style="margin-top: 40px;">Date: {{completion_date}}</p><p style="margin-top: 30px;">Certificate Code: {{certificate_code}}</p></div>', NOW(), NOW());

-- Insert Certificates
INSERT INTO `certificates` (`id`, `tenant_id`, `course_id`, `student_id`, `certificate_template_id`, `certificate_code`, `issued_at`, `pdf_path`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 4, 1, 'CERT-2025-000001', NOW(), NULL, NOW(), NOW());

-- Insert Course Completions
INSERT INTO `course_completions` (`id`, `tenant_id`, `course_id`, `student_id`, `completed_at`, `created_at`) VALUES
(1, 1, 1, 4, NOW(), NOW());

-- Insert Membership Plans
INSERT INTO `membership_plans` (`id`, `tenant_id`, `name`, `slug`, `description`, `price_amount`, `price_currency`, `billing_cycle`, `access_rules_json`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 1, 'All-Access Pass', 'all-access-pass', 'Get unlimited access to all courses', 29.99, 'USD', 'monthly', '{"all_courses": true}', 1, NOW(), NOW()),
(2, 1, 'Annual Pro Membership', 'annual-pro-membership', 'Yearly access to all courses at a discounted rate', 299.99, 'USD', 'yearly', '{"all_courses": true}', 1, NOW(), NOW());

-- Insert Course Bundles
INSERT INTO `course_bundles` (`id`, `tenant_id`, `name`, `slug`, `description`, `price_amount`, `price_currency`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 1, 'Web Developer Bundle', 'web-developer-bundle', 'Everything you need to become a web developer', 149.99, 'USD', 1, NOW(), NOW());

-- Insert Bundle Courses
INSERT INTO `bundle_courses` (`bundle_id`, `course_id`, `tenant_id`, `created_at`) VALUES
(1, 1, 1, NOW());

-- Insert Orders
INSERT INTO `orders` (`id`, `tenant_id`, `student_id`, `order_number`, `total_amount`, `currency`, `payment_status`, `payment_method`, `paid_at`, `created_at`, `updated_at`) VALUES
(1, 1, 4, 'ORD-2025-000001', 99.99, 'USD', 'paid', 'card', NOW(), NOW(), NOW()),
(2, 1, 5, 'ORD-2025-000002', 99.99, 'USD', 'paid', 'card', NOW(), NOW(), NOW()),
(3, 1, 4, 'ORD-2025-000003', 79.99, 'USD', 'paid', 'card', NOW(), NOW(), NOW());

-- Insert Order Items
INSERT INTO `order_items` (`id`, `tenant_id`, `order_id`, `item_type`, `item_id`, `unit_price`, `quantity`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 'course', 1, 99.99, 1, NOW(), NOW()),
(2, 1, 2, 'course', 1, 99.99, 1, NOW(), NOW()),
(3, 1, 3, 'course', 2, 79.99, 1, NOW(), NOW());

-- Insert Affiliates
INSERT INTO `affiliates` (`id`, `tenant_id`, `user_id`, `name`, `email`, `referral_code`, `referral_link`, `commission_type`, `commission_value`, `payout_method`, `payout_details_json`, `status`, `created_at`, `updated_at`) VALUES
(1, 1, NULL, 'Alex Marketing', 'alex@marketing.com', 'ALEX2025', '/r/ALEX2025', 'percent', 20.00, 'paypal', '{"paypal_email": "alex@marketing.com"}', 'active', NOW(), NOW());

-- Insert Affiliate Clicks
INSERT INTO `affiliate_clicks` (`id`, `tenant_id`, `affiliate_id`, `ip_address`, `user_agent`, `landing_page`, `created_at`) VALUES
(1, 1, 1, '192.168.1.100', 'Mozilla/5.0...', '/demo/courses', DATE_SUB(NOW(), INTERVAL 5 DAY)),
(2, 1, 1, '192.168.1.101', 'Mozilla/5.0...', '/demo/courses/complete-web-development-bootcamp', DATE_SUB(NOW(), INTERVAL 3 DAY));

-- Insert Affiliate Referrals
INSERT INTO `affiliate_referrals` (`id`, `tenant_id`, `affiliate_id`, `student_id`, `order_id`, `commission_amount`, `currency`, `status`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 5, 2, 19.99, 'USD', 'approved', NOW(), NOW());

-- Insert Pages
INSERT INTO `pages` (`id`, `tenant_id`, `title`, `slug`, `content_html`, `is_public`, `created_at`, `updated_at`) VALUES
(1, 1, 'About Us', 'about-us', '<h1>About Demo Academy</h1><p>We are dedicated to providing high-quality online education to learners around the world.</p><h2>Our Mission</h2><p>To make education accessible, affordable, and effective for everyone.</p>', 1, NOW(), NOW()),
(2, 1, 'Terms of Service', 'terms-of-service', '<h1>Terms of Service</h1><p>By accessing this website, you agree to be bound by these terms of service...</p>', 1, NOW(), NOW());

-- Insert Notifications
INSERT INTO `notifications` (`id`, `tenant_id`, `user_id`, `type`, `title`, `message`, `is_read`, `read_at`, `created_at`) VALUES
(1, 1, 4, 'enrollment', 'Welcome to Complete Web Development Bootcamp', 'You have successfully enrolled in the course. Start learning now!', 1, NOW(), NOW()),
(2, 1, 4, 'certificate', 'Certificate Earned!', 'Congratulations! You have earned a certificate for completing Complete Web Development Bootcamp.', 0, NULL, NOW());

-- Insert API Keys
INSERT INTO `tenant_api_keys` (`id`, `tenant_id`, `api_key`, `label`, `is_active`, `created_at`) VALUES
(1, 1, 'demo_api_key_1234567890abcdef1234567890abcdef1234567890abcdef', 'Demo API Key', 1, NOW());

-- Insert Activity Logs
INSERT INTO `activity_logs` (`id`, `tenant_id`, `user_id`, `entity_type`, `entity_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES
(1, 1, 2, 'tenant', 1, 'login', 'Tenant owner logged in', '192.168.1.1', 'Mozilla/5.0...', NOW()),
(2, 1, 3, 'course', 1, 'created', 'Created course: Complete Web Development Bootcamp', '192.168.1.2', 'Mozilla/5.0...', NOW()),
(3, 1, 4, 'enrollment', 1, 'enrolled', 'Student enrolled in Complete Web Development Bootcamp', '192.168.1.3', 'Mozilla/5.0...', NOW()),
(4, 1, 4, 'lesson', 1, 'completed', 'Student completed lesson: Welcome to the Course', '192.168.1.3', 'Mozilla/5.0...', NOW());

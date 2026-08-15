-- ============================================================
-- JobConnect - Job Board & Recruitment Portal Database Schema
-- Database: job_portal
-- ============================================================

CREATE DATABASE IF NOT EXISTS `job_portal` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `job_portal`;

-- --------------------------------------------------------
-- Table: users
-- --------------------------------------------------------
DROP TABLE IF EXISTS `saved_jobs`;
DROP TABLE IF EXISTS `applications`;
DROP TABLE IF EXISTS `jobs`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `profiles`;
DROP TABLE IF EXISTS `password_resets`;
DROP TABLE IF EXISTS `otp_verification`;
DROP TABLE IF EXISTS `users`;

CREATE TABLE `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `full_name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(120) NOT NULL UNIQUE,
  `password_hash` VARCHAR(255) NOT NULL,
  `phone` VARCHAR(20) NOT NULL,
  `role` ENUM('seeker', 'recruiter', 'admin') NOT NULL DEFAULT 'seeker',
  `is_verified` TINYINT(1) NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_users_email` (`email`),
  INDEX `idx_users_role` (`role`),
  INDEX `idx_users_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: otp_verification
-- --------------------------------------------------------
CREATE TABLE `otp_verification` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `otp_code` VARCHAR(6) NOT NULL,
  `otp_hash` VARCHAR(255) NOT NULL,
  `attempts` INT NOT NULL DEFAULT 0,
  `expires_at` DATETIME NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  INDEX `idx_otp_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: password_resets
-- --------------------------------------------------------
CREATE TABLE `password_resets` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `email` VARCHAR(120) NOT NULL,
  `token` VARCHAR(100) NOT NULL,
  `expires_at` DATETIME NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_pwd_email` (`email`),
  INDEX `idx_pwd_token` (`token`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: profiles
-- --------------------------------------------------------
CREATE TABLE `profiles` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL UNIQUE,
  `company_name` VARCHAR(120) DEFAULT NULL,
  `headline` VARCHAR(150) DEFAULT NULL,
  `bio` TEXT DEFAULT NULL,
  `profile_pic` VARCHAR(255) DEFAULT NULL,
  `resume_file` VARCHAR(255) DEFAULT NULL,
  `skills` TEXT DEFAULT NULL,
  `education` TEXT DEFAULT NULL,
  `experience` TEXT DEFAULT NULL,
  `location` VARCHAR(100) DEFAULT NULL,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: categories
-- --------------------------------------------------------
CREATE TABLE `categories` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL UNIQUE,
  `slug` VARCHAR(100) NOT NULL UNIQUE,
  `icon_class` VARCHAR(50) DEFAULT 'fas fa-briefcase',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: jobs
-- --------------------------------------------------------
CREATE TABLE `jobs` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `recruiter_id` INT NOT NULL,
  `category_id` INT NOT NULL,
  `title` VARCHAR(150) NOT NULL,
  `company_name` VARCHAR(120) NOT NULL,
  `location` VARCHAR(100) NOT NULL,
  `job_type` ENUM('Full-Time', 'Part-Time', 'Remote', 'Contract', 'Internship') NOT NULL DEFAULT 'Full-Time',
  `experience_level` ENUM('Entry Level', 'Mid Level', 'Senior Level', 'Lead / Executive') NOT NULL DEFAULT 'Mid Level',
  `salary_min` DECIMAL(10,2) DEFAULT NULL,
  `salary_max` DECIMAL(10,2) DEFAULT NULL,
  `description` TEXT NOT NULL,
  `responsibilities` TEXT DEFAULT NULL,
  `requirements` TEXT DEFAULT NULL,
  `benefits` TEXT DEFAULT NULL,
  `skills_required` VARCHAR(255) DEFAULT NULL,
  `deadline` DATE NOT NULL,
  `status` ENUM('active', 'closed', 'pending') NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`recruiter_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE RESTRICT,
  INDEX `idx_job_title` (`title`),
  INDEX `idx_job_location` (`location`),
  INDEX `idx_job_category` (`category_id`),
  INDEX `idx_job_type` (`job_type`),
  INDEX `idx_job_status` (`status`),
  INDEX `idx_job_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: applications
-- --------------------------------------------------------
CREATE TABLE `applications` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `job_id` INT NOT NULL,
  `seeker_id` INT NOT NULL,
  `resume_file` VARCHAR(255) NOT NULL,
  `cover_letter` TEXT DEFAULT NULL,
  `status` ENUM('pending', 'shortlisted', 'accepted', 'rejected') NOT NULL DEFAULT 'pending',
  `applied_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY `unique_job_seeker` (`job_id`, `seeker_id`),
  FOREIGN KEY (`job_id`) REFERENCES `jobs` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`seeker_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  INDEX `idx_app_job` (`job_id`),
  INDEX `idx_app_seeker` (`seeker_id`),
  INDEX `idx_app_status` (`status`),
  INDEX `idx_app_date` (`applied_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: saved_jobs
-- --------------------------------------------------------
CREATE TABLE `saved_jobs` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `job_id` INT NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `unique_saved_job` (`user_id`, `job_id`),
  FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`job_id`) REFERENCES `jobs` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- SAMPLE DATA SEEDING
-- Default password for all seed accounts is: password123
-- Hash: $2y$10$YQXVPRj5AgtEAYrTIIKlbOOxYvvUa94ehDEfldGFsjEpNLmsEZ4Xy
-- ============================================================

-- 1. Insert Default Categories
INSERT INTO `categories` (`id`, `name`, `slug`, `icon_class`) VALUES
(1, 'Software & IT', 'software-it', 'fas fa-code'),
(2, 'Data & Analytics', 'data-analytics', 'fas fa-chart-line'),
(3, 'Design & Creative', 'design-creative', 'fas fa-paint-brush'),
(4, 'Marketing & Sales', 'marketing-sales', 'fas fa-bullhorn'),
(5, 'Finance & Accounting', 'finance-accounting', 'fas fa-calculator'),
(6, 'Human Resources', 'human-resources', 'fas fa-users'),
(7, 'Customer Support', 'customer-support', 'fas fa-headset');

-- 2. Insert Default Users (Admin, Recruiter, Seeker)
INSERT INTO `users` (`id`, `full_name`, `email`, `password_hash`, `phone`, `role`, `is_verified`, `is_active`) VALUES
(1, 'System Admin', 'admin@jobconnect.com', '$2y$10$YQXVPRj5AgtEAYrTIIKlbOOxYvvUa94ehDEfldGFsjEpNLmsEZ4Xy', '+1-555-0199', 'admin', 1, 1),
(2, 'TechCorp Recruiter', 'recruiter@techcorp.com', '$2y$10$YQXVPRj5AgtEAYrTIIKlbOOxYvvUa94ehDEfldGFsjEpNLmsEZ4Xy', '+1-555-0244', 'recruiter', 1, 1),
(3, 'John Doe', 'seeker@example.com', '$2y$10$YQXVPRj5AgtEAYrTIIKlbOOxYvvUa94ehDEfldGFsjEpNLmsEZ4Xy', '+1-555-0388', 'seeker', 1, 1),
(4, 'Sarah Connor', 'sarah.recruiter@apex.com', '$2y$10$YQXVPRj5AgtEAYrTIIKlbOOxYvvUa94ehDEfldGFsjEpNLmsEZ4Xy', '+1-555-0411', 'recruiter', 1, 1);

-- 3. Insert Profiles for Users
INSERT INTO `profiles` (`user_id`, `company_name`, `headline`, `bio`, `skills`, `education`, `experience`, `location`) VALUES
(1, 'JobConnect Inc.', 'Platform Administrator', 'Managing platform operations and security.', 'System Architecture, Security, MySQL', 'B.S. Computer Science', '8+ Years', 'New York, USA'),
(2, 'TechCorp Solutions', 'Senior Technical Recruiter', 'Hiring top tier talent for cloud & full-stack development roles.', 'Tech Hiring, Sourcing, Interviewing', 'B.A. Communications', '5 Years', 'San Francisco, CA'),
(3, NULL, 'Full Stack Web Developer', 'Passionate software engineer experienced with PHP, MySQL, and JavaScript.', 'PHP, MySQL, JavaScript, HTML5, CSS3, Bootstrap', 'B.Tech in Computer Engineering', '2 Years Full Stack Dev', 'Austin, TX'),
(4, 'Apex Innovations', 'Talent Acquisition Manager', 'Connecting innovators with high-impact engineering careers.', 'Recruitment, HR Analytics', 'M.B.A. HR', '6 Years', 'Chicago, IL');

-- 4. Insert Sample Jobs
INSERT INTO `jobs` (`id`, `recruiter_id`, `category_id`, `title`, `company_name`, `location`, `job_type`, `experience_level`, `salary_min`, `salary_max`, `description`, `responsibilities`, `requirements`, `benefits`, `skills_required`, `deadline`, `status`) VALUES
(1, 2, 1, 'Senior Senior PHP / Laravel Engineer', 'TechCorp Solutions', 'San Francisco, CA (Remote)', 'Full-Time', 'Senior Level', 95000.00, 125000.00, 
'We are seeking an experienced Senior PHP Engineer to design scalable web applications and REST APIs.',
'• Architect scalable back-end databases and PHP services.\n• Optimize SQL queries for high volume traffic.\n• Collaborate with front-end teams.',
'• 5+ years experience with PHP 8+ and MySQL.\n• Strong grasp of Object-Oriented Design and RESTful API standards.\n• Proficient with Git and Linux.',
'• Health, Dental & Vision insurance\n• 401(k) matching\n• Remote flexibility',
'PHP, MySQL, REST API, Git, OOP', '2026-11-30', 'active'),

(2, 2, 1, 'Full-Time Web Developer', 'TechCorp Solutions', 'Austin, TX', 'Full-Time', 'Mid Level', 70000.00, 90000.00,
'Join our core engineering team building high-performance web portals and interactive dashboards.',
'• Build dynamic UI elements using JavaScript and HTML5/Bootstrap.\n• Implement secure PHP backend logic.\n• Perform code reviews and debugging.',
'• 2+ years of professional web development experience.\n• Expertise in PHP, MySQL, Bootstrap, and Fetch API / AJAX.\n• Good communication skills.',
'• Flexible working hours\n• Learning stipend\n• Paid time off',
'PHP, HTML5, CSS3, Bootstrap 5, AJAX', '2026-12-15', 'active'),

(3, 4, 2, 'Lead Data Analyst', 'Apex Innovations', 'New York, USA', 'Full-Time', 'Senior Level', 110000.00, 140000.00,
'Drive strategic decisions by delivering analytics, statistical models, and interactive dashboard reports.',
'• Analyze large dataset trends and build predictive metrics.\n• Design automated SQL reporting pipelines.\n• Present findings to senior leadership.',
'• Proficient with SQL, Python/R, and Chart.js or Tableau.\n• 4+ years analyzing enterprise business intelligence datasets.',
'• Performance bonus\n• Modern office in Manhattan\n• Stock options',
'SQL, Data Analysis, Chart.js, Python', '2026-10-31', 'active'),

(4, 4, 3, 'UI/UX Product Designer', 'Apex Innovations', 'Chicago, IL (Hybrid)', 'Contract', 'Mid Level', 60000.00, 80000.00,
'Design intuitive user experiences and gorgeous interface mockups for web and mobile platforms.',
'• Conduct user research and wireframe workflows.\n• Create cohesive UI design systems and CSS style guides.\n• Prototype interactive features.',
'• 3+ years UI/UX design experience.\n• Deep knowledge of visual hierarchy, accessibility, and CSS layout.',
'• Competitive contract rate\n• High autonomy project',
'UI/UX, Wireframing, CSS3, Visual Design', '2026-11-15', 'active'),

(5, 2, 4, 'Digital Marketing Specialist', 'TechCorp Solutions', 'Remote', 'Part-Time', 'Entry Level', 40000.00, 55000.00,
'Manage digital ad campaigns, SEO strategies, and content outreach to accelerate growth.',
'• Run Google & Social Media campaigns.\n• Monitor Google Analytics performance metrics.\n• Create engaging blog content.',
'• 1+ year digital marketing experience.\n• Hands-on with SEO, Google Ads, and social media tools.',
'• Remote work freedom\n• Growth opportunities',
'SEO, Digital Marketing, Analytics, Social Media', '2026-12-01', 'active');

-- 5. Insert Sample Applications
INSERT INTO `applications` (`job_id`, `seeker_id`, `resume_file`, `cover_letter`, `status`, `applied_at`) VALUES
(1, 3, 'sample_resume.pdf', 'I am very excited to apply for the Senior PHP Engineer position at TechCorp Solutions. With my strong background in Core PHP, PDO, and MySQL optimization, I am confident I can make immediate contributions to your core architecture.', 'pending', DATE_SUB(NOW(), INTERVAL 2 DAY)),
(2, 3, 'sample_resume.pdf', 'As a passionate Full Stack Web Developer skilled in PHP, Bootstrap 5, and real-time AJAX integrations, this role perfectly matches my career goals.', 'shortlisted', DATE_SUB(NOW(), INTERVAL 5 DAY));

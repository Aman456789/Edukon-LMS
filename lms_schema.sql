-- ============================================================
-- Edukon LMS — Database Schema
-- Database : edukon_db
-- Encoding : utf8mb4_unicode_ci
-- ============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ------------------------------------------------------------
-- Drop tables if they already exist (clean re-import)
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `contact_messages`;
DROP TABLE IF EXISTS `purchases`;
DROP TABLE IF EXISTS `course_topics`;
DROP TABLE IF EXISTS `courses`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `users`;

-- ------------------------------------------------------------
-- Table: users
-- ------------------------------------------------------------
CREATE TABLE `users` (
  `id`            INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  `full_name`     VARCHAR(120)    NOT NULL,
  `email`         VARCHAR(180)    NOT NULL UNIQUE,
  `password_hash` VARCHAR(255)    NOT NULL,
  `role`          ENUM('student','admin') NOT NULL DEFAULT 'student',
  `created_at`    DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Table: categories
-- ------------------------------------------------------------
CREATE TABLE `categories` (
  `id`        INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `name`      VARCHAR(100)  NOT NULL,
  `slug`      VARCHAR(110)  NOT NULL UNIQUE,
  `is_active` TINYINT(1)    NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed: categories
INSERT INTO `categories` (`name`, `slug`, `is_active`) VALUES
  ('Web Development',   'web-development',  1),
  ('Data Science',      'data-science',     1),
  ('UI/UX Design',      'ui-ux-design',     1),
  ('Digital Marketing', 'digital-marketing',1);

-- ------------------------------------------------------------
-- Table: courses
-- ------------------------------------------------------------
CREATE TABLE `courses` (
  `id`           INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  `category_id`  INT UNSIGNED    NOT NULL,
  `title`        VARCHAR(200)    NOT NULL,
  `slug`         VARCHAR(220)    NOT NULL UNIQUE,
  `about_course` TEXT            NOT NULL,
  `price_inr`    DECIMAL(10, 2)  NOT NULL DEFAULT 0.00,
  `image_path`   VARCHAR(300)    NOT NULL DEFAULT 'assets/images/default-course.jpg',
  `status`       ENUM('published','draft') NOT NULL DEFAULT 'published',
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_course_category`
    FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed: courses
INSERT INTO `courses` (`category_id`, `title`, `slug`, `about_course`, `price_inr`, `image_path`, `status`) VALUES
(1, 'Complete HTML & CSS Masterclass',
 'complete-html-css-masterclass',
 'Learn HTML5 and CSS3 from scratch and build beautiful, responsive websites. This course covers everything from basic tags to advanced Flexbox and Grid layouts. Perfect for absolute beginners who want a strong foundation in web development.',
 1499.00, 'assets/images/course-html-css.jpg', 'published'),

(1, 'JavaScript: Zero to Expert',
 'javascript-zero-to-expert',
 'A comprehensive JavaScript course covering ES6+, DOM manipulation, asynchronous programming, Fetch API, and modern best practices. You will build real-world projects including a weather app, a todo list, and a quiz game.',
 2499.00, 'assets/images/course-js.jpg', 'published'),

(1, 'Full-Stack PHP & MySQL',
 'full-stack-php-mysql',
 'Master server-side programming with PHP and MySQL. Topics include procedural PHP, form handling, sessions, file uploads, MVC patterns, and building a complete CRUD application backed by a relational database.',
 3499.00, 'assets/images/course-php.jpg', 'published'),

(2, 'Python for Data Science',
 'python-for-data-science',
 'Start your data science journey with Python. This course covers NumPy, Pandas, Matplotlib, and Seaborn for data analysis and visualization. Real-world datasets are used throughout so you learn practical, job-ready skills.',
 2999.00, 'assets/images/course-python.jpg', 'published'),

(3, 'UI/UX Design Fundamentals',
 'ui-ux-design-fundamentals',
 'Learn the principles of great interface and experience design. Covers design thinking, wireframing, prototyping in Figma, accessibility guidelines, and how to present your work to stakeholders. No design experience required.',
 1999.00, 'assets/images/course-uiux.jpg', 'published'),

(4, 'Digital Marketing Bootcamp',
 'digital-marketing-bootcamp',
 'A practical bootcamp covering SEO, Google Ads, Facebook Ads, email marketing, content strategy, and analytics. Learn how to run campaigns that actually convert and measure results with real data.',
 1799.00, 'assets/images/course-marketing.jpg', 'published');

-- ------------------------------------------------------------
-- Table: course_topics
-- ------------------------------------------------------------
CREATE TABLE `course_topics` (
  `id`          INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `course_id`   INT UNSIGNED  NOT NULL,
  `topic_title` VARCHAR(250)  NOT NULL,
  `sort_order`  SMALLINT      NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_topic_course`
    FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed: course_topics — HTML & CSS Masterclass (course_id = 1)
INSERT INTO `course_topics` (`course_id`, `topic_title`, `sort_order`) VALUES
(1, 'Introduction to the Web & HTML5 Basics', 1),
(1, 'Working with Text, Links, Images & Tables', 2),
(1, 'HTML Forms and Input Validation', 3),
(1, 'CSS Selectors, Box Model & Typography', 4),
(1, 'Layouts with Flexbox', 5),
(1, 'Responsive Design with CSS Grid', 6),
(1, 'CSS Animations & Transitions', 7),
(1, 'Final Project: Build a Portfolio Website', 8);

-- Seed: course_topics — JavaScript (course_id = 2)
INSERT INTO `course_topics` (`course_id`, `topic_title`, `sort_order`) VALUES
(2, 'JavaScript Fundamentals: Variables, Types & Operators', 1),
(2, 'Functions, Scope & Closures', 2),
(2, 'DOM Manipulation & Events', 3),
(2, 'ES6+: Arrow Functions, Destructuring, Spread', 4),
(2, 'Asynchronous JS: Callbacks, Promises, Async/Await', 5),
(2, 'Fetch API & Working with REST APIs', 6),
(2, 'Error Handling & Debugging', 7),
(2, 'Project: Build a Real-Time Weather App', 8);

-- Seed: course_topics — PHP & MySQL (course_id = 3)
INSERT INTO `course_topics` (`course_id`, `topic_title`, `sort_order`) VALUES
(3, 'PHP Syntax, Variables & Data Types', 1),
(3, 'Control Flow: if/else, loops, switch', 2),
(3, 'Functions & File Includes', 3),
(3, 'Working with Forms & Superglobals', 4),
(3, 'PHP Sessions & Cookies', 5),
(3, 'MySQL & MySQLi: Connecting and Querying', 6),
(3, 'Prepared Statements & SQL Injection Prevention', 7),
(3, 'CRUD Application: Full Build-Along', 8);

-- Seed: course_topics — Python (course_id = 4)
INSERT INTO `course_topics` (`course_id`, `topic_title`, `sort_order`) VALUES
(4, 'Python Installation & Jupyter Notebooks', 1),
(4, 'Python Basics: Variables, Loops, Functions', 2),
(4, 'NumPy: Arrays & Vectorised Operations', 3),
(4, 'Pandas: DataFrames, Filtering & Grouping', 4),
(4, 'Data Cleaning & Handling Missing Values', 5),
(4, 'Data Visualisation with Matplotlib & Seaborn', 6),
(4, 'Exploratory Data Analysis (EDA) on Real Datasets', 7),
(4, 'Capstone Project: Analysing a Kaggle Dataset', 8);

-- Seed: course_topics — UI/UX (course_id = 5)
INSERT INTO `course_topics` (`course_id`, `topic_title`, `sort_order`) VALUES
(5, 'Introduction to Design Thinking', 1),
(5, 'User Research: Interviews & Personas', 2),
(5, 'Information Architecture & User Flows', 3),
(5, 'Wireframing: Low to High Fidelity', 4),
(5, 'Prototyping in Figma', 5),
(5, 'Visual Design: Colour, Typography & Grids', 6),
(5, 'Accessibility & Inclusive Design', 7),
(5, 'Portfolio Presentation & Case Studies', 8);

-- Seed: course_topics — Digital Marketing (course_id = 6)
INSERT INTO `course_topics` (`course_id`, `topic_title`, `sort_order`) VALUES
(6, 'Foundations of Digital Marketing', 1),
(6, 'Search Engine Optimisation (SEO) Fundamentals', 2),
(6, 'Google Ads: Search & Display Campaigns', 3),
(6, 'Meta (Facebook & Instagram) Advertising', 4),
(6, 'Email Marketing & Automation', 5),
(6, 'Content Marketing & Copywriting', 6),
(6, 'Web Analytics with Google Analytics 4', 7),
(6, 'Building & Presenting a Full Marketing Campaign', 8);

-- ------------------------------------------------------------
-- Table: purchases
-- ------------------------------------------------------------
CREATE TABLE `purchases` (
  `id`             INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  `user_id`        INT UNSIGNED    NOT NULL,
  `course_id`      INT UNSIGNED    NOT NULL,
  `amount_inr`     DECIMAL(10, 2)  NOT NULL,
  `payment_status` ENUM('success','failed','pending') NOT NULL DEFAULT 'success',
  `purchased_at`   DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_user_course` (`user_id`, `course_id`),
  CONSTRAINT `fk_purchase_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_purchase_course`
    FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Table: contact_messages
-- ------------------------------------------------------------
CREATE TABLE `contact_messages` (
  `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`         VARCHAR(120) NOT NULL,
  `email`        VARCHAR(180) NOT NULL,
  `message`      TEXT         NOT NULL,
  `submitted_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
-- ============================================================
-- End of schema
-- ============================================================

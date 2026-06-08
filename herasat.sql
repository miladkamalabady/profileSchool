-- phpMyAdmin SQL Dump
-- version 5.1.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jun 07, 2026 at 01:04 AM
-- Server version: 10.4.24-MariaDB
-- PHP Version: 7.4.29

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `herasat`
--

-- --------------------------------------------------------

--
-- Table structure for table `access_requests`
--

CREATE TABLE `access_requests` (
  `id` int(10) UNSIGNED NOT NULL,
  `letter_number` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'شماره فرم',
  `letter_date` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'تاریخ نامه (شمسی)',
  `subject` enum('hardware','software') COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'موضوع فرم',
  `classification_level` enum('confidential','topSecret') COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'سطح طبقه‌بندی',
  `access_zone` enum('region','province','headquarter') COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'حوزه دسترسی',
  `access_level` enum('normal','user','admin') COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'سطح دسترسی',
  `system_code` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'کد سامانه',
  `system_title` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT 'عنوان سامانه',
  `access_role` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'نقش دسترسی',
  `entry_gateway` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT 'درگاه ورود',
  `username` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT 'نام کاربری',
  `requester_national_code` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'کدملی درخواست‌دهنده',
  `requester_full_name` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT 'نام درخواست‌دهنده',
  `requester_personnel_code` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `requester_position` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `requester_province` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `requester_region` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `requester_mobile` varchar(15) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `manager_national_code` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT 'کدملی مدیر بالادستی',
  `manager_full_name` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `manager_position` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `manager_is_manual` tinyint(1) UNSIGNED NOT NULL DEFAULT 0 COMMENT '1=مدیر به‌صورت دستی وارد شده',
  `status` enum('pending','approved','rejected') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `current_step` tinyint(3) UNSIGNED NOT NULL DEFAULT 0 COMMENT '0=مدیر مستقیم 1=مدیر پروژه 2=حراست',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='درخواست‌های دسترسی';

--
-- Dumping data for table `access_requests`
--

INSERT INTO `access_requests` (`id`, `letter_number`, `letter_date`, `subject`, `classification_level`, `access_zone`, `access_level`, `system_code`, `system_title`, `access_role`, `entry_gateway`, `username`, `requester_national_code`, `requester_full_name`, `requester_personnel_code`, `requester_position`, `requester_province`, `requester_region`, `requester_mobile`, `manager_national_code`, `manager_full_name`, `manager_position`, `status`, `current_step`, `created_at`, `updated_at`) VALUES
(1, '26/06070145', '1405/03/17', 'hardware', 'confidential', 'region', 'admin', 'SYS005', 'سامانه ارزیابی عملکرد', 'ارزیاب', 'https://my.medu.ir', '11111111111', '0534921973', 'میلاد فراهانی', '96304232', 'کارشناس بهبودکیفیت و توسعه برنامه های آموزشی نوین وهوشمند سازی مدارس', 'ستاد', 'فناوری', '09186283451', '1111111111', 'بهامین تختایی', 'معاون فضای مجازی', 'approved', 2, '2026-06-06 22:15:54', '2026-06-06 22:55:24');

-- --------------------------------------------------------

--
-- Table structure for table `access_request_history`
--

CREATE TABLE `access_request_history` (
  `id` int(10) UNSIGNED NOT NULL,
  `request_id` int(10) UNSIGNED NOT NULL,
  `step` tinyint(3) UNSIGNED NOT NULL COMMENT '0=مدیر مستقیم 1=مدیر پروژه 2=حراست',
  `role_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `approver_national_code` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `approver_name` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `action` enum('approved','rejected','returned') COLLATE utf8mb4_unicode_ci NOT NULL,
  `comment` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='تاریخچه بررسی درخواست‌های دسترسی';

--
-- Dumping data for table `access_request_history`
--

INSERT INTO `access_request_history` (`id`, `request_id`, `step`, `role_name`, `approver_national_code`, `approver_name`, `action`, `comment`, `created_at`) VALUES
(2, 1, 0, 'مدیر بالادستی', '1111111111', 'بهامین تختایی', 'approved', 'تایید شدددددددددددد', '2026-06-06 22:49:11'),
(3, 1, 1, 'مدیر پروژه', '2222222222', 'مدیر پروژه تستی', 'approved', '3333333333', '2026-06-06 22:50:32'),
(4, 1, 2, 'مسئول حراست', '3333333333', 'مسئول حراست تستی', 'returned', '', '2026-06-06 22:54:13'),
(5, 1, 1, 'مدیر پروژه', '2222222222', 'مدیر پروژه تستی', 'approved', '4444444', '2026-06-06 22:54:58'),
(6, 1, 2, 'مسئول حراست', '3333333333', 'مسئول حراست تستی', 'approved', '444444444', '2026-06-06 22:55:24');

-- --------------------------------------------------------

--
-- Table structure for table `security_officers`
--

CREATE TABLE `security_officers` (
  `id` int(10) UNSIGNED NOT NULL,
  `zone_type` enum('region','province','headquarter') COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'نوع حوزه',
  `national_code` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'کدملی مسئول حراست',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='مسئولین حراست به تفکیک حوزه';

--
-- Dumping data for table `security_officers`
--

INSERT INTO `security_officers` (`id`, `zone_type`, `national_code`, `created_at`) VALUES
(1, 'region', '3333333333', '2026-06-06 22:05:31'),
(2, 'province', '3333333333', '2026-06-06 22:05:31'),
(3, 'headquarter', '3333333333', '2026-06-06 22:05:31');

-- --------------------------------------------------------

--
-- Table structure for table `systems`
--

CREATE TABLE `systems` (
  `id` int(10) UNSIGNED NOT NULL,
  `code` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'کد یکتای سامانه',
  `name` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'عنوان سامانه',
  `gateway` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'آدرس درگاه ورود',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `manager_nc_region` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'کدملی مدیر پروژه - منطقه',
  `manager_nc_province` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'کدملی مدیر پروژه - استان',
  `manager_nc_headquarter` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'کدملی مدیر پروژه - ستاد'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `systems`
--

INSERT INTO `systems` (`id`, `code`, `name`, `gateway`, `is_active`, `created_at`, `manager_nc_region`, `manager_nc_province`, `manager_nc_headquarter`) VALUES
(1, 'SYS001', 'سامانه جامع مدارس', 'https://my.medu.ir', 1, '2026-06-07 00:46:41', '2222222222', '2222222222', '2222222222'),
(2, 'SYS002', 'سامانه حضور و غیاب', 'https://my.medu.ir', 1, '2026-06-07 00:46:41', '2222222222', '2222222222', '2222222222'),
(3, 'SYS003', 'سامانه پرتال آموزشی', 'https://my.medu.ir', 1, '2026-06-07 00:46:41', '2222222222', '2222222222', '2222222222'),
(4, 'SYS004', 'سامانه مالی و اداری', 'https://my.medu.ir', 1, '2026-06-07 00:46:41', '2222222222', '2222222222', '2222222222'),
(5, 'SYS005', 'سامانه ارزیابی عملکرد', 'https://my.medu.ir', 1, '2026-06-07 00:46:41', '2222222222', '2222222222', '2222222222');

-- --------------------------------------------------------

--
-- Table structure for table `system_roles`
--

CREATE TABLE `system_roles` (
  `id` int(10) UNSIGNED NOT NULL,
  `system_code` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'کد سامانه',
  `role_name` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'عنوان نقش',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `system_roles`
--

INSERT INTO `system_roles` (`id`, `system_code`, `role_name`, `is_active`, `created_at`) VALUES
(1, 'SYS001', 'کاربر عادی', 1, '2026-06-07 00:46:41'),
(2, 'SYS001', 'مدیر مدرسه', 1, '2026-06-07 00:46:41'),
(3, 'SYS001', 'کارشناس آموزشی', 1, '2026-06-07 00:46:41'),
(4, 'SYS001', 'ناظر', 1, '2026-06-07 00:46:41'),
(5, 'SYS002', 'اپراتور ثبت حضور', 1, '2026-06-07 00:46:41'),
(6, 'SYS002', 'مدیر واحد', 1, '2026-06-07 00:46:41'),
(7, 'SYS002', 'گزارش‌گیر', 1, '2026-06-07 00:46:41'),
(8, 'SYS003', 'دانش‌آموز', 1, '2026-06-07 00:46:41'),
(9, 'SYS003', 'معلم', 1, '2026-06-07 00:46:41'),
(10, 'SYS003', 'مدیر محتوا', 1, '2026-06-07 00:46:41'),
(11, 'SYS003', 'ادمین پرتال', 1, '2026-06-07 00:46:41'),
(12, 'SYS004', 'حسابدار', 1, '2026-06-07 00:46:41'),
(13, 'SYS004', 'مدیر مالی', 1, '2026-06-07 00:46:41'),
(14, 'SYS004', 'ناظر مالی', 1, '2026-06-07 00:46:41'),
(15, 'SYS005', 'ارزیاب', 1, '2026-06-07 00:46:41'),
(16, 'SYS005', 'مدیر ارزیابی', 1, '2026-06-07 00:46:41'),
(17, 'SYS005', 'کارشناس', 1, '2026-06-07 00:46:41');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(10) UNSIGNED NOT NULL,
  `national_code` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'کدملی',
  `first_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'نام',
  `last_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'نام خانوادگی',
  `position` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'پست سازمانی',
  `personnel_code` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'کدپرسنلی',
  `province_code` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'کد استان',
  `region_code` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'کد منطقه',
  `mobile` varchar(15) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'موبایل',
  `token` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'توکن جلسه',
  `last_login` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `national_code`, `first_name`, `last_name`, `position`, `personnel_code`, `province_code`, `region_code`, `mobile`, `token`, `last_login`, `created_at`, `updated_at`) VALUES
(1, '0534921973', 'میلاد', 'فراهانی', 'کارشناس بهبودکیفیت و توسعه برنامه های آموزشی نوین وهوشمند سازی مدارس', '96304232', NULL, NULL, '09186283451', '0240a9a28ba8a35b23f345d15fb1833fb8988d44f96b5fd681a44236b8c628d0', '2026-06-07 02:29:39', '2026-06-07 01:02:28', '2026-06-07 02:29:39'),
(2, '1111111111', 'بهامین', 'تختایی', 'معاون فضای مجازی', '96304232', NULL, NULL, '09186283451', '264020f9ba5e5a568e6d7f9a6ce9b971879b972a7d1d579ed58db681b60f27b9', '2026-06-07 02:13:51', '2026-06-07 01:02:28', '2026-06-07 02:13:51'),
(3, '2222222222', 'مدیر پروژه', 'تستی', 'سطح منطقه', '96304232', NULL, NULL, '09186283451', 'ab10ed51390796699d5f6a7c71c55b0c28e3a511df62bf55e904a1b261b3bad7', '2026-06-07 02:24:49', '2026-06-07 01:02:28', '2026-06-07 02:24:49'),
(4, '3333333333', 'مسئول حراست', 'تستی', 'سطح منطقه', '96304232', NULL, NULL, '09186283451', '96b55bf271dca14818f6b8dc44a8a375ef15f442b1a1a88fa1fe206dfcd0fc2d', '2026-06-07 02:25:13', '2026-06-07 01:02:28', '2026-06-07 02:25:13');

-- --------------------------------------------------------

--
-- Table structure for table `user_managers`
--

CREATE TABLE `user_managers` (
  `id` int(10) UNSIGNED NOT NULL,
  `national_code` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'کدملی کاربر',
  `manager_national_code` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'کدملی مدیر بالادستی',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='نگاشت کاربر به مدیر بالادستی';

--
-- Dumping data for table `user_managers`
--

INSERT INTO `user_managers` (`id`, `national_code`, `manager_national_code`, `created_at`) VALUES
(1, '0534921973', '1111111111', '2026-06-06 21:59:20');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `access_requests`
--
ALTER TABLE `access_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_requester` (`requester_national_code`),
  ADD KEY `idx_status` (`status`,`current_step`);

--
-- Indexes for table `access_request_history`
--
ALTER TABLE `access_request_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_request` (`request_id`);

--
-- Indexes for table `security_officers`
--
ALTER TABLE `security_officers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `zone_type` (`zone_type`);

--
-- Indexes for table `systems`
--
ALTER TABLE `systems`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `code` (`code`);

--
-- Indexes for table `system_roles`
--
ALTER TABLE `system_roles`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_system_code` (`system_code`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `national_code` (`national_code`),
  ADD KEY `idx_token` (`token`);

--
-- Indexes for table `user_managers`
--
ALTER TABLE `user_managers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_national_code` (`national_code`),
  ADD KEY `idx_manager` (`manager_national_code`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `access_requests`
--
ALTER TABLE `access_requests`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `access_request_history`
--
ALTER TABLE `access_request_history`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `security_officers`
--
ALTER TABLE `security_officers`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `systems`
--
ALTER TABLE `systems`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `system_roles`
--
ALTER TABLE `system_roles`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `user_managers`
--
ALTER TABLE `user_managers`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `system_roles`
--
ALTER TABLE `system_roles`
  ADD CONSTRAINT `system_roles_ibfk_1` FOREIGN KEY (`system_code`) REFERENCES `systems` (`code`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

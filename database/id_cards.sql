-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 25, 2026 at 09:11 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `id_cards`
--

-- --------------------------------------------------------

--
-- Table structure for table `action_tokens`
--

CREATE TABLE `action_tokens` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `purpose` enum('verify_email','reset_password') NOT NULL,
  `token_hash` char(64) NOT NULL,
  `expires_at` datetime NOT NULL,
  `used_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `cards`
--

CREATE TABLE `cards` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `card_type_id` bigint(20) UNSIGNED NOT NULL,
  `card_number` varchar(32) NOT NULL,
  `verification_hash` char(64) NOT NULL,
  `fields_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`fields_json`)),
  `photo_path` varchar(255) DEFAULT NULL,
  `status` enum('pending','active','suspended','expired','revoked') NOT NULL DEFAULT 'pending',
  `issued_at` datetime DEFAULT NULL,
  `expires_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `cards`
--

INSERT INTO `cards` (`id`, `user_id`, `card_type_id`, `card_number`, `verification_hash`, `fields_json`, `photo_path`, `status`, `issued_at`, `expires_at`, `created_at`, `updated_at`) VALUES
(1, 5, 1, 'CV-6093594DE5', '54692ca55150cda5a8c6fa8cfda8b6fc1b47fd81c155977026d5a6150e5465cd', '{\"full_name\":\"Rahul Pale\",\"phone\":\"09325887562\",\"roll_no\":\"abcd\",\"course\":\"AASST prof\"}', '756e8f0b3ba061a2e1e5a82d870f5a93df1471ac.jpg', 'revoked', NULL, NULL, '2026-12-25 12:22:15', '2026-12-25 13:26:04'),
(2, 5, 1, 'CV-593CF629FF', '7901f68c9047779b9f9506efcc2ab7ac6f373e47a5d87e1442abffadef52e40b', '{\"full_name\":\"Rahul Pale\",\"phone\":\"09325887562\",\"roll_no\":\"ac\",\"course\":\"sc\"}', 'af329957705dd1b81da1706eb5f8e44227a59a2d.jpg', 'pending', NULL, NULL, '2026-12-25 12:42:35', '2026-12-25 13:26:04'),
(3, 46, 1, 'CV-35F7C37AC7', 'e505942ce61a8c542ff7cef6657b042e7a9f98d43ac279b5724c12c34250aace', '{\"full_name\":\"Rohan Pale\",\"phone\":\"23222242\",\"roll_no\":\"Intern\",\"course\":\"dz\"}', '4bc402f4b4e4088b7381ddf31278bb693dca0970.jpg', 'revoked', NULL, NULL, '2026-12-25 12:44:34', '2026-12-25 13:26:04'),
(4, 46, 1, 'CV-BFDA61EF81', '02c971fe83183c36350fd875b953c08ed78bf5c050bb0c7ce0cc38306c43c3d8', '{\"full_name\":\"Rahul Pale\",\"phone\":\"1234567889\",\"roll_no\":\"Google\",\"course\":\"CEO\"}', '4dc2072c256e36770c37b1350c4c9a2db667a0b8.jpg', 'revoked', NULL, NULL, '2026-12-25 13:06:10', '2026-12-25 13:26:04'),
(5, 46, 1, 'CV-F8FA407456', '8f6034eee20e38b527a32f18fa7eb430f90d699ea74a16fa8a750fa6eec68ce0', '{\"full_name\":\"Rahul Pale\",\"phone\":\"1234567889\",\"roll_no\":\"Google\",\"course\":\"CEO\"}', '296f6f0f663f78fcb795203627a920f0d0315e84.jpg', 'revoked', NULL, NULL, '2026-12-25 13:16:18', '2026-12-25 13:26:24'),
(6, 46, 1, 'CV-8DD43281AA', '377c8132dcf0b82336d23d489641e874a6578e2eb8f81c9f3825fa33e9877fb2', '{\"full_name\":\"Rahul Pale\",\"roll_no\":\"12\",\"course\":\"c\",\"year\":\"2027-2028\",\"phone\":\"23\"}', '7d57ddd16eb59660bbd5b1bc6e5b1584db868879.png', 'revoked', NULL, NULL, '2026-12-25 13:26:24', '2026-12-25 13:36:49'),
(7, 46, 1, 'CV-CCFF7F8576', 'fcb082343359905956ad4266f0b0093bfbb6bfaf1a1c31cd15dad215bf624560', '{\"full_name\":\"Rahul Pale\",\"roll_no\":\"12\",\"course\":\"DATA ENGINEERING\",\"year\":\"2026-2027\",\"phone\":\"949444944449\"}', '1272bd428e3b1a8360e36cd87c0eabd268512ce9.jpg', 'pending', NULL, NULL, '2026-12-25 13:36:49', '2026-12-25 13:36:49');

-- --------------------------------------------------------

--
-- Table structure for table `card_types`
--

CREATE TABLE `card_types` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `fields_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`fields_json`)),
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `card_types`
--

INSERT INTO `card_types` (`id`, `name`, `fields_json`, `active`, `created_at`) VALUES
(1, 'Student ID', '[{\"key\":\"full_name\",\"label\":\"Full Name\",\"type\":\"text\",\"required\":true,\"card\":true,\"public\":true},{\"key\":\"roll_no\",\"label\":\"Roll No.\",\"type\":\"text\",\"required\":true,\"card\":true,\"public\":true},{\"key\":\"course\",\"label\":\"Course\",\"type\":\"text\",\"required\":true,\"card\":true,\"public\":true},{\"key\":\"year\",\"label\":\"Academic Year\",\"type\":\"text\",\"required\":true,\"card\":true,\"public\":false},{\"key\":\"phone\",\"label\":\"Phone\",\"type\":\"tel\",\"required\":false,\"card\":false,\"public\":false}]', 1, '2026-12-25 12:21:06');

-- --------------------------------------------------------

--
-- Table structure for table `student_card_types`
--

CREATE TABLE `student_card_types` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `institution_name` varchar(200) NOT NULL,
  `institution_address` text NOT NULL,
  `logo_path` varchar(255) DEFAULT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `student_card_types`
--

INSERT INTO `student_card_types` (`id`, `name`, `institution_name`, `institution_address`, `logo_path`, `active`, `created_at`) VALUES
(1, 'Standard Student ID', 'SADHU VASWANI INSTITUTE OF MANAGEMENT STUDIES FOR GIRLS', '6, KOREGAON ROAD, PUNE-411001', NULL, 1, '2026-12-25 12:39:51');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `email` varchar(190) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('user','admin') NOT NULL DEFAULT 'user',
  `email_verified_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `email`, `password_hash`, `role`, `email_verified_at`, `created_at`) VALUES
(1, 'shirsedhananjay@gmail.com', '$2y$10$.QYnQx3QX1t2ieKfa1qizu9mYDNIIDmvfHl/RAFNblFoN1zDeXNPG', 'admin', '2026-12-25 06:51:17', '2026-12-25 12:21:17'),
(5, 'rahulpale001@gmail.com', '$2y$10$0i56c8Fjzbk9ug9DpgFHa.ceom1cD3SO8AODKDIpZ6ISfkhp3dgoy', 'user', '2026-12-25 06:51:37', '2026-12-25 12:21:37'),
(46, 'rahulpale021@gmail.com', '$2y$10$auMWXWyjes3p4vaPni2W.uiQj3osOLOJPYWQZ.xuh.IsqcDQx77Oq', 'user', '2026-12-25 07:14:03', '2026-12-25 12:44:03');

-- --------------------------------------------------------

--
-- Table structure for table `verification_events`
--

CREATE TABLE `verification_events` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `card_id` bigint(20) UNSIGNED NOT NULL,
  `outcome` enum('valid','invalid') NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `action_tokens`
--
ALTER TABLE `action_tokens`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `token_hash` (`token_hash`),
  ADD KEY `tokens_user_fk` (`user_id`),
  ADD KEY `tokens_expiry_idx` (`expires_at`);

--
-- Indexes for table `cards`
--
ALTER TABLE `cards`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `card_number` (`card_number`),
  ADD UNIQUE KEY `verification_hash` (`verification_hash`),
  ADD KEY `cards_type_fk` (`card_type_id`),
  ADD KEY `cards_status_idx` (`status`),
  ADD KEY `cards_owner_idx` (`user_id`);

--
-- Indexes for table `card_types`
--
ALTER TABLE `card_types`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `student_card_types`
--
ALTER TABLE `student_card_types`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `verification_events`
--
ALTER TABLE `verification_events`
  ADD PRIMARY KEY (`id`),
  ADD KEY `events_card_fk` (`card_id`),
  ADD KEY `events_created_idx` (`created_at`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `action_tokens`
--
ALTER TABLE `action_tokens`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `cards`
--
ALTER TABLE `cards`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `card_types`
--
ALTER TABLE `card_types`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `student_card_types`
--
ALTER TABLE `student_card_types`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=128;

--
-- AUTO_INCREMENT for table `verification_events`
--
ALTER TABLE `verification_events`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `action_tokens`
--
ALTER TABLE `action_tokens`
  ADD CONSTRAINT `tokens_user_fk` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `cards`
--
ALTER TABLE `cards`
  ADD CONSTRAINT `cards_type_fk` FOREIGN KEY (`card_type_id`) REFERENCES `card_types` (`id`),
  ADD CONSTRAINT `cards_user_fk` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `verification_events`
--
ALTER TABLE `verification_events`
  ADD CONSTRAINT `events_card_fk` FOREIGN KEY (`card_id`) REFERENCES `cards` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

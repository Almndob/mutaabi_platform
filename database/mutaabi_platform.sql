-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: 12 أكتوبر 2025 الساعة 18:51
-- إصدار الخادم: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `mutaabi_platform`
--

-- --------------------------------------------------------

--
-- بنية الجدول `messages`
--

CREATE TABLE `messages` (
  `message_id` int(11) NOT NULL,
  `sender_id` int(11) NOT NULL,
  `receiver_id` int(11) NOT NULL,
  `message_content` text NOT NULL,
  `attachment_url` varchar(255) DEFAULT NULL,
  `timestamp` timestamp NOT NULL DEFAULT current_timestamp(),
  `is_read` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- إرجاع أو استيراد بيانات الجدول `messages`
--

INSERT INTO `messages` (`message_id`, `sender_id`, `receiver_id`, `message_content`, `attachment_url`, `timestamp`, `is_read`) VALUES
(1, 1, 3, 'Hello Supervisor, I have a question about the task.', NULL, '2025-10-11 16:51:44', 0),
(2, 3, 1, 'Hi Ali, sure, please clarify your question.', NULL, '2025-10-11 16:51:44', 0),
(3, 2, 4, 'Good morning, I submitted my report.', NULL, '2025-10-11 16:51:44', 0),
(4, 4, 2, 'Thanks Sara, I will review it.', NULL, '2025-10-11 16:51:44', 0),
(5, 1, 3, 'ok', NULL, '2025-10-11 17:04:20', 0),
(6, 3, 1, 'Hi, show me what did you do?', NULL, '2025-10-12 15:30:29', 1),
(7, 3, 1, 'Hi, show me what did you do?', NULL, '2025-10-12 15:31:01', 0),
(8, 4, 2, 'Your work is good', NULL, '2025-10-12 16:21:05', 0);

-- --------------------------------------------------------

--
-- بنية الجدول `reports`
--

CREATE TABLE `reports` (
  `report_id` int(11) NOT NULL,
  `trainee_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `file_url` varchar(255) NOT NULL,
  `submission_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` enum('submitted','in_review','approved','needs_revision') DEFAULT 'submitted',
  `supervisor_comment` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- إرجاع أو استيراد بيانات الجدول `reports`
--

INSERT INTO `reports` (`report_id`, `trainee_id`, `title`, `file_url`, `submission_date`, `status`, `supervisor_comment`) VALUES
(1, 1, 'Weekly Report 1', 'uploads/reports/sample_report.pdf', '2025-10-11 16:51:44', 'in_review', 'we will review it soon'),
(2, 2, 'Weekly Report 1', 'uploads/reports/sample_report.pdf', '2025-10-11 16:51:44', 'approved', 'Done'),
(3, 1, 'ss', 'uploads/reports/c9fb18187395d92a.docx', '2025-10-11 17:05:16', 'needs_revision', 'ok');

-- --------------------------------------------------------

--
-- بنية الجدول `tasks`
--

CREATE TABLE `tasks` (
  `task_id` int(11) NOT NULL,
  `trainee_id` int(11) NOT NULL,
  `supervisor_id` int(11) NOT NULL,
  `task_description` text NOT NULL,
  `status` enum('pending','completed') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `completed_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- إرجاع أو استيراد بيانات الجدول `tasks`
--

INSERT INTO `tasks` (`task_id`, `trainee_id`, `supervisor_id`, `task_description`, `status`, `created_at`, `completed_at`) VALUES
(1, 1, 3, 'Complete the project documentation.', 'completed', '2025-10-11 16:51:44', '2025-10-11 17:06:24'),
(2, 2, 4, 'Prepare presentation slides for the weekly meeting.', 'completed', '2025-10-11 16:51:44', NULL),
(4, 2, 4, 'Create a new web page for Sign up page', 'pending', '2025-10-12 16:20:16', NULL);

-- --------------------------------------------------------

--
-- بنية الجدول `trainees_supervisors`
--

CREATE TABLE `trainees_supervisors` (
  `assignment_id` int(11) NOT NULL,
  `trainee_id` int(11) NOT NULL,
  `supervisor_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- إرجاع أو استيراد بيانات الجدول `trainees_supervisors`
--

INSERT INTO `trainees_supervisors` (`assignment_id`, `trainee_id`, `supervisor_id`) VALUES
(1, 1, 3),
(2, 2, 4);

-- --------------------------------------------------------

--
-- بنية الجدول `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `full_name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('trainee','supervisor','admin') NOT NULL,
  `university_id` varchar(50) DEFAULT NULL,
  `training_entity` varchar(255) DEFAULT NULL,
  `position` varchar(255) DEFAULT NULL,
  `avatar_url` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `last_login` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- إرجاع أو استيراد بيانات الجدول `users`
--

INSERT INTO `users` (`user_id`, `full_name`, `email`, `password`, `role`, `university_id`, `training_entity`, `position`, `avatar_url`, `created_at`, `last_login`) VALUES
(1, 'Ali Al-Saadi', 'ali@example.com', '$2y$10$wXEfky/2sGCLJiWsEBDa5uGGkPo5X8t7ODDnB5g9KTFWo9QqSiCBy', 'trainee', 'UNI001', 'Training Center A', NULL, NULL, '2025-10-11 16:51:44', '2025-10-11 17:02:32'),
(2, 'Sara Ahmed', 'sara@example.com', '$2y$10$HPI0qPFmKX9aT.wIBTTIxeu58v/VGCqY4EtbTm4PylVcdXg9Xizjy', 'trainee', 'UNI002', 'Training Center B', NULL, 'uploads/avatars/2_صورة2.png', '2025-10-11 16:51:44', '2025-10-12 16:21:49'),
(3, 'Mohammed Al-Farouq', 'mohammed@example.com', '$2y$10$9eXr4EIJhtpRPEodVnp9o.kElHV0ifs4ow9fVK7r4D/2PFgQmHWkO', 'supervisor', NULL, NULL, 'Team Lead', NULL, '2025-10-11 16:51:44', '2025-10-12 16:45:19'),
(4, 'Fatima Al-Harbi', 'fatima@example.com', '$2y$10$7nfItdTaj/XJVvSItUsDEO888VS1abX9lxMgriS7HTfP8YwkkA4uW', 'supervisor', NULL, NULL, 'Project Supervisor', NULL, '2025-10-11 16:51:44', '2025-10-12 16:19:29');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `messages`
--
ALTER TABLE `messages`
  ADD PRIMARY KEY (`message_id`),
  ADD KEY `sender_id` (`sender_id`),
  ADD KEY `receiver_id` (`receiver_id`);

--
-- Indexes for table `reports`
--
ALTER TABLE `reports`
  ADD PRIMARY KEY (`report_id`),
  ADD KEY `trainee_id` (`trainee_id`);

--
-- Indexes for table `tasks`
--
ALTER TABLE `tasks`
  ADD PRIMARY KEY (`task_id`),
  ADD KEY `trainee_id` (`trainee_id`),
  ADD KEY `supervisor_id` (`supervisor_id`);

--
-- Indexes for table `trainees_supervisors`
--
ALTER TABLE `trainees_supervisors`
  ADD PRIMARY KEY (`assignment_id`),
  ADD UNIQUE KEY `trainee_id` (`trainee_id`,`supervisor_id`),
  ADD KEY `supervisor_id` (`supervisor_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `university_id` (`university_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `messages`
--
ALTER TABLE `messages`
  MODIFY `message_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `reports`
--
ALTER TABLE `reports`
  MODIFY `report_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `tasks`
--
ALTER TABLE `tasks`
  MODIFY `task_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `trainees_supervisors`
--
ALTER TABLE `trainees_supervisors`
  MODIFY `assignment_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- قيود الجداول المُلقاة.
--

--
-- قيود الجداول `messages`
--
ALTER TABLE `messages`
  ADD CONSTRAINT `messages_ibfk_1` FOREIGN KEY (`sender_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `messages_ibfk_2` FOREIGN KEY (`receiver_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- قيود الجداول `reports`
--
ALTER TABLE `reports`
  ADD CONSTRAINT `reports_ibfk_1` FOREIGN KEY (`trainee_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- قيود الجداول `tasks`
--
ALTER TABLE `tasks`
  ADD CONSTRAINT `tasks_ibfk_1` FOREIGN KEY (`trainee_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `tasks_ibfk_2` FOREIGN KEY (`supervisor_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- قيود الجداول `trainees_supervisors`
--
ALTER TABLE `trainees_supervisors`
  ADD CONSTRAINT `trainees_supervisors_ibfk_1` FOREIGN KEY (`trainee_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `trainees_supervisors_ibfk_2` FOREIGN KEY (`supervisor_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

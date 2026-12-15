-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 14, 2026 at 04:31 PM
-- Server version: 10.11.19-MariaDB
-- PHP Version: 8.3.37

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `smart_campus_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `locations`
--

CREATE TABLE `locations` (
  `location_id` int(11) NOT NULL,
  `location_name` varchar(150) NOT NULL,
  `category` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `building_or_area` varchar(150) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `locations`
--

INSERT INTO `locations` (`location_id`, `location_name`, `category`, `description`, `building_or_area`) VALUES
(1, 'The Hub', 'food', 'A campus dining destination where students can take a break and enjoy food between activities.', 'Campus dining area'),
(2, 'Subway', 'food', 'A sandwich restaurant option for students looking for a quick meal on campus.', 'U-Plaza Entrepreneurship Street'),
(3, 'The Chicken Guy', 'food', 'A casual dining option for students who want a chicken-based meal.', 'Campus dining area'),
(4, 'KFC', 'food', 'A familiar fast-food option for a quick meal during your campus day.', 'Campus dining area'),
(5, 'Q-Bistro', 'food', 'A dining option for students who want a place to eat between classes.', 'Campus dining area'),
(6, 'Cinnamon Café', 'food', 'A campus café option for refreshments and a break from your studies.', 'Campus dining area'),
(7, 'Starbucks', 'food', 'Search for Starbucks and check its current campus availability before visiting.', 'Campus area — confirm current location'),
(8, 'myNEWS', 'shops', 'A convenience store for everyday essentials and quick purchases.', 'U-Plaza Entrepreneurship Street'),
(9, 'BilaBila Mart', 'shops', 'A convenient stop for everyday items and quick shopping.', 'Campus convenience store'),
(10, 'U-Shop', 'shops', 'A campus shopping destination for useful everyday items. Check locally for the current range of products.', 'U-Plaza Entrepreneurship Street'),
(11, 'U-Print', 'shops', 'A directory entry for students looking for printing-related services. Confirm the current service location on campus.', 'Campus service area'),
(12, 'MSU Eye Centre', 'facilities', 'An eye-care facility listed among MSU\'s campus commercial and service destinations.', 'U-Plaza Entrepreneurship Street'),
(13, 'Main Campus', 'facilities', 'Explore the main university campus and plan your next stop around the university.', 'MSU Shah Alam'),
(14, 'Smoke-Free Campus', 'facilities', 'A campus-wide health and wellbeing initiative. Follow university signs and current campus rules.', 'University campus'),
(15, 'MSU Medical Centre', 'facilities', 'A medical facility associated with MSU. Confirm the service you need and its current entrance before travelling.', 'MSU campus area'),
(16, 'Futsal Court', 'sports', 'A sports facility for futsal and physical activity. Check booking and access arrangements before use.', 'Campus sports facilities'),
(17, 'U-Square Court', 'sports', 'An outdoor student activity space. Check campus arrangements for events and sports use.', 'U-Square area'),
(18, 'Swimming Pool', 'sports', 'A swimming facility. Verify opening hours, access and any booking requirements before visiting.', 'Campus sports facilities'),
(19, 'Residence Gymnasium', 'sports', 'A gymnasium facility associated with the Residence. Check access arrangements and opening hours.', 'The Residence'),
(20, 'Management Tower Gym', 'sports', 'A gymnasium listed in MSU\'s fitness facilities. Confirm access eligibility before visiting.', 'Management Tower, Level 4'),
(21, 'Xtreme Park', 'sports', 'A recreational destination to look up when exploring sports and activities around MSU.', 'Campus recreation area'),
(22, 'Open-Air Car Park', 'parking', 'An open-air parking option. Follow posted parking rules and check whether a season sticker is required.', 'Open parking area under the highway bridge'),
(23, 'Management Tower Parking', 'parking', 'A covered parking facility. Follow on-site signs and any university parking requirements.', 'Management Tower basement'),
(24, 'OKU Parking', 'parking', 'Accessible parking bays for eligible users. Please keep these designated spaces clear for those who need them.', 'Designated accessible parking bays'),
(25, 'SCD Reception', 'student', 'A reception area for students seeking information about the relevant student services.', 'Student services area'),
(26, 'Student Lounge', 'student', 'A space for students to relax between classes or take a short break.', 'Student services area'),
(27, 'Discussion Room', 'student', 'A discussion space that may be useful for collaborative study and group conversations. Check booking rules.', 'Student services area'),
(28, 'Student Support Centre', 'student', 'A student support destination. Contact the university to confirm the service you need and its location.', 'Student services area'),
(29, 'Counselling Rooms', 'student', 'A counselling-related facility. Check appointment arrangements and contact the appropriate university office.', 'Student services area'),
(30, 'Green Screen Studio', 'student', 'A green-screen space listed among MSU student facilities, suitable for media-related activities where access is permitted.', 'Student services area'),
(31, 'Student Unwinding Space', 'student', 'A designated place to unwind and take a break from academic activities.', 'Student services area'),
(32, 'Self-Service Laundry', 'student', 'A laundry facility for student convenience. Check operating instructions and payment requirements on site.', 'Residence area'),
(33, 'Courier & Dry Cleaning', 'student', 'A service listing for courier and dry-cleaning needs. Confirm current availability and operating hours.', 'Residence area'),
(34, 'Residence Lounge', 'student', 'A shared lounge space associated with the student residence.', 'The Residence'),
(35, 'Sky Terrace', 'student', 'A terrace space listed among the Residence facilities. Follow posted access and safety requirements.', 'Residence area'),
(36, 'International Student Seminar Room', 'student', 'A seminar room associated with international student facilities. Check room access and scheduling.', 'International student services area'),
(37, 'International Student Waiting Area', 'student', 'A waiting area associated with international student services.', 'International student services area');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `student_id` varchar(30) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('student','admin') NOT NULL DEFAULT 'student',
  `account_status` enum('active','disabled') NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `full_name`, `student_id`, `email`, `password`, `role`, `account_status`, `created_at`) VALUES
(1, 'Test Student Updated', 'TEST001', 'teststudent@gmail.com', '$2y$10$MfQm62I9mvJGIYUzirTIc.TthtrXsr47LygsGH3KYvncMvss8iWA6', 'student', 'active', '2026-12-10 14:35:52'),
(2, 'Second Test Student', 'TEST002', 'another@gmail.com', '$2y$10$ZYTXDC4owPhVqZ5aZD4EpuRZT3RIyOjsLV45Udho.I3.rcCQm0xqq', 'student', 'active', '2026-12-10 14:58:57'),
(3, 'Campus Administrator', 'ADMIN001', 'admin@campus.local', '$2y$10$IzMI0E22vjaHGZJcpkluvuxZ5PzGCNknSW6dnurm74WjXHeRYMeMa', 'admin', 'active', '2026-12-10 15:13:49'),
(4, 'A. Preethi', 'Preethi11', 'preethi11@gmail.com', '$2y$10$5PgTvBXS4Hshat7dB/ub2esxeYenXfl4TR2SRZW5Ct5MTQRZL7rRi', 'student', 'active', '2026-12-14 14:36:10');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `locations`
--
ALTER TABLE `locations`
  ADD PRIMARY KEY (`location_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `student_id` (`student_id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `locations`
--
ALTER TABLE `locations`
  MODIFY `location_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=38;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

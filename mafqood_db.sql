-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: May 03, 2026 at 03:00 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `mafqood_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `category_id` int(11) NOT NULL,
  `category_name` varchar(100) NOT NULL,
  `category_description` text DEFAULT NULL,
  `category_image` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`category_id`, `category_name`, `category_description`, `category_image`) VALUES
(1, 'Phones', 'Lost and found mobile phones.', 'uploads/categories/category_1777765095_5717.png'),
(2, 'Wallets', 'Lost and found wallets and cards.', 'uploads/categories/category_1777765186_1987.jpg'),
(3, 'Keys', 'Lost and found keys.', 'uploads/categories/category_1777765201_4863.jpg'),
(4, 'Bags', 'Lost and found bags.', 'uploads/categories/category_1777765281_3469.webp'),
(5, 'Documents', 'Lost and found documents and IDs.', 'uploads/categories/category_1777765164_1675.webp'),
(8, 'Cars', 'Cars, trucks, and motobails.', 'uploads/categories/category_1777765146_3870.jpg'),
(11, 'Accessories', 'Watches, sunglasses, and personal accessories.', 'uploads/categories/category_1777765110_4349.jpg'),
(19, 'Laptops', 'for all lost and found laptops', 'uploads/categories/category_1777767229_6644.jpg');

-- --------------------------------------------------------

--
-- Table structure for table `claim_requests`
--

CREATE TABLE `claim_requests` (
  `claim_id` int(11) NOT NULL,
  `match_id` int(11) DEFAULT NULL,
  `item_type` enum('Lost','Found') NOT NULL,
  `lost_id` int(11) DEFAULT NULL,
  `found_id` int(11) DEFAULT NULL,
  `claimant_user_id` int(11) NOT NULL,
  `claim_message` text DEFAULT NULL,
  `claim_status` enum('Pending','Approved','Rejected') DEFAULT 'Pending',
  `reviewed_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `reviewed_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `claim_requests`
--

INSERT INTO `claim_requests` (`claim_id`, `match_id`, `item_type`, `lost_id`, `found_id`, `claimant_user_id`, `claim_message`, `claim_status`, `reviewed_by`, `created_at`, `reviewed_at`) VALUES
(3, NULL, 'Lost', 10, NULL, 8, 'i found this car today at the school', 'Rejected', 11, '2026-05-02 11:19:36', '2026-05-02 11:27:43'),
(4, NULL, 'Found', NULL, 16, 8, 'this car is mine where is your location?', 'Approved', 11, '2026-05-02 11:23:34', '2026-05-02 11:27:37'),
(5, NULL, 'Found', NULL, 20, 8, 'hi this is my iphone, how can i come get it.', 'Approved', 14, '2026-05-03 03:08:40', '2026-05-03 03:09:15');

-- --------------------------------------------------------

--
-- Table structure for table `found_items`
--

CREATE TABLE `found_items` (
  `found_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL,
  `item_name` varchar(150) NOT NULL,
  `item_description` text DEFAULT NULL,
  `item_features` text DEFAULT NULL,
  `item_color` varchar(50) DEFAULT NULL,
  `found_date` date DEFAULT NULL,
  `found_city` varchar(100) DEFAULT NULL,
  `found_location` varchar(255) DEFAULT NULL,
  `latitude` decimal(10,7) DEFAULT NULL,
  `longitude` decimal(10,7) DEFAULT NULL,
  `post_method` enum('Manual','AI','Mixed') DEFAULT 'Manual',
  `ai_confidence` decimal(5,2) DEFAULT 0.00,
  `status` enum('Open','Matched','Returned','Closed') DEFAULT 'Open',
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `found_items`
--

INSERT INTO `found_items` (`found_id`, `user_id`, `category_id`, `item_name`, `item_description`, `item_features`, `item_color`, `found_date`, `found_city`, `found_location`, `latitude`, `longitude`, `post_method`, `ai_confidence`, `status`, `created_at`) VALUES
(16, 11, 8, 'Red Honda Accord car', 'i found this red Red Honda Accord car seems like sport car', 'red, sport, car, cope', 'red', '2026-05-16', 'Bisha', 'bisha univeristy', 19.9843000, 42.6025000, 'Manual', 0.00, 'Returned', '2026-05-02 10:32:37'),
(18, 8, 11, 'Dell Laptop', 'A closed laptop with a dark gray matte finish, displaying the Dell logo prominently on its lid.', 'Brand: Dell. Silver circular Dell logo on the center of the lid. Small scratch visible on the top-left corner of the lid. Slight scuffing or discoloration along the bottom edge of the lid.', 'Dark Gray', '2026-05-20', 'Bisha', 'bisha univeristy', 19.9843000, 42.6025000, 'AI', 95.00, 'Open', '2026-05-02 12:04:21'),
(19, 14, 4, 'Handbag', 'A woman\'s handbag with two top handles, featuring a quilted design.', 'Brand: BEVERLY HILLS POLO CLUB (logo visible on front). Material appears to be leather or faux leather with a diamond quilted pattern. It has silver-tone metal hardware connecting the handles and a zipper closure.', 'Plum', '2026-05-02', 'Bisha', 'hayber panda', 19.9923660, 42.5990668, 'AI', 99.00, 'Open', '2026-05-03 03:00:59'),
(20, 14, 1, 'iPhone 17 pro max orange', 'An iPhone with a metallic orange/copper finish, protected by a clear case. The phone has three prominent rear camera lenses.', 'Apple brand iPhone, likely a Pro model (e.g., iPhone 14 Pro or 15 Pro) due to the triple camera setup. It is housed in a transparent protective case that features a visible white MagSafe charging ring and an Apple logo underneath it. The phone itself appears to be a metallic orange or copper color.', 'Orange', '2026-05-01', 'Bisha', 'bisha univeristy', 20.0296258, 42.6127997, 'AI', 98.00, 'Returned', '2026-05-03 03:07:21');

-- --------------------------------------------------------

--
-- Table structure for table `item_images`
--

CREATE TABLE `item_images` (
  `image_id` int(11) NOT NULL,
  `item_type` enum('Lost','Found') NOT NULL,
  `item_id` int(11) NOT NULL,
  `image_path` varchar(255) NOT NULL,
  `is_primary` tinyint(1) DEFAULT 0,
  `uploaded_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `item_images`
--

INSERT INTO `item_images` (`image_id`, `item_type`, `item_id`, `image_path`, `is_primary`, `uploaded_at`) VALUES
(1, 'Lost', 7, 'uploads/items/lost_1777690982_2981.jpeg', 0, '2026-05-02 06:03:02'),
(2, 'Found', 13, 'uploads/items/found_1777691057_7129.png', 0, '2026-05-02 06:04:17'),
(3, 'Found', 13, 'uploads/items/found_1777691057_9328.png', 1, '2026-05-02 06:04:17'),
(4, 'Found', 13, 'uploads/items/found_1777691057_1012.png', 0, '2026-05-02 06:04:17'),
(5, 'Lost', 7, 'uploads/items/lost_1777702094_8052.png', 0, '2026-05-02 09:08:14'),
(6, 'Lost', 7, 'uploads/items/lost_1777702094_4729.png', 0, '2026-05-02 09:08:14'),
(7, 'Lost', 7, 'uploads/items/lost_1777702094_5609.png', 1, '2026-05-02 09:08:14'),
(8, 'Lost', 10, 'uploads/items/lost_1777705793_2681.webp', 0, '2026-05-02 10:09:53'),
(9, 'Lost', 10, 'uploads/items/lost_1777705793_3753.webp', 0, '2026-05-02 10:09:53'),
(10, 'Lost', 10, 'uploads/items/lost_1777705793_4183.webp', 0, '2026-05-02 10:09:53'),
(11, 'Lost', 10, 'uploads/items/lost_1777705793_9276.webp', 1, '2026-05-02 10:09:53'),
(14, 'Found', 16, 'uploads/items/found_1777707157_8078.webp', 1, '2026-05-02 10:32:37'),
(24, 'Found', 18, 'uploads/items/found_1777712661_6026.jpg', 1, '2026-05-02 12:04:21'),
(25, 'Lost', 16, 'uploads/items/lost_1777712696_2351.jpg', 1, '2026-05-02 12:04:56'),
(26, 'Lost', 17, 'uploads/items/lost_1777766360_8846.webp', 1, '2026-05-03 02:59:20'),
(27, 'Found', 19, 'uploads/items/found_1777766459_8868.webp', 1, '2026-05-03 03:00:59'),
(28, 'Found', 19, 'uploads/items/found_1777766459_5394.webp', 0, '2026-05-03 03:00:59'),
(29, 'Lost', 18, 'uploads/items/lost_1777766660_2410.webp', 1, '2026-05-03 03:04:20'),
(30, 'Lost', 18, 'uploads/items/lost_1777766660_8219.webp', 0, '2026-05-03 03:04:20'),
(31, 'Lost', 19, 'uploads/items/lost_1777766789_8568.webp', 1, '2026-05-03 03:06:29'),
(32, 'Lost', 19, 'uploads/items/lost_1777766789_8837.webp', 0, '2026-05-03 03:06:29'),
(33, 'Found', 20, 'uploads/items/found_1777766841_7324.webp', 1, '2026-05-03 03:07:21'),
(34, 'Found', 20, 'uploads/items/found_1777766841_5042.webp', 0, '2026-05-03 03:07:21');

-- --------------------------------------------------------

--
-- Table structure for table `lost_items`
--

CREATE TABLE `lost_items` (
  `lost_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL,
  `item_name` varchar(150) NOT NULL,
  `item_description` text DEFAULT NULL,
  `item_features` text DEFAULT NULL,
  `item_color` varchar(50) DEFAULT NULL,
  `lost_date` date DEFAULT NULL,
  `lost_city` varchar(100) DEFAULT NULL,
  `lost_location` varchar(255) DEFAULT NULL,
  `latitude` decimal(10,7) DEFAULT NULL,
  `longitude` decimal(10,7) DEFAULT NULL,
  `post_method` enum('Manual','AI','Mixed') DEFAULT 'Manual',
  `ai_confidence` decimal(5,2) DEFAULT 0.00,
  `status` enum('Open','Matched','Claimed','Closed') DEFAULT 'Open',
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `lost_items`
--

INSERT INTO `lost_items` (`lost_id`, `user_id`, `category_id`, `item_name`, `item_description`, `item_features`, `item_color`, `lost_date`, `lost_city`, `lost_location`, `latitude`, `longitude`, `post_method`, `ai_confidence`, `status`, `created_at`) VALUES
(10, 11, 8, 'Red Honda Accord Coupe', 'A bright red two-door Honda Accord coupe, customized with sporty exterior modifications. The car is shown parked outdoors on asphalt.', 'Honda Accord V6 Coupe. Features a custom front bumper with a \'MUGEN\' badge on the grille, aftermarket silver multi-spoke wheels, a rear spoiler, and dual Magnaflow performance exhaust pipes. \'MUGEN POWER\' and \'V6\' badges are visible on the rear, along with an \'SI\' badge on the side. The license plate number is 9888 AEA (Saudi Arabia).', 'Red', '2026-05-14', 'Bisha', 'bisha university', 19.9880104, 42.6023283, 'AI', 97.00, 'Open', '2026-05-02 10:09:53'),
(16, 11, 19, 'Laptop', 'Black Dell laptop, showing the top lid with the Dell logo.', 'Dell brand, with a silver circular Dell logo prominently displayed in the center of the lid. The laptop has a matte black finish. There are minor visible scuff marks or scratches on the top edge and general surface.', 'Black', '2026-05-12', 'Bisha', 'university', 19.9843000, 42.6025000, 'AI', 95.00, 'Open', '2026-05-02 12:04:56'),
(17, 14, 3, 'Mazda Smart Key Fob', 'A black rectangular smart key fob for a Mazda vehicle. It is a keyless entry and start device.', 'Brand: Mazda. Features the silver Mazda logo prominently on its black face. Has a silver/chrome trim along the bottom edge. No significant visible scratches or unique markings.', 'Black', '2026-05-01', 'Bisha', 'bisha university', 20.0294645, 42.6131430, 'AI', 98.00, 'Open', '2026-05-03 02:59:20'),
(18, 8, 4, 'Handbag', 'A women\'s handbag with a structured shape, featuring a quilted design and top handles. It appears to be a medium-sized bag suitable for carrying daily essentials.', 'Brand is BEVERLY HILLS POLO CLUB, indicated by a metallic emblem on the front of the bag. The material is quilted, likely faux leather, with a diamond stitch pattern. It has two sturdy top handles and dark gunmetal/black nickel colored hardware.', 'Plum', '2026-05-01', 'Bisha', 'hayperpanda', 19.9915595, 42.5982085, 'AI', 98.00, 'Open', '2026-05-03 03:04:20'),
(19, 8, 1, 'iPhone 17 pro max orange', 'A lost iPhone, likely a Pro Max model, identified by its distinctive triple camera setup and MagSafe compatibility. It has been pictured with two different protective cases.', 'The phone itself is gold colored. It has been photographed with a clear MagSafe case that reveals the phone\'s Apple logo and gold finish, and also with an opaque bright orange silicone MagSafe case.', 'Gold, Orange', '2026-05-01', 'Bisha', 'bisha university', 20.0301096, 42.6133147, 'AI', 95.00, 'Open', '2026-05-03 03:06:29');

-- --------------------------------------------------------

--
-- Table structure for table `match_results`
--

CREATE TABLE `match_results` (
  `match_id` int(11) NOT NULL,
  `lost_id` int(11) NOT NULL,
  `found_id` int(11) NOT NULL,
  `similarity_score` decimal(5,2) DEFAULT 0.00,
  `matched_features` text DEFAULT NULL,
  `match_status` enum('Suggested','Pending','Confirmed','Rejected') DEFAULT 'Suggested',
  `matched_by` enum('AI','Admin','Manual') DEFAULT 'AI',
  `matched_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `match_results`
--

INSERT INTO `match_results` (`match_id`, `lost_id`, `found_id`, `similarity_score`, `matched_features`, `match_status`, `matched_by`, `matched_at`) VALUES
(5, 16, 18, 98.00, 'Both are Dell laptops with identical images, showing a silver circular Dell logo on a matte dark lid. Both mention minor scuff marks/scratches on the edges/surface. Both were lost/found in Bisha university. The only minor discrepancy is \'Black\' vs \'Dark Gray\' color description, but the images are identical and depict a very dark color.', 'Suggested', 'AI', '2026-05-02 12:05:02'),
(6, 19, 20, 100.00, 'Identical item name \'iPhone 17 pro max orange\', identical image, same make/model (iPhone Pro Max with triple camera), metallic orange/copper color, clear MagSafe case revealing Apple logo, and identical city/location (Bisha University).', 'Suggested', 'AI', '2026-05-03 03:07:28');

-- --------------------------------------------------------

--
-- Table structure for table `messages`
--

CREATE TABLE `messages` (
  `message_id` int(11) NOT NULL,
  `sender_id` int(11) NOT NULL,
  `receiver_id` int(11) NOT NULL,
  `item_type` enum('Lost','Found') DEFAULT NULL,
  `item_id` int(11) DEFAULT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `notification_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `related_match_id` int(11) DEFAULT NULL,
  `title` varchar(150) NOT NULL,
  `message` text DEFAULT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`notification_id`, `user_id`, `related_match_id`, `title`, `message`, `is_read`, `created_at`) VALUES
(1, 12, NULL, 'New Claim Request', 'A user submitted a claim request for your found item: to be claimed Gas Cylinder Small Refill98', 0, '2026-05-02 09:30:58'),
(2, 12, NULL, 'Someone Found Your Lost Item', 'A user says they found your lost item: to be claimed test', 0, '2026-05-02 09:32:09'),
(3, 11, NULL, 'Someone Found Your Lost Item', 'A user says they found your lost item: Red Honda Accord Coupe', 1, '2026-05-02 11:19:36'),
(4, 11, NULL, 'New Claim Request', 'A user submitted a claim request for your found item: Red Honda Accord car', 1, '2026-05-02 11:23:34'),
(5, 8, NULL, 'Claim Request Approved', 'Your claim request has been approved.', 1, '2026-05-02 11:27:37'),
(6, 8, NULL, 'Claim Request Rejected', 'Your claim request has been rejected.', 1, '2026-05-02 11:27:43'),
(7, 8, NULL, 'New Match Found', 'We found a possible match between your items: \"Red Honda Accord Coupe\" and \"Red Honda Accord car\".', 1, '2026-05-02 11:58:09'),
(8, 11, 5, 'New Match Found', 'We found a possible match between your items: \"Laptop\" and \"Dell Laptop\".', 1, '2026-05-02 12:05:02'),
(9, 8, 5, 'New Match Found', 'We found a possible match between your items: \"Laptop\" and \"Dell Laptop\".', 1, '2026-05-02 12:05:02'),
(10, 8, 6, 'New Match Found', 'We found a possible match between your items: \"iPhone 17 pro max orange\" and \"iPhone 17 pro max orange\".', 0, '2026-05-03 03:07:28'),
(11, 14, 6, 'New Match Found', 'We found a possible match between your items: \"iPhone 17 pro max orange\" and \"iPhone 17 pro max orange\".', 0, '2026-05-03 03:07:28'),
(12, 14, NULL, 'New Claim Request', 'A user submitted a claim request for your found item: iPhone 17 pro max orange', 0, '2026-05-03 03:08:40'),
(13, 8, NULL, 'Claim Request Approved', 'Your claim request has been approved.', 0, '2026-05-03 03:09:15');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `gender` enum('Male','Female') NOT NULL,
  `city` varchar(100) DEFAULT NULL,
  `latitude` decimal(10,7) DEFAULT NULL,
  `longitude` decimal(10,7) DEFAULT NULL,
  `role` enum('User','Admin') DEFAULT 'User',
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `full_name`, `email`, `phone`, `password`, `gender`, `city`, `latitude`, `longitude`, `role`, `created_at`) VALUES
(1, 'Admin User', 'admin@gmail.com', '0500000000', '$2y$10$Ue05zKyjadaY3FGOHrQK5ujHfCIZio.RTKP9.DfmwSwixLKSevJja', 'Male', 'Bisha', 19.9896236, 42.6047316, 'Admin', '2026-05-02 03:02:50'),
(7, 'Rahaf Saud', 'rahaf@gmail.com', '0501112233', '$2y$10$vnMxCnhG00/hWIvFfEtBQOjTtTPlBULxvqsBJ3wC7zuNZYNE4g3AK', 'Female', 'Riyadh', 24.7136000, 46.6753000, 'User', '2026-05-02 04:35:47'),
(8, 'Sara Nasser', 'sara@gmail.com', '0552223344', '$2y$10$SbXbZ8mK4ijiI/1v/pJvf.f.j9aeBOukojJCvILA619RxGdofXfli', 'Female', 'Bisha', 19.9843000, 42.6052000, 'User', '2026-05-02 04:35:47'),
(9, 'Noura Abdullah', 'noura@gmail.com', '0563334455', '$2y$10$lJziOl0UOMHE6aLpRDAKQuBLZYompB8G1GScQl.ktLmAL1vtHroFK', 'Female', 'Jeddah', 21.4858000, 39.1925000, 'User', '2026-05-02 04:35:47'),
(10, 'mansoour alshahrani', 'mansoour@gmail.com', '0534445566', '$2y$10$L2rCjOoBxGWti/tJJ2lWO.X5CPzqjAjXRAqY4G/U2Xitgp0lqmpzK', 'Male', 'Dammam', 26.4207000, 50.0888000, 'User', '2026-05-02 04:35:47'),
(11, 'Hanna Alshahrani', 'hanna@gmail.com', '+966509492070', '$2y$10$XK4sAjDfbYRaQ3x3WjLNwuQh1AEW8JAp/u6Vng3rRy8/d8ho2Y/eq', 'Female', 'Bisha', 19.9852679, 42.5980368, 'User', '2026-05-02 05:20:29'),
(12, 'ruba', 'ruba@gmail.com', '+966509490000', '$2y$10$/OlK0tCDUpLbEEbp6VrNgO1E1NNDMgROywJoQsFyu1qmXu4qO5lnu', 'Female', 'Jeddah', 19.9991412, 42.6006117, 'Admin', '2026-05-02 05:32:59'),
(14, 'ali ahmed', 'ali@gmail.com', '+966508197777', '$2y$10$iehBILODKEkvIcAcYVmNMOc4ci8Gj2xuJ4R4rKAspCSOU4MyDVmPe', 'Male', 'Bisha', 19.9928500, 42.5995818, 'User', '2026-05-03 02:57:28');

--
-- Table structure for table `settings`
--

CREATE TABLE `settings` (
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Indexes for dumped tables
--

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`category_id`);

--
-- Indexes for table `claim_requests`
--
ALTER TABLE `claim_requests`
  ADD PRIMARY KEY (`claim_id`),
  ADD KEY `match_id` (`match_id`),
  ADD KEY `claimant_user_id` (`claimant_user_id`),
  ADD KEY `reviewed_by` (`reviewed_by`),
  ADD KEY `fk_claim_lost_item` (`lost_id`),
  ADD KEY `fk_claim_found_item` (`found_id`);

--
-- Indexes for table `found_items`
--
ALTER TABLE `found_items`
  ADD PRIMARY KEY (`found_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `category_id` (`category_id`);

--
-- Indexes for table `item_images`
--
ALTER TABLE `item_images`
  ADD PRIMARY KEY (`image_id`);

--
-- Indexes for table `lost_items`
--
ALTER TABLE `lost_items`
  ADD PRIMARY KEY (`lost_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `category_id` (`category_id`);

--
-- Indexes for table `match_results`
--
ALTER TABLE `match_results`
  ADD PRIMARY KEY (`match_id`),
  ADD KEY `lost_id` (`lost_id`),
  ADD KEY `found_id` (`found_id`);

--
-- Indexes for table `messages`
--
ALTER TABLE `messages`
  ADD PRIMARY KEY (`message_id`),
  ADD KEY `sender_id` (`sender_id`),
  ADD KEY `receiver_id` (`receiver_id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`notification_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `related_match_id` (`related_match_id`);

--
-- Indexes for table `settings`
--
ALTER TABLE `settings`
  ADD PRIMARY KEY (`setting_key`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `category_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `claim_requests`
--
ALTER TABLE `claim_requests`
  MODIFY `claim_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `found_items`
--
ALTER TABLE `found_items`
  MODIFY `found_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `item_images`
--
ALTER TABLE `item_images`
  MODIFY `image_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=35;

--
-- AUTO_INCREMENT for table `lost_items`
--
ALTER TABLE `lost_items`
  MODIFY `lost_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `match_results`
--
ALTER TABLE `match_results`
  MODIFY `match_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `messages`
--
ALTER TABLE `messages`
  MODIFY `message_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `notification_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `claim_requests`
--
ALTER TABLE `claim_requests`
  ADD CONSTRAINT `claim_requests_ibfk_1` FOREIGN KEY (`match_id`) REFERENCES `match_results` (`match_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `claim_requests_ibfk_2` FOREIGN KEY (`claimant_user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `claim_requests_ibfk_3` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_claim_found_item` FOREIGN KEY (`found_id`) REFERENCES `found_items` (`found_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_claim_lost_item` FOREIGN KEY (`lost_id`) REFERENCES `lost_items` (`lost_id`) ON DELETE CASCADE;

--
-- Constraints for table `found_items`
--
ALTER TABLE `found_items`
  ADD CONSTRAINT `found_items_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `found_items_ibfk_2` FOREIGN KEY (`category_id`) REFERENCES `categories` (`category_id`) ON DELETE CASCADE;

--
-- Constraints for table `lost_items`
--
ALTER TABLE `lost_items`
  ADD CONSTRAINT `lost_items_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `lost_items_ibfk_2` FOREIGN KEY (`category_id`) REFERENCES `categories` (`category_id`) ON DELETE CASCADE;

--
-- Constraints for table `match_results`
--
ALTER TABLE `match_results`
  ADD CONSTRAINT `match_results_ibfk_1` FOREIGN KEY (`lost_id`) REFERENCES `lost_items` (`lost_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `match_results_ibfk_2` FOREIGN KEY (`found_id`) REFERENCES `found_items` (`found_id`) ON DELETE CASCADE;

--
-- Constraints for table `messages`
--
ALTER TABLE `messages`
  ADD CONSTRAINT `messages_ibfk_1` FOREIGN KEY (`sender_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `messages_ibfk_2` FOREIGN KEY (`receiver_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `notifications_ibfk_2` FOREIGN KEY (`related_match_id`) REFERENCES `match_results` (`match_id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

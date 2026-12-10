-- phpMyAdmin SQL Dump
-- version 5.2.0
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Dec 10, 2026 at 11:14 AM
-- Server version: 8.0.30
-- PHP Version: 8.1.10

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `gifts_list_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `events`
--

CREATE TABLE `events` (
  `id` int NOT NULL,
  `event_type_id` int NOT NULL,
  `event_date` date NOT NULL,
  `location` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `events`
--

INSERT INTO `events` (`id`, `event_type_id`, `event_date`, `location`) VALUES
(1, 2, '2027-07-01', 'Σκούταρι Σερρών'),
(2, 5, '2026-12-31', 'Σέρρες'),
(3, 4, '2027-01-09', 'Σέρρες'),
(4, 6, '2027-01-07', 'Θεσσαλονίκη'),
(5, 1, '2027-05-09', 'Σιδηρόκαστρο'),
(6, 2, '2027-08-15', 'Σέρρες');

--
-- Triggers `events`
--
DELIMITER $$
CREATE TRIGGER `check_event_rules` BEFORE INSERT ON `events` FOR EACH ROW BEGIN
	IF NEW.event_date < CURDATE() THEN
    	SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Σφάλμα: Η ημερομηνία της εκδήλωσης δεν μπορεί να είναι στο παρελθόν!';
	END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `event_honorees`
--

CREATE TABLE `event_honorees` (
  `id` int NOT NULL,
  `event_id` int NOT NULL,
  `last_name` varchar(50) NOT NULL,
  `first_name` varchar(50) NOT NULL,
  `gender` enum('Άνδρας','Γυναίκα','Άλλο') NOT NULL,
  `telephone` varchar(15) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `event_honorees`
--

INSERT INTO `event_honorees` (`id`, `event_id`, `last_name`, `first_name`, `gender`, `telephone`) VALUES
(1, 1, 'Μικρογιάννης', 'Ιωάννης', 'Άνδρας', '2321022666'),
(2, 1, 'Γκιουνάκη', 'Ραφαηλία', 'Γυναίκα', '2321022665'),
(3, 2, 'Μανδάνας', 'Αντώνης', 'Άνδρας', '6955577111'),
(4, 3, 'Παπαδόπουλος', 'Άρης', 'Άνδρας', '6944556677'),
(5, 3, 'Καζαντζή', 'Μαργαρίτα', 'Γυναίκα', '6944556677'),
(6, 4, 'Παππά', 'Ιωάννα', 'Άλλο', '6988776655'),
(7, 5, 'Παπαδόπουλος', 'Σπύρος', 'Άνδρας', '2325023456'),
(8, 5, 'Παπαδοπούλου', 'Δήμητρα', 'Γυναίκα', '2109999998'),
(9, 6, 'Παπαδόπουλος', 'Σπύρος', 'Άνδρας', '2325023456'),
(10, 6, 'Παπαδοπούλου', 'Δήμητρα', 'Γυναίκα', '2109999998');

-- --------------------------------------------------------

--
-- Table structure for table `event_types`
--

CREATE TABLE `event_types` (
  `id` int NOT NULL,
  `type_name` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `event_types`
--

INSERT INTO `event_types` (`id`, `type_name`) VALUES
(3, 'Gender reveal'),
(10, 'Άλλη'),
(1, 'Αρραβώνας'),
(4, 'Βάφτιση'),
(2, 'Γάμος'),
(5, 'Γενέθλια'),
(7, 'Γιορτή αποφοίτησης'),
(6, 'Ονομαστική γιορτή'),
(8, 'Πρόσληψη'),
(9, 'Συνταξιοδότηση');

-- --------------------------------------------------------

--
-- Table structure for table `gifts`
--

CREATE TABLE `gifts` (
  `id` int NOT NULL,
  `event_id` int NOT NULL,
  `gift_name` varchar(100) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `is_available` tinyint(1) NOT NULL DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `gifts`
--

INSERT INTO `gifts` (`id`, `event_id`, `gift_name`, `price`, `is_available`) VALUES
(1, 1, 'Αυτόματη Καφετιέρα Espresso', '185.00', 1),
(2, 1, 'Σετ Πιάτων Πορσελάνης 24 τμχ', '130.00', 1),
(3, 1, 'Ηλεκτρική Σκούπα Robot', '290.00', 1),
(4, 1, 'Σετ Μαγειρικών Σκευών Inox', '160.00', 1),
(5, 2, 'Ασύρματα Ακουστικά Noise Cancelling', '120.00', 1),
(6, 2, 'Smartwatch Αθλητικό', '150.00', 1),
(7, 2, 'Σακίδιο Πλάτης Laptop', '65.00', 1),
(8, 3, 'Παιδικό Καρότσι Περιπάτου', '320.00', 1),
(9, 3, 'Βρεφικό Κρεβάτι Ξύλινο', '250.00', 1),
(10, 3, 'Παιδικό Κάθισμα Αυτοκινήτου', '190.00', 1),
(11, 4, 'Σετ Αρωμάτων & Περιποίησης', '75.00', 1),
(12, 4, 'Επιτραπέζιο Φωτιστικό Design', '55.00', 0),
(13, 4, 'Διακοσμητικό χώρου', '40.00', 1),
(14, 5, 'Αυτόματη Καφετιέρα Espresso', '185.00', 0),
(15, 5, 'Επιτραπέζιο Φωτιστικό Design', '55.00', 1),
(16, 5, 'Σετ 6 κρυστάλινα ποτήρια νερού', '220.00', 1),
(17, 5, 'Τηλεόραση smart 30 ιντσών', '300.00', 1),
(18, 6, 'Σετ Πιάτων Πορσελάνης 24 τμχ', '130.00', 1),
(19, 6, 'Διακοσμητικό χώρου', '150.00', 1),
(20, 6, 'Διακοσμητικό χώρου', '150.00', 1);

-- --------------------------------------------------------

--
-- Table structure for table `gift_booking`
--

CREATE TABLE `gift_booking` (
  `id` int NOT NULL,
  `user_id` int NOT NULL,
  `gift_id` int NOT NULL,
  `message` varchar(300) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `gift_booking`
--

INSERT INTO `gift_booking` (`id`, `user_id`, `gift_id`, `message`) VALUES
(3, 5, 12, 'Χρόνια Πολλά και πάντα ευτυχισμένη!'),
(4, 2, 14, 'Φορτώστε !!!');

--
-- Triggers `gift_booking`
--
DELIMITER $$
CREATE TRIGGER `check_gift_booking` BEFORE INSERT ON `gift_booking` FOR EACH ROW BEGIN
    DECLARE available_status TINYINT(1);

    SELECT is_available INTO available_status
    FROM gifts
    WHERE id = NEW.gift_id;

    IF available_status = 0 THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Σφάλμα: Το δώρο αυτό έχει ήδη δεσμευτεί από άλλον χρήστη!';
    ELSE
        UPDATE gifts SET is_available = 0 WHERE id = NEW.gift_id;
    END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `release_gift_on_cancel` AFTER DELETE ON `gift_booking` FOR EACH ROW BEGIN
	UPDATE gifts
    SET is_available = 1
    WHERE id = OLD.gift_id;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int NOT NULL,
  `username` varchar(30) NOT NULL,
  `password` varchar(255) NOT NULL,
  `last_name` varchar(50) NOT NULL,
  `first_name` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `telephone` varchar(15) DEFAULT NULL,
  `birth_date` date NOT NULL,
  `user_status` enum('user','admin') NOT NULL DEFAULT 'user'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `last_name`, `first_name`, `email`, `telephone`, `birth_date`, `user_status`) VALUES
(1, 'admin', 'admin123', 'Τσιάπος', 'Αργύρης', 'argy5@hotmail.com', '6999887765', '1990-01-01', 'admin'),
(2, 'vlassis', '123456', 'Μπονάτσος', 'Βλάσσης', 'vlas.bon@gmail.com', '2107777777', '1955-02-05', 'user'),
(3, 'theia', '123456', 'Παπαδοπούλου', 'Γωγώ', 'gogo_papado@gmail.com', '2325055555', '1980-09-27', 'user'),
(4, 'barbas', 'qwerty', 'Παπατάκης', 'Τάκης', 'barba.ben10@yahoo.gr', '2102222222', '1964-04-01', 'user'),
(5, 'Kostas', 'a1b2c3', 'Δημητρίου', 'Κώστας', 'kostas.k@gmail.gr', '2321098765', '2005-01-31', 'user');

--
-- Triggers `users`
--
DELIMITER $$
CREATE TRIGGER `check_user_rules` BEFORE INSERT ON `users` FOR EACH ROW BEGIN
    IF CHAR_LENGTH(NEW.username) < 4 THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Σφάλμα: Το username πρέπει να έχει τουλάχιστον 4 χαρακτήρες!';
    END IF;

    IF CHAR_LENGTH(NEW.password) < 6 THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Σφάλμα: Ο κωδικός πρέπει να έχει τουλάχιστον 6 χαρακτήρες!';
    END IF;

    IF TIMESTAMPDIFF(YEAR, NEW.birth_date, CURDATE()) < 18 THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Σφάλμα: Πρέπει να είστε άνω των 18 ετών!';
    END IF;
END
$$
DELIMITER ;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `events`
--
ALTER TABLE `events`
  ADD PRIMARY KEY (`id`),
  ADD KEY `event_type_id` (`event_type_id`);

--
-- Indexes for table `event_honorees`
--
ALTER TABLE `event_honorees`
  ADD PRIMARY KEY (`id`),
  ADD KEY `event_id` (`event_id`);

--
-- Indexes for table `event_types`
--
ALTER TABLE `event_types`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `type_name` (`type_name`);

--
-- Indexes for table `gifts`
--
ALTER TABLE `gifts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `event_id` (`event_id`);

--
-- Indexes for table `gift_booking`
--
ALTER TABLE `gift_booking`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `gift_id` (`gift_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `events`
--
ALTER TABLE `events`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `event_honorees`
--
ALTER TABLE `event_honorees`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `event_types`
--
ALTER TABLE `event_types`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `gifts`
--
ALTER TABLE `gifts`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `gift_booking`
--
ALTER TABLE `gift_booking`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `events`
--
ALTER TABLE `events`
  ADD CONSTRAINT `events_ibfk_2` FOREIGN KEY (`event_type_id`) REFERENCES `event_types` (`id`);

--
-- Constraints for table `event_honorees`
--
ALTER TABLE `event_honorees`
  ADD CONSTRAINT `event_honorees_ibfk_1` FOREIGN KEY (`event_id`) REFERENCES `events` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `gifts`
--
ALTER TABLE `gifts`
  ADD CONSTRAINT `gifts_ibfk_1` FOREIGN KEY (`event_id`) REFERENCES `events` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `gift_booking`
--
ALTER TABLE `gift_booking`
  ADD CONSTRAINT `gift_booking_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `gift_booking_ibfk_2` FOREIGN KEY (`gift_id`) REFERENCES `gifts` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Apr 02, 2026 at 07:06 PM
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
-- Database: `carthagevoyage`
--

-- --------------------------------------------------------

--
-- Table structure for table `activite`
--

CREATE TABLE `activite` (
  `id_activite` int(11) NOT NULL,
  `nom` varchar(150) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `prix` decimal(10,2) NOT NULL,
  `duree` int(11) NOT NULL,
  `date_activite` date DEFAULT NULL,
  `latitude` double DEFAULT NULL,
  `longitude` double DEFAULT NULL,
  `photo` varchar(500) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `activite`
--

INSERT INTO `activite` (`id_activite`, `nom`, `description`, `prix`, `duree`, `date_activite`, `latitude`, `longitude`, `photo`) VALUES
(10, 'Excursion en quad à Hammamet', 'Balade guidée en quad à travers les collines et pistes de Hammamet avec pause panoramique.', 120.00, 90, '2026-03-03', 36.4002, 10.6167, 'quad_hammamet.jpg'),
(11, 'Excursion en bateau', 'Balade touristique en mer', 120.00, 90, '2026-03-12', 36.8065, 10.1815, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `destination`
--

CREATE TABLE `destination` (
  `id_destination` int(11) NOT NULL,
  `pays_depart` varchar(120) NOT NULL,
  `pays_arrivee` varchar(120) NOT NULL,
  `description` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `destination`
--

INSERT INTO `destination` (`id_destination`, `pays_depart`, `pays_arrivee`, `description`) VALUES
(10, 'tunisie', 'greece', NULL),
(11, 'tunisie', 'italy', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `favorite_hotel`
--

CREATE TABLE `favorite_hotel` (
  `id_user` int(11) NOT NULL,
  `id_hotel` int(11) NOT NULL
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `favorite_hotel`
--

INSERT INTO `favorite_hotel` (`id_user`, `id_hotel`) VALUES
(2, 2),
(10, 1),
(11, 3),
(13, 4);

-- --------------------------------------------------------

--
-- Table structure for table `forum`
--

CREATE TABLE `forum` (
  `id_forum` int(11) NOT NULL,
  `contenu` text NOT NULL,
  `date_envoi` datetime NOT NULL DEFAULT current_timestamp(),
  `id_user` int(11) NOT NULL,
  `id_voyage` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `forum`
--

INSERT INTO `forum` (`id_forum`, `contenu`, `date_envoi`, `id_user`, `id_voyage`) VALUES
(13, 'amazimg', '2026-03-03 05:14:40', 13, 7),
(14, 'very good', '2026-03-03 08:51:13', 16, 7),
(15, 'ffyjkyrtu', '2026-04-02 18:55:11', 5, 7);

-- --------------------------------------------------------

--
-- Table structure for table `forum_comment`
--

CREATE TABLE `forum_comment` (
  `id_comment` int(11) NOT NULL,
  `id_forum` int(11) NOT NULL,
  `id_user` int(11) NOT NULL,
  `contenu` text NOT NULL,
  `date_creation` datetime NOT NULL
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `forum_comment`
--

INSERT INTO `forum_comment` (`id_comment`, `id_forum`, `id_user`, `contenu`, `date_creation`) VALUES
(1, 1, 10, 'it was ok', '2026-03-05 02:42:30'),
(2, 1, 2, 'it was not ok', '2026-03-05 02:50:17'),
(3, 1, 10, 'it was not good', '2026-03-05 03:57:15'),
(4, 9, 2, 'no it was not', '2026-03-05 03:58:39'),
(5, 11, 10, 'no u re wron g it waas great', '2026-03-05 22:02:41'),
(6, 13, 13, 'its good', '2026-03-03 05:15:04'),
(8, 13, 13, 'exellent', '2026-03-03 09:04:26'),
(9, 13, 13, 'i dont like it', '2026-03-03 09:10:18'),
(10, 15, 5, 'jgkkh', '2026-04-02 18:55:32');

-- --------------------------------------------------------

--
-- Table structure for table `forum_reaction`
--

CREATE TABLE `forum_reaction` (
  `id_user` int(11) NOT NULL,
  `id_forum` int(11) NOT NULL,
  `reaction` tinyint(4) NOT NULL
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `forum_reaction`
--

INSERT INTO `forum_reaction` (`id_user`, `id_forum`, `reaction`) VALUES
(1, 10, -1),
(2, 10, 1),
(3, 10, 1),
(4, 10, 1),
(5, 10, 1),
(6, 10, 1),
(7, 10, 1),
(2, 9, -1),
(10, 11, -1),
(13, 13, -1);

-- --------------------------------------------------------

--
-- Table structure for table `forum_reaction_comment`
--

CREATE TABLE `forum_reaction_comment` (
  `id_user` int(11) NOT NULL,
  `id_comment` int(11) NOT NULL,
  `reaction` tinyint(4) NOT NULL
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `forum_reaction_comment`
--

INSERT INTO `forum_reaction_comment` (`id_user`, `id_comment`, `reaction`) VALUES
(1, 10, 1),
(2, 1, -1),
(10, 2, -1),
(13, 6, -1),
(13, 8, -1),
(5, 10, -1);

-- --------------------------------------------------------

--
-- Table structure for table `hotel`
--

CREATE TABLE `hotel` (
  `id_hotel` int(11) NOT NULL,
  `nom` varchar(120) NOT NULL,
  `pays` varchar(120) NOT NULL,
  `ville` varchar(120) NOT NULL,
  `prix_nuit` decimal(10,2) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `longitude` double DEFAULT NULL,
  `latitude` double DEFAULT NULL,
  `image` varchar(500) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `hotel`
--

INSERT INTO `hotel` (`id_hotel`, `nom`, `pays`, `ville`, `prix_nuit`, `description`, `longitude`, `latitude`, `image`) VALUES
(4, 'Le Grand Hôtel Parisien', 'France', 'Paris', 150.00, 'Un charmant hôtel situé au cœur de Paris, offrant une belle vue et un accès rapide aux transports.', 2.3522, 48.8566, 'C:\\Users\\Aziz\\Desktop\\Hôtel_InterContinental_Paris_Le_Grand_2.jpg'),
(5, 'Hôtel de la Baie des Anges', 'France', 'Nice', 120.00, 'Un magnifique hôtel en bord de mer avec vue sur la Promenade des Anglais, parfait pour des vacances ensoleillées.', 7.2619, 43.696, 'C:\\Users\\Aziz\\Desktop\\Hôtel_InterContinental_Paris_Le_Grand_2.jpg');

-- --------------------------------------------------------

--
-- Table structure for table `notification`
--

CREATE TABLE `notification` (
  `id_notification` int(11) NOT NULL,
  `id_user` int(11) NOT NULL,
  `message` varchar(500) NOT NULL,
  `date_creation` datetime NOT NULL,
  `lu` tinyint(1) DEFAULT 0
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `notification`
--

INSERT INTO `notification` (`id_notification`, `id_user`, `message`, `date_creation`, `lu`) VALUES
(1, 2, 'Nouvelle activité : test (500 TND).', '2026-03-05 01:21:33', 1),
(2, 4, 'Nouvelle activité : test (500 TND).', '2026-03-05 01:21:33', 0),
(3, 6, 'Nouvelle activité : test (500 TND).', '2026-03-05 01:21:33', 0),
(4, 10, 'Nouvelle activité : test (500 TND).', '2026-03-05 01:21:33', 1),
(5, 2, 'Nouvelle activité : test2 (500 TND).', '2026-03-05 01:23:50', 1),
(6, 4, 'Nouvelle activité : test2 (500 TND).', '2026-03-05 01:23:50', 0),
(7, 6, 'Nouvelle activité : test2 (500 TND).', '2026-03-05 01:23:50', 0),
(8, 10, 'Nouvelle activité : test2 (500 TND).', '2026-03-05 01:23:50', 1),
(9, 2, 'Nouvelle activité : test1 (500 TND).', '2026-03-05 01:55:35', 1),
(10, 4, 'Nouvelle activité : test1 (500 TND).', '2026-03-05 01:55:35', 0),
(11, 6, 'Nouvelle activité : test1 (500 TND).', '2026-03-05 01:55:35', 0),
(12, 10, 'Nouvelle activité : test1 (500 TND).', '2026-03-05 01:55:35', 1),
(13, 2, 'Nouvelle activité : test (500 TND).', '2026-03-05 01:58:56', 1),
(14, 4, 'Nouvelle activité : test (500 TND).', '2026-03-05 01:58:56', 0),
(15, 6, 'Nouvelle activité : test (500 TND).', '2026-03-05 01:58:56', 0),
(16, 10, 'Nouvelle activité : test (500 TND).', '2026-03-05 01:58:56', 1),
(17, 2, 'Nouvelle activité : test3 (500 TND).', '2026-03-05 02:08:19', 1),
(18, 4, 'Nouvelle activité : test3 (500 TND).', '2026-03-05 02:08:19', 0),
(19, 6, 'Nouvelle activité : test3 (500 TND).', '2026-03-05 02:08:19', 0),
(20, 10, 'Nouvelle activité : test3 (500 TND).', '2026-03-05 02:08:19', 1),
(21, 2, 'Nouvelle activité : gtest4 (600 TND).', '2026-03-05 02:30:26', 1),
(22, 4, 'Nouvelle activité : gtest4 (600 TND).', '2026-03-05 02:30:26', 0),
(23, 6, 'Nouvelle activité : gtest4 (600 TND).', '2026-03-05 02:30:26', 0),
(24, 10, 'Nouvelle activité : gtest4 (600 TND).', '2026-03-05 02:30:26', 1),
(25, 10, 'Benaziza Talel aime votre commentaire.', '2026-03-05 02:50:06', 1),
(26, 10, 'Benaziza Talel n\'aime pas votre commentaire.', '2026-03-05 02:50:08', 1),
(27, 2, 'ba talel a repondu a votre message sur le forum.', '2026-03-05 03:57:15', 1),
(28, 2, 'ba talel n\'aime pas votre commentaire.', '2026-03-05 03:57:18', 1),
(29, 10, 'Benaziza Talel a repondu a votre message sur le forum.', '2026-03-05 03:58:39', 1),
(30, 10, 'Benaziza Talel n\'aime pas votre message sur le forum.', '2026-03-05 03:58:40', 1),
(31, 2, 'Nouvelle activité : test5 (40 TND).', '2026-03-05 22:01:35', 0),
(32, 4, 'Nouvelle activité : test5 (40 TND).', '2026-03-05 22:01:35', 0),
(33, 6, 'Nouvelle activité : test5 (40 TND).', '2026-03-05 22:01:35', 0),
(34, 10, 'Nouvelle activité : test5 (40 TND).', '2026-03-05 22:01:35', 1),
(35, 11, 'Nouvelle activité : test5 (40 TND).', '2026-03-05 22:01:35', 1),
(36, 11, 'ba talel n\'aime pas votre message sur le forum.', '2026-03-05 22:02:32', 1),
(37, 11, 'ba talel a repondu a votre message sur le forum.', '2026-03-05 22:02:41', 1),
(38, 0, 'Nouvelle activité : Excursion en quad à Hammamet (120 TND).', '2026-03-03 05:22:48', 0),
(39, 13, 'Nouvelle activité : Excursion en quad à Hammamet (120 TND).', '2026-03-03 05:22:48', 1),
(40, 0, 'Nouvelle activité : Excursion en bateau (120 TND).', '2026-03-03 09:43:32', 0),
(41, 13, 'Nouvelle activité : Excursion en bateau (120 TND).', '2026-03-03 09:43:32', 1),
(42, 14, 'Nouvelle activité : Excursion en bateau (120 TND).', '2026-03-03 09:43:32', 0),
(43, 16, 'Nouvelle activité : Excursion en bateau (120 TND).', '2026-03-03 09:43:32', 0);

-- --------------------------------------------------------

--
-- Table structure for table `reservationhotel`
--

CREATE TABLE `reservationhotel` (
  `id_reservation_hotel` int(11) NOT NULL,
  `date_checkin` date NOT NULL,
  `date_checkout` date NOT NULL,
  `prix_total` decimal(10,2) NOT NULL,
  `id_user` int(11) NOT NULL,
  `id_hotel` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `reservationhotel`
--

INSERT INTO `reservationhotel` (`id_reservation_hotel`, `date_checkin`, `date_checkout`, `prix_total`, `id_user`, `id_hotel`) VALUES
(23, '2026-03-17', '2026-03-28', 15000.00, 0, 4),
(24, '2026-03-03', '2026-03-04', 150.00, 13, 4),
(25, '2026-03-03', '2026-03-04', 150.00, 13, 4),
(26, '2026-03-03', '2026-03-04', 150.00, 13, 4),
(27, '2026-03-03', '2026-03-04', 150.00, 13, 4),
(28, '2026-03-21', '2026-04-05', 25000.00, 0, 5),
(29, '2026-03-03', '2026-03-04', 150.00, 13, 4),
(30, '2026-04-02', '2026-04-03', 150.00, 5, 4);

-- --------------------------------------------------------

--
-- Table structure for table `reservationtransport`
--

CREATE TABLE `reservationtransport` (
  `id_reservation_transport` int(11) NOT NULL,
  `date_reservation` date NOT NULL,
  `statut` enum('EN_ATTENTE','CONFIRMEE','ANNULEE') NOT NULL DEFAULT 'EN_ATTENTE',
  `prix_total` decimal(10,2) NOT NULL,
  `id_user` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `reservationtransport`
--

INSERT INTO `reservationtransport` (`id_reservation_transport`, `date_reservation`, `statut`, `prix_total`, `id_user`) VALUES
(20, '2026-03-20', 'EN_ATTENTE', 111111.00, 13),
(21, '2026-03-03', 'CONFIRMEE', 1000.00, 13),
(22, '2026-03-03', 'CONFIRMEE', 1000.00, 13),
(23, '2026-03-03', 'CONFIRMEE', 1000.00, 13),
(24, '2026-03-03', 'CONFIRMEE', 1000.00, 13),
(25, '2026-03-03', 'CONFIRMEE', 1000.00, 13),
(26, '2026-03-03', 'CONFIRMEE', 1000.00, 13),
(27, '2026-03-03', 'CONFIRMEE', 1000.00, 14),
(28, '2026-03-03', 'CONFIRMEE', 1000.00, 14),
(29, '2026-03-03', 'CONFIRMEE', 1000.00, 14),
(30, '2026-03-03', 'CONFIRMEE', 1000.00, 14),
(31, '2026-03-03', 'CONFIRMEE', 10.00, 13),
(32, '2026-03-03', 'CONFIRMEE', 10.00, 13),
(33, '2026-04-02', 'CONFIRMEE', 10.00, 5);

-- --------------------------------------------------------

--
-- Table structure for table `reservationtransport_transport`
--

CREATE TABLE `reservationtransport_transport` (
  `id_reservation_transport` int(11) NOT NULL,
  `id_transport` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `reservationtransport_transport`
--

INSERT INTO `reservationtransport_transport` (`id_reservation_transport`, `id_transport`) VALUES
(21, 3),
(22, 3),
(23, 3),
(24, 3),
(25, 3),
(26, 3),
(27, 3),
(28, 3),
(29, 3),
(30, 3),
(31, 4),
(32, 4),
(33, 4);

-- --------------------------------------------------------

--
-- Table structure for table `reservation_activite`
--

CREATE TABLE `reservation_activite` (
  `id_reservation_activite` int(11) NOT NULL,
  `date_reservation` date NOT NULL,
  `statut` enum('EN_ATTENTE','CONFIRMEE','ANNULEE') NOT NULL DEFAULT 'EN_ATTENTE',
  `montant_total` decimal(10,2) NOT NULL,
  `id_user` int(11) NOT NULL,
  `id_voyage` int(11) NOT NULL,
  `id_activite` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `reservation_activite`
--

INSERT INTO `reservation_activite` (`id_reservation_activite`, `date_reservation`, `statut`, `montant_total`, `id_user`, `id_voyage`, `id_activite`) VALUES
(14, '2026-03-11', 'EN_ATTENTE', 12.00, 0, 7, 10),
(15, '2026-03-03', 'CONFIRMEE', 120.00, 13, 7, 10),
(16, '2026-03-03', 'CONFIRMEE', 120.00, 13, 8, 10),
(17, '2026-03-03', 'CONFIRMEE', 120.00, 13, 8, 10),
(18, '2026-03-03', 'CONFIRMEE', 120.00, 14, 8, 10),
(19, '2026-03-03', 'CONFIRMEE', 120.00, 13, 7, 10),
(20, '2026-04-02', 'CONFIRMEE', 120.00, 5, 7, 11);

-- --------------------------------------------------------

--
-- Table structure for table `reservation_voyage`
--

CREATE TABLE `reservation_voyage` (
  `id_reservation_voyage` int(11) NOT NULL,
  `date_reservation` date NOT NULL,
  `statut` enum('EN_ATTENTE','CONFIRMEE','ANNULEE') NOT NULL DEFAULT 'EN_ATTENTE',
  `montant_total` decimal(10,2) NOT NULL,
  `id_user` int(11) NOT NULL,
  `id_voyage` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `reservation_voyage`
--

INSERT INTO `reservation_voyage` (`id_reservation_voyage`, `date_reservation`, `statut`, `montant_total`, `id_user`, `id_voyage`) VALUES
(47, '2026-03-03', 'EN_ATTENTE', 924.10, 13, 7),
(48, '2026-04-02', 'EN_ATTENTE', 774.10, 5, 7);

-- --------------------------------------------------------

--
-- Table structure for table `transportlocal`
--

CREATE TABLE `transportlocal` (
  `id_transport` int(11) NOT NULL,
  `compagnie` varchar(120) NOT NULL,
  `type_transport` enum('VOL','VOITURE','TAXI','BATEAU','MOTO') NOT NULL,
  `pays_depart` varchar(120) NOT NULL,
  `pays_arrivee` varchar(120) NOT NULL,
  `date_depart` date NOT NULL,
  `date_retour` date NOT NULL,
  `prix` decimal(10,2) NOT NULL,
  `id_voyage` int(11) NOT NULL,
  `nbr_places` int(11) NOT NULL DEFAULT 10
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `transportlocal`
--

INSERT INTO `transportlocal` (`id_transport`, `compagnie`, `type_transport`, `pays_depart`, `pays_arrivee`, `date_depart`, `date_retour`, `prix`, `id_voyage`, `nbr_places`) VALUES
(3, 'tunisair', 'VOL', 'tunise', 'greece', '2026-03-04', '2026-03-06', 1000.00, 8, 0),
(4, 'in drive', 'TAXI', 'tunise', 'grand tunise', '2026-03-04', '2026-03-05', 10.00, 7, 1);

-- --------------------------------------------------------

--
-- Table structure for table `user`
--

CREATE TABLE `user` (
  `id_user` int(11) NOT NULL,
  `nom` varchar(80) NOT NULL,
  `prenom` varchar(80) NOT NULL,
  `email` varchar(120) NOT NULL,
  `mot_de_passe` varchar(255) NOT NULL,
  `role` enum('ADMIN','CLIENT','GUIDE_TOURISTIQUE') NOT NULL DEFAULT 'CLIENT',
  `statut` enum('ACTIVE','DESACTIVE') NOT NULL DEFAULT 'ACTIVE',
  `date_creation` date NOT NULL,
  `telephone` varchar(30) DEFAULT NULL,
  `adresse` varchar(255) DEFAULT NULL,
  `photo` varchar(255) DEFAULT NULL,
  `bio` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user`
--

INSERT INTO `user` (`id_user`, `nom`, `prenom`, `email`, `mot_de_passe`, `role`, `statut`, `date_creation`, `telephone`, `adresse`, `photo`, `bio`) VALUES
(0, 'debbabi', 'mariem', 'meriemdebbabi24@gmail.com', '$2a$10$4GNzautAIkDXGgukwISDLOcH01bwmRCISL/I9ACVflvafw1IMdQIi', 'CLIENT', 'ACTIVE', '2026-03-03', '23363082', 'qsggfddq', NULL, NULL),
(5, 'meriem', 'meriem', 'meriem@gmail.com', '123456', 'ADMIN', 'ACTIVE', '2026-02-19', '254685268565', 'mqlsdkj:fDJF', 'C:\\Users\\talel\\Pictures\\Screenshots\\Screenshot 2025-10-26 165008.png', ';:hkjn:jkk:mlkmùjlkguijk,'),
(13, 'mim', 'mimi', 'gharbiaziz474@gmail.com', '$2a$10$mWpZiSiwpel6l/6IVO1/4etFXc8SnK9zVtys763dDkfhS7yG2mpwq', 'CLIENT', 'ACTIVE', '2026-03-03', '+21629594571', 'djerba', 'C:\\Users\\Aziz\\Desktop\\projet voyage\\dashboard\\user_photos\\capture_1772511013067.jpg', NULL),
(14, 'seddiki', 'mohamed', 'seddikim3ddy2003@gmail.com', '$2a$10$Q7lKdfo7VPt3aasl7jVk9eFKNE8pOOsjjZ.PbuosH.Wd0hJ4Cc5Ma', 'CLIENT', 'ACTIVE', '2026-03-03', '96787647', NULL, 'C:\\Users\\Aziz\\Desktop\\projet voyage\\dashboard\\user_photos\\capture_1772516183845.jpg', NULL),
(15, 'ali', 'ali', 'ali@gmail.com', '$2a$10$BcHZ2m6P2GPF5rklNFN9EOB2nHkQnHKglZ2GdlsEBMIDZDy286pk6', 'GUIDE_TOURISTIQUE', 'ACTIVE', '2026-03-03', NULL, NULL, NULL, NULL),
(16, 'validation', 'validation', 'gharbi.aziz1@esprit.tn', '$2a$10$ZVL8efNC95Iq/XCkUQlzI.RcizDMb14uYihQd5VFlfdPODCw7xcwi', 'CLIENT', 'ACTIVE', '2026-03-03', '+216249571', 'djerba', 'C:\\Users\\Aziz\\Desktop\\projet voyage\\dashboard\\user_photos\\capture_1772523947369.jpg', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `voyage`
--

CREATE TABLE `voyage` (
  `id_voyage` int(11) NOT NULL,
  `type_voyage` varchar(80) NOT NULL,
  `date_depart` date NOT NULL,
  `date_retour` date NOT NULL,
  `prix` decimal(10,2) NOT NULL,
  `places_disponibles` int(11) NOT NULL,
  `statut` varchar(50) NOT NULL,
  `id_guide` int(11) NOT NULL,
  `image` varchar(500) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `voyage`
--

INSERT INTO `voyage` (`id_voyage`, `type_voyage`, `date_depart`, `date_retour`, `prix`, `places_disponibles`, `statut`, `id_guide`, `image`) VALUES
(7, 'italy', '2026-03-04', '2026-04-11', 644.10, 12, 'visible', 15, 'C:\\Users\\Aziz\\Pictures\\Screenshots\\Screenshot 2026-03-03 065717.png'),
(8, 'greece', '2026-03-04', '2026-03-14', 2304.00, 10, 'visible', 15, 'C:\\Users\\Aziz\\Pictures\\Screenshots\\Screenshot 2026-03-03 070001.png');

-- --------------------------------------------------------

--
-- Table structure for table `voyage_activite`
--

CREATE TABLE `voyage_activite` (
  `id_voyage` int(11) NOT NULL,
  `id_activite` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `voyage_activite`
--

INSERT INTO `voyage_activite` (`id_voyage`, `id_activite`) VALUES
(8, 10);

-- --------------------------------------------------------

--
-- Table structure for table `voyage_destination`
--

CREATE TABLE `voyage_destination` (
  `id_voyage` int(11) NOT NULL,
  `id_destination` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `voyage_destination`
--

INSERT INTO `voyage_destination` (`id_voyage`, `id_destination`) VALUES
(7, 11),
(8, 10);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `activite`
--
ALTER TABLE `activite`
  ADD PRIMARY KEY (`id_activite`);

--
-- Indexes for table `destination`
--
ALTER TABLE `destination`
  ADD PRIMARY KEY (`id_destination`);

--
-- Indexes for table `favorite_hotel`
--
ALTER TABLE `favorite_hotel`
  ADD PRIMARY KEY (`id_user`,`id_hotel`),
  ADD KEY `id_hotel` (`id_hotel`);

--
-- Indexes for table `forum`
--
ALTER TABLE `forum`
  ADD PRIMARY KEY (`id_forum`),
  ADD KEY `idx_forum_voyage` (`id_voyage`),
  ADD KEY `idx_forum_user` (`id_user`);

--
-- Indexes for table `forum_comment`
--
ALTER TABLE `forum_comment`
  ADD PRIMARY KEY (`id_comment`),
  ADD KEY `id_forum` (`id_forum`),
  ADD KEY `id_user` (`id_user`);

--
-- Indexes for table `forum_reaction`
--
ALTER TABLE `forum_reaction`
  ADD PRIMARY KEY (`id_user`,`id_forum`),
  ADD KEY `id_forum` (`id_forum`);

--
-- Indexes for table `forum_reaction_comment`
--
ALTER TABLE `forum_reaction_comment`
  ADD PRIMARY KEY (`id_user`,`id_comment`),
  ADD KEY `id_comment` (`id_comment`);

--
-- Indexes for table `hotel`
--
ALTER TABLE `hotel`
  ADD PRIMARY KEY (`id_hotel`);

--
-- Indexes for table `notification`
--
ALTER TABLE `notification`
  ADD PRIMARY KEY (`id_notification`),
  ADD KEY `id_user` (`id_user`);

--
-- Indexes for table `reservationhotel`
--
ALTER TABLE `reservationhotel`
  ADD PRIMARY KEY (`id_reservation_hotel`),
  ADD KEY `id_user` (`id_user`),
  ADD KEY `id_hotel` (`id_hotel`);

--
-- Indexes for table `reservationtransport`
--
ALTER TABLE `reservationtransport`
  ADD PRIMARY KEY (`id_reservation_transport`),
  ADD KEY `id_user` (`id_user`);

--
-- Indexes for table `reservationtransport_transport`
--
ALTER TABLE `reservationtransport_transport`
  ADD PRIMARY KEY (`id_reservation_transport`,`id_transport`),
  ADD KEY `fk_rtt_transport` (`id_transport`);

--
-- Indexes for table `reservation_activite`
--
ALTER TABLE `reservation_activite`
  ADD PRIMARY KEY (`id_reservation_activite`),
  ADD KEY `id_user` (`id_user`),
  ADD KEY `id_voyage` (`id_voyage`),
  ADD KEY `id_activite` (`id_activite`);

--
-- Indexes for table `reservation_voyage`
--
ALTER TABLE `reservation_voyage`
  ADD PRIMARY KEY (`id_reservation_voyage`),
  ADD KEY `id_user` (`id_user`),
  ADD KEY `id_voyage` (`id_voyage`);

--
-- Indexes for table `transportlocal`
--
ALTER TABLE `transportlocal`
  ADD PRIMARY KEY (`id_transport`),
  ADD KEY `idx_transportlocal_voyage` (`id_voyage`);

--
-- Indexes for table `user`
--
ALTER TABLE `user`
  ADD PRIMARY KEY (`id_user`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `voyage`
--
ALTER TABLE `voyage`
  ADD PRIMARY KEY (`id_voyage`),
  ADD KEY `fk_voyage_guide` (`id_guide`);

--
-- Indexes for table `voyage_activite`
--
ALTER TABLE `voyage_activite`
  ADD PRIMARY KEY (`id_voyage`,`id_activite`),
  ADD KEY `fk_voyact_activite` (`id_activite`);

--
-- Indexes for table `voyage_destination`
--
ALTER TABLE `voyage_destination`
  ADD PRIMARY KEY (`id_voyage`,`id_destination`),
  ADD KEY `fk_voydest_destination` (`id_destination`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `activite`
--
ALTER TABLE `activite`
  MODIFY `id_activite` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `destination`
--
ALTER TABLE `destination`
  MODIFY `id_destination` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `forum`
--
ALTER TABLE `forum`
  MODIFY `id_forum` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `forum_comment`
--
ALTER TABLE `forum_comment`
  MODIFY `id_comment` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `hotel`
--
ALTER TABLE `hotel`
  MODIFY `id_hotel` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `notification`
--
ALTER TABLE `notification`
  MODIFY `id_notification` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=44;

--
-- AUTO_INCREMENT for table `reservationhotel`
--
ALTER TABLE `reservationhotel`
  MODIFY `id_reservation_hotel` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=31;

--
-- AUTO_INCREMENT for table `reservationtransport`
--
ALTER TABLE `reservationtransport`
  MODIFY `id_reservation_transport` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=34;

--
-- AUTO_INCREMENT for table `reservation_activite`
--
ALTER TABLE `reservation_activite`
  MODIFY `id_reservation_activite` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `reservation_voyage`
--
ALTER TABLE `reservation_voyage`
  MODIFY `id_reservation_voyage` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=49;

--
-- AUTO_INCREMENT for table `transportlocal`
--
ALTER TABLE `transportlocal`
  MODIFY `id_transport` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `user`
--
ALTER TABLE `user`
  MODIFY `id_user` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `voyage`
--
ALTER TABLE `voyage`
  MODIFY `id_voyage` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `forum`
--
ALTER TABLE `forum`
  ADD CONSTRAINT `fk_forum_user` FOREIGN KEY (`id_user`) REFERENCES `user` (`id_user`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `reservationhotel`
--
ALTER TABLE `reservationhotel`
  ADD CONSTRAINT `fk_reshotel_hotel` FOREIGN KEY (`id_hotel`) REFERENCES `hotel` (`id_hotel`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_reshotel_user` FOREIGN KEY (`id_user`) REFERENCES `user` (`id_user`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `reservationtransport`
--
ALTER TABLE `reservationtransport`
  ADD CONSTRAINT `fk_restrans_user` FOREIGN KEY (`id_user`) REFERENCES `user` (`id_user`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `reservationtransport_transport`
--
ALTER TABLE `reservationtransport_transport`
  ADD CONSTRAINT `fk_rtt_reservation` FOREIGN KEY (`id_reservation_transport`) REFERENCES `reservationtransport` (`id_reservation_transport`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_rtt_transport` FOREIGN KEY (`id_transport`) REFERENCES `transportlocal` (`id_transport`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `reservation_activite`
--
ALTER TABLE `reservation_activite`
  ADD CONSTRAINT `fk_resact_activite` FOREIGN KEY (`id_activite`) REFERENCES `activite` (`id_activite`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_resact_user` FOREIGN KEY (`id_user`) REFERENCES `user` (`id_user`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_resact_voyage` FOREIGN KEY (`id_voyage`) REFERENCES `voyage` (`id_voyage`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `reservation_voyage`
--
ALTER TABLE `reservation_voyage`
  ADD CONSTRAINT `fk_resvoy_user` FOREIGN KEY (`id_user`) REFERENCES `user` (`id_user`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_resvoy_voyage` FOREIGN KEY (`id_voyage`) REFERENCES `voyage` (`id_voyage`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `voyage`
--
ALTER TABLE `voyage`
  ADD CONSTRAINT `fk_voyage_guide` FOREIGN KEY (`id_guide`) REFERENCES `user` (`id_user`) ON UPDATE CASCADE;

--
-- Constraints for table `voyage_activite`
--
ALTER TABLE `voyage_activite`
  ADD CONSTRAINT `fk_voyact_activite` FOREIGN KEY (`id_activite`) REFERENCES `activite` (`id_activite`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_voyact_voyage` FOREIGN KEY (`id_voyage`) REFERENCES `voyage` (`id_voyage`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `voyage_destination`
--
ALTER TABLE `voyage_destination`
  ADD CONSTRAINT `fk_voydest_destination` FOREIGN KEY (`id_destination`) REFERENCES `destination` (`id_destination`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_voydest_voyage` FOREIGN KEY (`id_voyage`) REFERENCES `voyage` (`id_voyage`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

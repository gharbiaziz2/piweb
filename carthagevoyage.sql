-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Apr 20, 2026 at 10:39 PM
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
(10, 'Excursion en quad à Hammamet', 'Balade guidée en quad à travers les collines et pistes de Hammamet avec pause panoramique.', 2000.00, 90, '2026-03-03', 36.4002, 10.6167, 'uploads/activites/69d7678f4d8c7.jpg'),
(11, 'Excursion en bateau', 'Balade touristique en mer', 120.00, 90, '2026-03-12', 36.8065, 10.1815, 'uploads/activites/69d758b5b41a4.jpg'),
(13, 'tour qua', '', 90.00, 60, '2026-04-11', NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `chat_message`
--

CREATE TABLE `chat_message` (
  `id` int(11) NOT NULL,
  `sender_id` int(11) NOT NULL,
  `recipient_id` int(11) NOT NULL,
  `content` longtext NOT NULL,
  `created_at` datetime NOT NULL,
  `is_read` tinyint(1) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `chat_message`
--

INSERT INTO `chat_message` (`id`, `sender_id`, `recipient_id`, `content`, `created_at`, `is_read`) VALUES
(1, 24, 23, 'hello user', '2026-04-19 09:52:59', 1),
(2, 23, 24, 'hello', '2026-04-19 09:53:19', 1),
(3, 24, 26, 'bonjour user !', '2026-04-20 21:43:54', 1),
(4, 26, 24, 'bonjour admin', '2026-04-20 21:44:48', 1);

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
(12, 'tunisie', 'libya', 'bonjour\r\n'),
(14, 'tunisie', 'france', NULL),
(15, 'tunisie', 'greece', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `doctrine_migration_versions`
--

CREATE TABLE `doctrine_migration_versions` (
  `version` varchar(191) NOT NULL,
  `executed_at` datetime DEFAULT NULL,
  `execution_time` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

--
-- Dumping data for table `doctrine_migration_versions`
--

INSERT INTO `doctrine_migration_versions` (`version`, `executed_at`, `execution_time`) VALUES
('DoctrineMigrations\\Version20260408000001', '2026-04-08 14:07:40', 93),
('DoctrineMigrations\\Version20260408000002', '2026-04-08 16:26:37', 25),
('DoctrineMigrations\\Version20260408010000', '2026-04-08 16:52:47', 84),
('DoctrineMigrations\\Version20260409000001', '2026-04-09 09:52:33', 215),
('DoctrineMigrations\\Version20260416090000', '2026-04-16 22:23:50', 33),
('DoctrineMigrations\\Version20260416100000', '2026-04-16 22:42:05', 23),
('DoctrineMigrations\\Version20260417090000', '2026-04-17 21:31:11', 153),
('DoctrineMigrations\\Version20260419000001', '2026-04-19 09:52:39', 274),
('DoctrineMigrations\\Version20260419010000', '2026-04-19 09:58:55', 18),
('DoctrineMigrations\\Version20260419020000', '2026-04-19 20:12:17', 245),
('DoctrineMigrations\\Version20260419030000', '2026-04-19 20:21:36', 36),
('DoctrineMigrations\\Version20260419040000', '2026-04-19 20:33:39', 54);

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
(13, 4),
(23, 5),
(23, 7),
(25, 5);

-- --------------------------------------------------------

--
-- Table structure for table `forum`
--

CREATE TABLE `forum` (
  `id_forum` int(11) NOT NULL,
  `contenu` text NOT NULL,
  `date_envoi` datetime NOT NULL DEFAULT current_timestamp(),
  `id_user` int(11) NOT NULL,
  `id_voyage` int(11) NOT NULL,
  `titre` varchar(255) DEFAULT NULL,
  `status` varchar(50) NOT NULL DEFAULT 'ACTIVE'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `forum`
--

INSERT INTO `forum` (`id_forum`, `contenu`, `date_envoi`, `id_user`, `id_voyage`, `titre`, `status`) VALUES
(13, 'amazimg', '2026-03-03 05:14:40', 13, 7, NULL, 'ACTIVE'),
(14, 'very good', '2026-03-03 08:51:13', 16, 7, NULL, 'ACTIVE'),
(27, 'greattttttttt', '2026-04-10 10:33:37', 20, 14, 'meriem', 'INACTIVE'),
(30, 'greattttttt', '2026-04-10 12:28:56', 21, 8, 'voyage', 'ACTIVE'),
(31, 'we will have a great trip', '2026-04-10 12:47:03', 22, 7, 'travel', 'INACTIVE');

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
(9, 13, 13, 'i dont like it', '2026-03-03 09:10:18');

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
(13, 13, -1),
(20, 27, 1),
(21, 30, 1),
(22, 31, -1),
(25, 14, 1);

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
(2, 1, -1),
(10, 2, -1),
(13, 6, -1),
(13, 8, -1);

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
(4, 'Le Grand Hôtel Parisien', 'France', 'Paris', 150.00, 'Un charmant hôtel situé au cœur de Paris, offrant une belle vue et un accès rapide aux transports.', 2.3522, 48.8566, '/uploads/hotels/hotel_69d6dcc36f8e7.jpg'),
(5, 'Hôtel de la Baie des Anges', 'France', 'Nice', 120.00, 'Un magnifique hôtel en bord de mer avec vue sur la Promenade des Anglais, parfait pour des vacances ensoleillées.', 7.2619, 43.696, '/uploads/hotels/hotel_69d6dcd47fdce.jpg'),
(6, 'mouradi', 'tunisie', 'sousse', 250.00, 'hotel de luxe 4 etoile', NULL, NULL, '/uploads/hotels/hotel_69d8ad6fac2f6.jpg'),
(7, 'radisson blue', 'tunisie', 'tunis', 600.00, 'hotel 5 etoile de luxe', NULL, NULL, '/uploads/hotels/hotel_69d8dc4d6f95b.jpg');

-- --------------------------------------------------------

--
-- Table structure for table `hotel_chambre`
--

CREATE TABLE `hotel_chambre` (
  `id_chambre` int(11) NOT NULL,
  `id_hotel` int(11) NOT NULL,
  `numero_chambre` varchar(50) NOT NULL,
  `type_chambre` varchar(100) NOT NULL,
  `prix_chambre` decimal(10,2) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `image` varchar(500) DEFAULT NULL,
  `disponible` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `hotel_chambre`
--

INSERT INTO `hotel_chambre` (`id_chambre`, `id_hotel`, `numero_chambre`, `type_chambre`, `prix_chambre`, `description`, `image`, `disponible`) VALUES
(1, 4, '210', 'Double', 120.00, 'nuité vue sur mer', '/uploads/chambres/chambre_69d6715f5a80f.jpg', 0),
(2, 6, '250', 'Suite', 520.00, 'chambre vue maire', '/uploads/chambres/chambre_69d8adb94a452.jpg', 1),
(3, 7, '500', 'Suite', 1000.00, 'fgoirgreohgoitgtroirh', '/uploads/chambres/chambre_69d8dcd610319.webp', 1);

-- --------------------------------------------------------

--
-- Table structure for table `hotel_reaction`
--

CREATE TABLE `hotel_reaction` (
  `id_hotel` int(11) NOT NULL,
  `id_user` int(11) NOT NULL,
  `reaction` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `hotel_reaction`
--

INSERT INTO `hotel_reaction` (`id_hotel`, `id_user`, `reaction`) VALUES
(5, 23, 1),
(5, 25, -1),
(6, 23, -1);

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
(43, 16, 'Nouvelle activité : Excursion en bateau (120 TND).', '2026-03-03 09:43:32', 0),
(44, 5, 'Nouvelle suggestion de voyage de monta monta pour marroc.', '2026-04-17 21:32:12', 0),
(45, 17, 'Nouvelle suggestion de voyage de monta monta pour marroc.', '2026-04-17 21:32:12', 0),
(46, 19, 'Nouvelle suggestion de voyage de monta monta pour marroc.', '2026-04-17 21:32:12', 0),
(47, 24, 'Nouvelle suggestion de voyage de monta monta pour marroc.', '2026-04-17 21:32:12', 1),
(48, 5, 'Nouvelle suggestion de voyage de monta monta pour nabeul.', '2026-04-17 21:41:39', 0),
(49, 17, 'Nouvelle suggestion de voyage de monta monta pour nabeul.', '2026-04-17 21:41:39', 0),
(50, 19, 'Nouvelle suggestion de voyage de monta monta pour nabeul.', '2026-04-17 21:41:39', 0),
(51, 24, 'Nouvelle suggestion de voyage de monta monta pour nabeul.', '2026-04-17 21:41:39', 1),
(52, 5, 'Offre voyage [VOYAGE_OFFER:15] india: remise de 20% active, 3600.00 TND au lieu de 4500.00 TND, depart dans 1 jour(s).', '2026-04-19 08:47:45', 0),
(53, 17, 'Offre voyage [VOYAGE_OFFER:15] india: remise de 20% active, 3600.00 TND au lieu de 4500.00 TND, depart dans 1 jour(s).', '2026-04-19 08:47:45', 0),
(54, 19, 'Offre voyage [VOYAGE_OFFER:15] india: remise de 20% active, 3600.00 TND au lieu de 4500.00 TND, depart dans 1 jour(s).', '2026-04-19 08:47:45', 0),
(55, 24, 'Offre voyage [VOYAGE_OFFER:15] india: remise de 20% active, 3600.00 TND au lieu de 4500.00 TND, depart dans 1 jour(s).', '2026-04-19 08:47:45', 1),
(56, 5, 'Nouvelle suggestion de voyage de Montassar Ahmed pour nabeul.', '2026-04-19 22:32:45', 0),
(57, 17, 'Nouvelle suggestion de voyage de Montassar Ahmed pour nabeul.', '2026-04-19 22:32:45', 0),
(58, 19, 'Nouvelle suggestion de voyage de Montassar Ahmed pour nabeul.', '2026-04-19 22:32:45', 0),
(59, 24, 'Nouvelle suggestion de voyage de Montassar Ahmed pour nabeul.', '2026-04-19 22:32:45', 1),
(60, 25, 'Your reservation for the activity \"Excursion en bateau\" has been created successfully.', '2026-04-19 22:40:31', 1),
(61, 25, 'Your reservation for the activity \"Excursion en bateau\" has been created successfully.', '2026-04-20 19:49:04', 1),
(62, 5, 'Nouvelle suggestion de voyage de Montassar Mediouni pour el kef.', '2026-04-20 21:50:25', 0),
(63, 17, 'Nouvelle suggestion de voyage de Montassar Mediouni pour el kef.', '2026-04-20 21:50:25', 0),
(64, 19, 'Nouvelle suggestion de voyage de Montassar Mediouni pour el kef.', '2026-04-20 21:50:25', 0),
(65, 24, 'Nouvelle suggestion de voyage de Montassar Mediouni pour el kef.', '2026-04-20 21:50:25', 1),
(66, 5, 'Offre voyage [VOYAGE_OFFER:10] egypt: remise de 20% active, 800.00 TND au lieu de 1000.00 TND, depart dans 0 jour(s).', '2026-04-20 21:57:33', 0),
(67, 17, 'Offre voyage [VOYAGE_OFFER:10] egypt: remise de 20% active, 800.00 TND au lieu de 1000.00 TND, depart dans 0 jour(s).', '2026-04-20 21:57:33', 0),
(68, 19, 'Offre voyage [VOYAGE_OFFER:10] egypt: remise de 20% active, 800.00 TND au lieu de 1000.00 TND, depart dans 0 jour(s).', '2026-04-20 21:57:33', 0),
(69, 24, 'Offre voyage [VOYAGE_OFFER:10] egypt: remise de 20% active, 800.00 TND au lieu de 1000.00 TND, depart dans 0 jour(s).', '2026-04-20 21:57:33', 1),
(70, 26, 'Your reservation for the activity \"Excursion en quad à Hammamet\" has been created successfully.', '2026-04-20 22:16:05', 1);

-- --------------------------------------------------------

--
-- Table structure for table `programme_voyage`
--

CREATE TABLE `programme_voyage` (
  `id_programme` int(11) NOT NULL,
  `id_voyage` int(11) NOT NULL,
  `jour` int(11) NOT NULL,
  `titre` varchar(150) NOT NULL,
  `description` longtext NOT NULL,
  `lieu` varchar(120) NOT NULL,
  `heure_debut` time NOT NULL,
  `heure_fin` time NOT NULL,
  `image` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `programme_voyage`
--

INSERT INTO `programme_voyage` (`id_programme`, `id_voyage`, `jour`, `titre`, `description`, `lieu`, `heure_debut`, `heure_fin`, `image`) VALUES
(3, 7, 1, 'Arrivée et Installation', 'Accueil à l\'aéroport et transfert à l\'hôtel', 'Aéroport de Tunis', '10:00:00', '12:00:00', '/uploads/programmes/programme_69d6d6ffea3e3.png'),
(4, 7, 2, 'Visite de la Médina', 'Exploration des souks et monuments historiques de la vieille ville', 'Tunis Médina', '09:00:00', '13:00:00', NULL),
(5, 7, 3, 'Plage de Hammamet', 'Détente sur la plage, baignade et activités aquatiques', 'Hammamet Beach', '08:00:00', '17:00:00', NULL),
(7, 10, 1, 'losir', 'aaaaaaaaaaaaaaaassssss', 'beach bar', '00:00:00', '00:00:00', '/uploads/programmes/programme_69d668f95036b.webp'),
(8, 10, 1, 'loisiraa', 'aaaaaaaaaaaaaaaaaa', 'beach', '00:00:00', '00:00:00', '/uploads/programmes/programme_69d6696f070dc.jpg'),
(10, 15, 1, 'arrivage', 'jdjdjdhdhhshshshsshshshshshsh', 'turkie', '00:00:00', '00:00:00', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `reservationtransport`
--

CREATE TABLE `reservationtransport` (
  `id_reservation_transport` int(11) NOT NULL,
  `date_reservation` date NOT NULL,
  `statut` enum('EN_ATTENTE','CONFIRMEE','ANNULEE') NOT NULL DEFAULT 'EN_ATTENTE',
  `prix_total` decimal(10,2) NOT NULL,
  `id_user` int(11) NOT NULL,
  `phone_number` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `reservationtransport`
--

INSERT INTO `reservationtransport` (`id_reservation_transport`, `date_reservation`, `statut`, `prix_total`, `id_user`, `phone_number`) VALUES
(21, '2026-03-03', 'CONFIRMEE', 1000.00, 13, NULL),
(22, '2026-03-03', 'CONFIRMEE', 1000.00, 13, NULL),
(23, '2026-03-03', 'CONFIRMEE', 1000.00, 13, NULL),
(24, '2026-03-03', 'CONFIRMEE', 1000.00, 13, NULL),
(25, '2026-03-03', 'CONFIRMEE', 1000.00, 13, NULL),
(26, '2026-03-03', 'CONFIRMEE', 1000.00, 13, NULL),
(27, '2026-03-03', 'CONFIRMEE', 1000.00, 14, NULL),
(28, '2026-03-03', 'CONFIRMEE', 1000.00, 14, NULL),
(29, '2026-03-03', 'CONFIRMEE', 1000.00, 14, NULL),
(30, '2026-03-03', 'CONFIRMEE', 1000.00, 14, NULL),
(31, '2026-03-03', 'CONFIRMEE', 10.00, 13, NULL),
(32, '2026-03-03', 'CONFIRMEE', 10.00, 13, NULL),
(33, '2026-04-02', 'CONFIRMEE', 10.00, 5, NULL),
(34, '2026-04-08', 'CONFIRMEE', 10.00, 18, '52345689'),
(35, '2026-04-09', 'EN_ATTENTE', 1000.00, 18, NULL),
(36, '2026-04-09', 'ANNULEE', 100.00, 18, NULL),
(37, '2026-04-09', 'CONFIRMEE', 2000.00, 18, '24578963'),
(38, '2026-04-10', 'CONFIRMEE', 40.00, 20, '96350048'),
(44, '2026-04-19', 'EN_ATTENTE', 100.00, 23, NULL),
(45, '2026-04-19', 'EN_ATTENTE', 20.00, 23, NULL),
(46, '2026-04-19', 'CONFIRMEE', 100.00, 23, NULL),
(47, '2026-04-19', 'CONFIRMEE', 100.00, 25, '25095455'),
(48, '2026-04-19', 'EN_ATTENTE', 100.00, 25, NULL),
(49, '2026-04-19', 'EN_ATTENTE', 20.00, 25, NULL),
(50, '2026-04-19', 'CONFIRMEE', 20.00, 25, NULL),
(51, '2026-04-20', 'CONFIRMEE', 100.00, 26, NULL),
(52, '2026-04-20', 'ANNULEE', 100.00, 26, NULL);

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
(36, 5),
(38, 7),
(44, 5),
(45, 7),
(46, 5),
(47, 5),
(48, 5),
(49, 7),
(50, 7),
(51, 5),
(52, 5);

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
  `id_activite` int(11) NOT NULL,
  `phone_number` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `reservation_activite`
--

INSERT INTO `reservation_activite` (`id_reservation_activite`, `date_reservation`, `statut`, `montant_total`, `id_user`, `id_voyage`, `id_activite`, `phone_number`) VALUES
(15, '2026-03-03', 'ANNULEE', 120.00, 0, 7, 10, ''),
(19, '2026-03-03', 'CONFIRMEE', 120.00, 13, 7, 10, NULL),
(26, '2026-04-09', 'CONFIRMEE', 120.00, 18, 11, 10, '97494971'),
(27, '2026-04-09', 'EN_ATTENTE', 120.00, 18, 10, 10, NULL),
(28, '2026-04-10', 'CONFIRMEE', 2000.00, 20, 14, 10, '97494971'),
(29, '2026-04-10', 'CONFIRMEE', 120.00, 20, 14, 11, '97494971'),
(30, '2026-04-10', 'CONFIRMEE', 90.00, 20, 15, 13, '97494971'),
(31, '2026-04-19', 'EN_ATTENTE', 2000.00, 25, 7, 10, NULL),
(32, '2026-04-19', 'EN_ATTENTE', 120.00, 25, 7, 11, NULL),
(33, '2026-04-20', 'CONFIRMEE', 120.00, 25, 7, 11, '25095455'),
(34, '2026-04-20', 'EN_ATTENTE', 2000.00, 26, 14, 10, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `reservation_chambre`
--

CREATE TABLE `reservation_chambre` (
  `id_reservation_chambre` int(11) NOT NULL,
  `id_user` int(11) NOT NULL,
  `id_chambre` int(11) NOT NULL,
  `date_checkin` date NOT NULL,
  `date_checkout` date NOT NULL,
  `prix_total` decimal(10,2) NOT NULL,
  `discount` decimal(5,2) NOT NULL DEFAULT 0.00,
  `date_reservation` datetime DEFAULT NULL,
  `statut` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `reservation_chambre`
--

INSERT INTO `reservation_chambre` (`id_reservation_chambre`, `id_user`, `id_chambre`, `date_checkin`, `date_checkout`, `prix_total`, `discount`, `date_reservation`, `statut`) VALUES
(1, 18, 1, '2026-04-09', '2026-04-12', 360.00, 0.00, '2026-04-08 17:22:07', 'confirmée'),
(2, 18, 1, '2026-04-09', '2026-04-13', 480.00, 0.00, '2026-04-08 19:44:49', 'annulée'),
(3, 18, 1, '2026-04-10', '2026-04-14', 480.00, 0.00, '2026-04-09 10:41:40', 'en attente'),
(5, 15, 1, '2026-04-15', '2026-04-20', 600.00, 0.00, '2026-04-09 10:42:11', 'confirmée'),
(6, 18, 1, '2026-04-09', '2026-04-15', 720.00, 0.00, '2026-04-09 18:06:09', 'confirmée'),
(7, 20, 3, '2026-04-16', '2026-04-23', 7000.00, 0.00, '2026-04-10 13:23:30', 'confirmée'),
(8, 23, 3, '2026-04-16', '2026-04-19', 2850.00, 5.00, '2026-04-16 22:49:57', 'confirmée'),
(9, 25, 3, '2026-04-20', '2026-04-21', 1000.00, 0.00, '2026-04-19 22:42:57', 'confirmée');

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
  `id_voyage` int(11) NOT NULL,
  `numero_client` varchar(50) DEFAULT NULL,
  `bagage_weight` decimal(8,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `reservation_voyage`
--

INSERT INTO `reservation_voyage` (`id_reservation_voyage`, `date_reservation`, `statut`, `montant_total`, `id_user`, `id_voyage`, `numero_client`, `bagage_weight`) VALUES
(47, '2026-03-03', 'EN_ATTENTE', 924.10, 13, 7, NULL, NULL),
(48, '2026-04-02', 'EN_ATTENTE', 774.10, 5, 7, NULL, NULL),
(60, '2026-04-08', 'CONFIRMEE', 0.00, 18, 10, 'k,', NULL),
(62, '2026-04-09', 'CONFIRMEE', 644.10, 18, 7, 'client-95', 23.00),
(65, '2026-04-10', 'CONFIRMEE', 4000.00, 20, 14, '96787647', 2.00),
(66, '2026-04-10', 'CONFIRMEE', 4500.00, 20, 15, '96787647', 22.00),
(67, '2026-04-17', 'CONFIRMEE', 644.10, 23, 7, 'ziad,sd', 25.00),
(68, '2026-04-17', 'CONFIRMEE', 100.00, 23, 11, 'd;dssdvsdjn', 21.00),
(69, '2026-04-17', 'CONFIRMEE', 4500.00, 23, 15, 'dpppzd5', 17.00),
(70, '2026-04-17', 'CONFIRMEE', 4000.00, 23, 14, 'medda-aa4', 50.00),
(71, '2026-04-18', 'CONFIRMEE', 0.00, 23, 10, 'dsvsdv', 23.00),
(72, '2026-04-19', 'CONFIRMEE', 644.10, 25, 7, 'dsvsdv', 255.00),
(73, '2026-04-20', 'CONFIRMEE', 3200.00, 26, 14, 'medda-aa4', 243.00);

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
(5, 'tunisair', 'VOL', 'tunis', 'france', '2026-04-09', '2026-04-09', 100.00, 11, 4),
(7, 'bolt', 'VOITURE', 'centre ville', 'boumhal', '2026-04-10', '2026-04-10', 20.00, 10, 0);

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
  `statut` enum('ACTIVE','DESACTIVE','BANNED') NOT NULL DEFAULT 'ACTIVE',
  `date_creation` date NOT NULL,
  `telephone` varchar(30) DEFAULT NULL,
  `adresse` varchar(255) DEFAULT NULL,
  `photo` varchar(255) DEFAULT NULL,
  `bio` varchar(255) DEFAULT NULL,
  `bad_word_count` int(11) NOT NULL DEFAULT 0,
  `google_id` varchar(255) DEFAULT NULL,
  `google_avatar` varchar(255) DEFAULT NULL,
  `reset_password_token` varchar(255) DEFAULT NULL,
  `reset_password_expires_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user`
--

INSERT INTO `user` (`id_user`, `nom`, `prenom`, `email`, `mot_de_passe`, `role`, `statut`, `date_creation`, `telephone`, `adresse`, `photo`, `bio`, `bad_word_count`, `google_id`, `google_avatar`, `reset_password_token`, `reset_password_expires_at`) VALUES
(0, 'debbabi', 'mariem', 'meriemdebbabi24@gmail.com', '$2a$10$4GNzautAIkDXGgukwISDLOcH01bwmRCISL/I9ACVflvafw1IMdQIi', 'CLIENT', 'ACTIVE', '2026-03-03', '23363082', 'qsggfddq', NULL, NULL, 0, NULL, NULL, NULL, NULL),
(5, 'meriem', 'meriem', 'meriem@gmail.com', '123456', 'ADMIN', 'ACTIVE', '2026-02-19', '254685268565', 'mqlsdkj:fDJF', 'C:\\Users\\talel\\Pictures\\Screenshots\\Screenshot 2025-10-26 165008.png', ';:hkjn:jkk:mlkmùjlkguijk,', 0, NULL, NULL, NULL, NULL),
(13, 'mim', 'mimi', 'gharbiaziz474@gmail.com', '$2a$10$mWpZiSiwpel6l/6IVO1/4etFXc8SnK9zVtys763dDkfhS7yG2mpwq', 'CLIENT', 'ACTIVE', '2026-03-03', '+21629594571', 'djerba', 'C:\\Users\\Aziz\\Desktop\\projet voyage\\dashboard\\user_photos\\capture_1772511013067.jpg', NULL, 0, NULL, NULL, NULL, NULL),
(14, 'seddiki', 'mohamed', 'seddikim3ddy2003@gmail.com', '$2a$10$Q7lKdfo7VPt3aasl7jVk9eFKNE8pOOsjjZ.PbuosH.Wd0hJ4Cc5Ma', 'CLIENT', 'ACTIVE', '2026-03-03', '96787647', NULL, 'C:\\Users\\Aziz\\Desktop\\projet voyage\\dashboard\\user_photos\\capture_1772516183845.jpg', NULL, 0, NULL, NULL, NULL, NULL),
(15, 'ali', 'ali', 'ali@gmail.com', '$2a$10$BcHZ2m6P2GPF5rklNFN9EOB2nHkQnHKglZ2GdlsEBMIDZDy286pk6', 'GUIDE_TOURISTIQUE', 'ACTIVE', '2026-03-03', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL, NULL),
(16, 'validation', 'validation', 'gharbi.aziz1@esprit.tn', '$2a$10$ZVL8efNC95Iq/XCkUQlzI.RcizDMb14uYihQd5VFlfdPODCw7xcwi', 'CLIENT', 'ACTIVE', '2026-03-03', '+216249571', 'djerba', 'C:\\Users\\Aziz\\Desktop\\projet voyage\\dashboard\\user_photos\\capture_1772523947369.jpg', NULL, 0, NULL, NULL, NULL, NULL),
(17, 'aloulou', 'ahmed', 'ahmed@gmail.com', '$2y$13$feAode7IYUpLpxW9phnHXOljZjXnzfjS4Nfx042nSDASF9cHivJZS', 'ADMIN', 'ACTIVE', '2026-04-07', '51456789', 'djerba', '/uploads/profiles/69d56d316bc35.jpg', 'life is good', 0, NULL, NULL, NULL, NULL),
(18, 'meddd', 'kais', 'kais@gmail.com', '$2y$13$7XCIURdb7IGObFiLg8lxg.ckZMvMr/nEaIulTuX4U4dOknT/PrU46', 'CLIENT', 'ACTIVE', '2026-04-08', NULL, 'mourneg', '/uploads/profiles/69d7c5fa65290.jpg', 'mercedes cle 63', 0, NULL, NULL, NULL, NULL),
(19, 'debbabi', 'meriem', 'meriemm@gmail.com', '$2y$13$ugK5CXG63CYH5H.HURZk2usdfi5uO0BFtanHzNZElP.nrXAy.ivsa', 'ADMIN', 'ACTIVE', '2026-04-10', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL, NULL),
(20, 'mimi', 'mimi', 'mimi@gmail.com', '$2y$13$j03b1HtWFXVpi5iwij9XjeuTG6Myg2my/OFDQprQw8h6hOmnS5x..', 'CLIENT', 'ACTIVE', '2026-04-10', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL, NULL),
(21, 'test', 'test', 'test@gmail.com', '$2y$13$v2bdOK1GN.62LMcKBBV4zOq1kIqbwG9p7wgOdp7P.shimfvVo7j/y', 'CLIENT', 'ACTIVE', '2026-04-10', '123456789', 'djerba', NULL, 'developper', 0, NULL, NULL, NULL, NULL),
(22, 'validation', 'validation', 'validation@gmail.com', '$2y$13$/XftLdjihBjEEaU9k/xUd.w1tBmuaZ9byYhRyZL.o46yp6Y1XnUZG', 'CLIENT', 'ACTIVE', '2026-04-10', '29594571', 'djerba', '/uploads/profiles/69d8d48a34cc5.webp', 'travel is great', 0, NULL, NULL, NULL, NULL),
(23, 'monta', 'monta', 'mediounimontassar70@gmail.com', '$2y$13$sxRe3YcALRUXQaWrCaOypOsHSdXlIohgWzV4F/9HmVc71XBBerGoW', 'CLIENT', 'ACTIVE', '2026-04-16', NULL, NULL, NULL, NULL, 4, NULL, NULL, NULL, NULL),
(24, 'MEDIOUNI', 'MONTASSAR', 'tasstas@gmail.fr', '$2y$13$QchDM/T6m0KJsoHlBP40eeFm6IKXG6iDg3NlRvwhpBCNEW6TTnv/S', 'ADMIN', 'ACTIVE', '2026-04-16', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL, NULL),
(25, 'Ahmed', 'Montassar', 'ahmedmontassar885@gmail.com', '$2y$13$Pqh5jnjsyqcRvLyGKT9TGuPItj8VrENwDZ.t52x3BgkmXemdhNDPq', 'CLIENT', 'BANNED', '2026-04-19', NULL, NULL, 'https://lh3.googleusercontent.com/a/ACg8ocJXqiuh6lWi5hErsfrF2hxjpmbXIGXPe-EzV9v1nV7ewv2HtA=s96-c', NULL, 3, '102145783868690043253', 'https://lh3.googleusercontent.com/a/ACg8ocJXqiuh6lWi5hErsfrF2hxjpmbXIGXPe-EzV9v1nV7ewv2HtA=s96-c', '86387d0d7abe7608b849daa1a147cd7654db8f6676b81f53d4cd6562bbc4b906', '2026-04-20 22:38:06'),
(26, 'Mediouni', 'Montassar', 'mediounimontassar61@gmail.com', '$2y$13$QK0zvSDdTY96vaQ1DS5FrOx0jh7A3Us.nXqy3yKsCx35NYnGZNmiS', 'CLIENT', 'ACTIVE', '2026-04-20', NULL, NULL, 'https://lh3.googleusercontent.com/a/ACg8ocKnKwn0lO89WkL1BD5LqdiNyCBDNa-47G14ANAroHmoVzyl3g=s96-c', NULL, 0, '117308754649547369727', 'https://lh3.googleusercontent.com/a/ACg8ocKnKwn0lO89WkL1BD5LqdiNyCBDNa-47G14ANAroHmoVzyl3g=s96-c', NULL, NULL);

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
(7, 'italy', '2026-03-04', '2026-04-11', 644.10, 5, 'visible', 15, '/uploads/voyages/voyage_69d6d7da88974.webp'),
(10, 'egypt', '2026-04-20', '2026-04-23', 1000.00, 8, 'visible', 17, '/uploads/voyages/voyage_69d66847e2fe5.webp'),
(11, 'egypt', '2026-04-08', '2026-04-08', 100.00, 11, 'visible', 17, '/uploads/voyages/voyage_69d668187fc81.jpg'),
(14, 'turkie', '2026-04-21', '2026-04-22', 4000.00, 2, 'hidden', 19, '/uploads/voyages/voyage_69d8aeff61244.jpg'),
(15, 'india', '2026-04-20', '2026-04-24', 4500.00, 8, 'visible', 19, '/uploads/voyages/voyage_69d8d7a67bf30.webp');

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
(7, 10),
(10, 11);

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
(11, 12),
(14, 12),
(15, 14);

-- --------------------------------------------------------

--
-- Table structure for table `voyage_suggestion`
--

CREATE TABLE `voyage_suggestion` (
  `id_suggestion` int(11) NOT NULL,
  `id_user` int(11) DEFAULT NULL,
  `full_name` varchar(120) NOT NULL,
  `email` varchar(180) NOT NULL,
  `destination` varchar(150) NOT NULL,
  `departure_city` varchar(120) DEFAULT NULL,
  `desired_date` date DEFAULT NULL,
  `budget` decimal(10,2) DEFAULT NULL,
  `message` longtext NOT NULL,
  `status` varchar(30) NOT NULL,
  `created_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `voyage_suggestion`
--

INSERT INTO `voyage_suggestion` (`id_suggestion`, `id_user`, `full_name`, `email`, `destination`, `departure_city`, `desired_date`, `budget`, `message`, `status`, `created_at`) VALUES
(1, 23, 'monta monta', 'montassaaarmediouniiii@gmail.com', 'marroc', 'tunis', '2026-04-18', 1000.00, 'weeeeeeeeeeeeeeeeeeeeeeeeeddd', 'REVIEWED', '2026-04-17 21:32:12'),
(2, 23, 'monta monta', 'montassaaarmediouniiii@gmail.com', 'nabeul', 'tunis', '2026-04-18', 100.00, 'mamamamamiyaaaa', 'REVIEWED', '2026-04-17 21:41:39'),
(3, 25, 'Montassar Ahmed', 'ahmedmontassar885@gmail.com', 'nabeul', 'tunis', NULL, 100.00, 'hhhhh', 'NEW', '2026-04-19 22:32:45'),
(4, 26, 'Montassar Mediouni', 'mediounimontassar61@gmail.com', 'el kef', 'tunis', '2026-04-21', 100.00, 'je veux ce voyage', 'REVIEWED', '2026-04-20 21:50:25');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `activite`
--
ALTER TABLE `activite`
  ADD PRIMARY KEY (`id_activite`);

--
-- Indexes for table `chat_message`
--
ALTER TABLE `chat_message`
  ADD PRIMARY KEY (`id`),
  ADD KEY `IDX_CHAT_MESSAGE_SENDER` (`sender_id`),
  ADD KEY `IDX_CHAT_MESSAGE_RECIPIENT` (`recipient_id`);

--
-- Indexes for table `destination`
--
ALTER TABLE `destination`
  ADD PRIMARY KEY (`id_destination`);

--
-- Indexes for table `doctrine_migration_versions`
--
ALTER TABLE `doctrine_migration_versions`
  ADD PRIMARY KEY (`version`);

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
-- Indexes for table `hotel_chambre`
--
ALTER TABLE `hotel_chambre`
  ADD PRIMARY KEY (`id_chambre`),
  ADD KEY `FK_HOTEL_CHAMBRE_HOTEL` (`id_hotel`);

--
-- Indexes for table `hotel_reaction`
--
ALTER TABLE `hotel_reaction`
  ADD PRIMARY KEY (`id_hotel`,`id_user`),
  ADD KEY `IDX_HOTEL_REACTION_HOTEL` (`id_hotel`),
  ADD KEY `IDX_HOTEL_REACTION_USER` (`id_user`);

--
-- Indexes for table `notification`
--
ALTER TABLE `notification`
  ADD PRIMARY KEY (`id_notification`),
  ADD KEY `id_user` (`id_user`);

--
-- Indexes for table `programme_voyage`
--
ALTER TABLE `programme_voyage`
  ADD PRIMARY KEY (`id_programme`),
  ADD KEY `IDX_PROGRAMME_VOYAGE` (`id_voyage`);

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
-- Indexes for table `reservation_chambre`
--
ALTER TABLE `reservation_chambre`
  ADD PRIMARY KEY (`id_reservation_chambre`),
  ADD KEY `FK_RESERVATION_CHAMBRE_USER` (`id_user`),
  ADD KEY `FK_RESERVATION_CHAMBRE_CHAMBRE` (`id_chambre`);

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
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `UNIQ_8D93D649A0D96FBF` (`google_id`),
  ADD UNIQUE KEY `UNIQ_8D93D649CBD31E09` (`reset_password_token`);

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
-- Indexes for table `voyage_suggestion`
--
ALTER TABLE `voyage_suggestion`
  ADD PRIMARY KEY (`id_suggestion`),
  ADD KEY `IDX_6D2D6FB6A76ED395` (`id_user`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `activite`
--
ALTER TABLE `activite`
  MODIFY `id_activite` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `chat_message`
--
ALTER TABLE `chat_message`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `destination`
--
ALTER TABLE `destination`
  MODIFY `id_destination` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `forum`
--
ALTER TABLE `forum`
  MODIFY `id_forum` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=33;

--
-- AUTO_INCREMENT for table `forum_comment`
--
ALTER TABLE `forum_comment`
  MODIFY `id_comment` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `hotel`
--
ALTER TABLE `hotel`
  MODIFY `id_hotel` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `hotel_chambre`
--
ALTER TABLE `hotel_chambre`
  MODIFY `id_chambre` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `notification`
--
ALTER TABLE `notification`
  MODIFY `id_notification` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=71;

--
-- AUTO_INCREMENT for table `programme_voyage`
--
ALTER TABLE `programme_voyage`
  MODIFY `id_programme` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `reservationtransport`
--
ALTER TABLE `reservationtransport`
  MODIFY `id_reservation_transport` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=53;

--
-- AUTO_INCREMENT for table `reservation_activite`
--
ALTER TABLE `reservation_activite`
  MODIFY `id_reservation_activite` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=35;

--
-- AUTO_INCREMENT for table `reservation_chambre`
--
ALTER TABLE `reservation_chambre`
  MODIFY `id_reservation_chambre` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `reservation_voyage`
--
ALTER TABLE `reservation_voyage`
  MODIFY `id_reservation_voyage` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=74;

--
-- AUTO_INCREMENT for table `transportlocal`
--
ALTER TABLE `transportlocal`
  MODIFY `id_transport` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `user`
--
ALTER TABLE `user`
  MODIFY `id_user` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;

--
-- AUTO_INCREMENT for table `voyage`
--
ALTER TABLE `voyage`
  MODIFY `id_voyage` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `voyage_suggestion`
--
ALTER TABLE `voyage_suggestion`
  MODIFY `id_suggestion` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `chat_message`
--
ALTER TABLE `chat_message`
  ADD CONSTRAINT `FK_CHAT_MESSAGE_RECIPIENT` FOREIGN KEY (`recipient_id`) REFERENCES `user` (`id_user`) ON DELETE CASCADE,
  ADD CONSTRAINT `FK_CHAT_MESSAGE_SENDER` FOREIGN KEY (`sender_id`) REFERENCES `user` (`id_user`) ON DELETE CASCADE;

--
-- Constraints for table `forum`
--
ALTER TABLE `forum`
  ADD CONSTRAINT `fk_forum_user` FOREIGN KEY (`id_user`) REFERENCES `user` (`id_user`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `hotel_chambre`
--
ALTER TABLE `hotel_chambre`
  ADD CONSTRAINT `FK_HOTEL_CHAMBRE_HOTEL` FOREIGN KEY (`id_hotel`) REFERENCES `hotel` (`id_hotel`) ON DELETE CASCADE;

--
-- Constraints for table `hotel_reaction`
--
ALTER TABLE `hotel_reaction`
  ADD CONSTRAINT `FK_HOTEL_REACTION_HOTEL` FOREIGN KEY (`id_hotel`) REFERENCES `hotel` (`id_hotel`) ON DELETE CASCADE,
  ADD CONSTRAINT `FK_HOTEL_REACTION_USER` FOREIGN KEY (`id_user`) REFERENCES `user` (`id_user`) ON DELETE CASCADE;

--
-- Constraints for table `programme_voyage`
--
ALTER TABLE `programme_voyage`
  ADD CONSTRAINT `FK_PROGRAMME_VOYAGE` FOREIGN KEY (`id_voyage`) REFERENCES `voyage` (`id_voyage`) ON DELETE CASCADE;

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
-- Constraints for table `reservation_chambre`
--
ALTER TABLE `reservation_chambre`
  ADD CONSTRAINT `FK_RESERVATION_CHAMBRE_CHAMBRE` FOREIGN KEY (`id_chambre`) REFERENCES `hotel_chambre` (`id_chambre`) ON DELETE CASCADE,
  ADD CONSTRAINT `FK_RESERVATION_CHAMBRE_USER` FOREIGN KEY (`id_user`) REFERENCES `user` (`id_user`) ON DELETE CASCADE;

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

--
-- Constraints for table `voyage_suggestion`
--
ALTER TABLE `voyage_suggestion`
  ADD CONSTRAINT `FK_6D2D6FB6A76ED395` FOREIGN KEY (`id_user`) REFERENCES `user` (`id_user`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

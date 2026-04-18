<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260408010000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add hotel_chambre and reservation_chambre tables, drop reservationhotel table';
    }

    public function up(Schema $schema): void
    {
        // Create hotel_chambre table
        $this->addSql('CREATE TABLE hotel_chambre (
            id_chambre INT AUTO_INCREMENT NOT NULL,
            id_hotel INT NOT NULL,
            numero_chambre VARCHAR(50) NOT NULL,
            type_chambre VARCHAR(100) NOT NULL,
            prix_chambre DECIMAL(10, 2) NOT NULL,
            description VARCHAR(255),
            image VARCHAR(500),
            disponible TINYINT(1) NOT NULL DEFAULT 1,
            PRIMARY KEY (id_chambre),
            CONSTRAINT FK_HOTEL_CHAMBRE_HOTEL FOREIGN KEY (id_hotel) REFERENCES hotel(id_hotel) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');

        // Create reservation_chambre table
        $this->addSql('CREATE TABLE reservation_chambre (
            id_reservation_chambre INT AUTO_INCREMENT NOT NULL,
            id_user INT NOT NULL,
            id_chambre INT NOT NULL,
            date_checkin DATE NOT NULL,
            date_checkout DATE NOT NULL,
            prix_total DECIMAL(10, 2) NOT NULL,
            date_reservation DATETIME,
            statut VARCHAR(50),
            PRIMARY KEY (id_reservation_chambre),
            CONSTRAINT FK_RESERVATION_CHAMBRE_USER FOREIGN KEY (id_user) REFERENCES user(id_user) ON DELETE CASCADE,
            CONSTRAINT FK_RESERVATION_CHAMBRE_CHAMBRE FOREIGN KEY (id_chambre) REFERENCES hotel_chambre(id_chambre) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');

        // Drop reservationhotel table
        $this->addSql('DROP TABLE IF EXISTS reservationhotel');
    }

    public function down(Schema $schema): void
    {
        // Drop the new tables
        $this->addSql('DROP TABLE IF EXISTS reservation_chambre');
        $this->addSql('DROP TABLE IF EXISTS hotel_chambre');

        // Recreate reservationhotel table
        $this->addSql('CREATE TABLE reservationhotel (
            id_reservation_hotel INT AUTO_INCREMENT NOT NULL,
            id_user INT NOT NULL,
            id_hotel INT NOT NULL,
            date_checkin DATE NOT NULL,
            date_checkout DATE NOT NULL,
            prix_total DECIMAL(10, 2) NOT NULL,
            PRIMARY KEY (id_reservation_hotel),
            CONSTRAINT FK_RESERVATIONHOTEL_USER FOREIGN KEY (id_user) REFERENCES user(id_user) ON DELETE CASCADE,
            CONSTRAINT FK_RESERVATIONHOTEL_HOTEL FOREIGN KEY (id_hotel) REFERENCES hotel(id_hotel) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
    }
}

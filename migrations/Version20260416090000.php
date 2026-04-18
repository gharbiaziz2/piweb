<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260416090000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create hotel_reaction table for like and dislike reactions on hotels';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE hotel_reaction (
            id_hotel INT NOT NULL,
            id_user INT NOT NULL,
            reaction INT NOT NULL,
            INDEX IDX_HOTEL_REACTION_HOTEL (id_hotel),
            INDEX IDX_HOTEL_REACTION_USER (id_user),
            PRIMARY KEY(id_hotel, id_user),
            CONSTRAINT FK_HOTEL_REACTION_HOTEL FOREIGN KEY (id_hotel) REFERENCES hotel (id_hotel) ON DELETE CASCADE,
            CONSTRAINT FK_HOTEL_REACTION_USER FOREIGN KEY (id_user) REFERENCES user (id_user) ON DELETE CASCADE
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE hotel_reaction');
    }
}

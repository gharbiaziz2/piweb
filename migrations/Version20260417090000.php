<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260417090000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add voyage suggestion table';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE voyage_suggestion (id_suggestion INT AUTO_INCREMENT NOT NULL, id_user INT DEFAULT NULL, full_name VARCHAR(120) NOT NULL, email VARCHAR(180) NOT NULL, destination VARCHAR(150) NOT NULL, departure_city VARCHAR(120) DEFAULT NULL, desired_date DATE DEFAULT NULL, budget DECIMAL(10, 2) DEFAULT NULL, message LONGTEXT NOT NULL, status VARCHAR(30) NOT NULL, created_at DATETIME NOT NULL, INDEX IDX_6D2D6FB6A76ED395 (id_user), PRIMARY KEY(id_suggestion)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE voyage_suggestion ADD CONSTRAINT FK_6D2D6FB6A76ED395 FOREIGN KEY (id_user) REFERENCES user (id_user) ON DELETE SET NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE voyage_suggestion DROP FOREIGN KEY FK_6D2D6FB6A76ED395');
        $this->addSql('DROP TABLE voyage_suggestion');
    }
}

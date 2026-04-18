<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260408000001 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add programme_voyage table';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE programme_voyage (id_programme INT AUTO_INCREMENT NOT NULL, id_voyage INT NOT NULL, jour INT NOT NULL, titre VARCHAR(150) NOT NULL, description LONGTEXT NOT NULL, lieu VARCHAR(120) NOT NULL, heure_debut TIME NOT NULL, heure_fin TIME NOT NULL, INDEX IDX_PROGRAMME_VOYAGE (id_voyage), PRIMARY KEY(id_programme)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE programme_voyage ADD CONSTRAINT FK_PROGRAMME_VOYAGE FOREIGN KEY (id_voyage) REFERENCES voyage (id_voyage) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE programme_voyage DROP FOREIGN KEY FK_PROGRAMME_VOYAGE');
        $this->addSql('DROP TABLE programme_voyage');
    }
}

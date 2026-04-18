<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260416100000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add discount percentage to reservation_chambre';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("ALTER TABLE reservation_chambre ADD discount DECIMAL(5, 2) NOT NULL DEFAULT '0.00' AFTER prix_total");
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE reservation_chambre DROP discount');
    }
}

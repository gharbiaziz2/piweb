<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260408000002 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add image field to programme_voyage table';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE programme_voyage ADD COLUMN image VARCHAR(255) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE programme_voyage DROP COLUMN image');
    }
}

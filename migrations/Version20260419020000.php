<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260419020000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Allow BANNED user status and backfill banned users';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("ALTER TABLE user MODIFY statut ENUM('ACTIVE','DESACTIVE','BANNED') NOT NULL DEFAULT 'ACTIVE'");
        $this->addSql("UPDATE user SET statut = 'BANNED' WHERE bad_word_count > 2 OR statut = ''");
    }

    public function down(Schema $schema): void
    {
        $this->addSql("UPDATE user SET statut = 'ACTIVE' WHERE statut = 'BANNED'");
        $this->addSql("ALTER TABLE user MODIFY statut ENUM('ACTIVE','DESACTIVE') NOT NULL DEFAULT 'ACTIVE'");
    }
}

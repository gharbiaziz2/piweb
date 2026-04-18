<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260419010000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add bad_word_count to user for profanity moderation';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE user ADD bad_word_count INT NOT NULL DEFAULT 0');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE user DROP COLUMN bad_word_count');
    }
}

<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260409000001 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add numero_client and bagage_weight columns to reservation_voyage table';
    }

    public function up(Schema $schema): void
    {
        // Add new columns to reservation_voyage table
        $this->addSql('ALTER TABLE reservation_voyage ADD numero_client VARCHAR(50) NULL');
        $this->addSql('ALTER TABLE reservation_voyage ADD bagage_weight DECIMAL(8, 2) NULL');
    }

    public function down(Schema $schema): void
    {
        // Remove the columns if migration is rolled back
        $this->addSql('ALTER TABLE reservation_voyage DROP COLUMN numero_client');
        $this->addSql('ALTER TABLE reservation_voyage DROP COLUMN bagage_weight');
    }
}

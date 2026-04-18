<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260419000001 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create chat_message table for user admin chat';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE chat_message (
            id INT AUTO_INCREMENT NOT NULL,
            sender_id INT NOT NULL,
            recipient_id INT NOT NULL,
            content LONGTEXT NOT NULL,
            created_at DATETIME NOT NULL,
            is_read TINYINT(1) NOT NULL,
            INDEX IDX_CHAT_MESSAGE_SENDER (sender_id),
            INDEX IDX_CHAT_MESSAGE_RECIPIENT (recipient_id),
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE chat_message ADD CONSTRAINT FK_CHAT_MESSAGE_SENDER FOREIGN KEY (sender_id) REFERENCES user (id_user) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE chat_message ADD CONSTRAINT FK_CHAT_MESSAGE_RECIPIENT FOREIGN KEY (recipient_id) REFERENCES user (id_user) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE chat_message DROP FOREIGN KEY FK_CHAT_MESSAGE_SENDER');
        $this->addSql('ALTER TABLE chat_message DROP FOREIGN KEY FK_CHAT_MESSAGE_RECIPIENT');
        $this->addSql('DROP TABLE chat_message');
    }
}

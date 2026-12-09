<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261209081216 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Filter: downloads_count, created_at, filename and thumbnail_filename become NOT NULL';
    }

    public function up(Schema $schema): void
    {
        // Remet à niveau d'éventuelles anciennes lignes avant d'interdire NULL
        $this->addSql('UPDATE filter SET downloads_count = 0 WHERE downloads_count IS NULL');
        $this->addSql('UPDATE filter SET created_at = NOW() WHERE created_at IS NULL');
        $this->addSql('ALTER TABLE filter CHANGE downloads_count downloads_count INT DEFAULT 0 NOT NULL, CHANGE created_at created_at DATETIME NOT NULL, CHANGE filename filename VARCHAR(255) NOT NULL, CHANGE thumbnail_filename thumbnail_filename VARCHAR(255) NOT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE filter CHANGE downloads_count downloads_count INT DEFAULT NULL, CHANGE created_at created_at DATETIME DEFAULT NULL, CHANGE filename filename VARCHAR(255) DEFAULT NULL, CHANGE thumbnail_filename thumbnail_filename VARCHAR(255) DEFAULT NULL');
    }
}

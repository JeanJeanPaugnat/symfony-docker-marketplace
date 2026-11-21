<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261120235103 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE follow CHANGE follower_id_id follower_id_id INT NOT NULL, CHANGE following_id_id following_id_id INT NOT NULL');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_FOLLOW_FOLLOWER_FOLLOWING ON follow (follower_id_id, following_id_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP INDEX UNIQ_FOLLOW_FOLLOWER_FOLLOWING ON follow');
        $this->addSql('ALTER TABLE follow CHANGE follower_id_id follower_id_id INT DEFAULT NULL, CHANGE following_id_id following_id_id INT DEFAULT NULL');
    }
}

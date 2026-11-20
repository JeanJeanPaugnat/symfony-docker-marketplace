<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261118083000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE filter ADD thumbnail_filename VARCHAR(255) DEFAULT NULL, CHANGE thumbnail_extension thumbnail_extension VARCHAR(255) NOT NULL');
        $this->addSql('ALTER TABLE `like` DROP INDEX UNIQ_AC6340B356F56DA8, ADD INDEX IDX_LIKE_FILTER (filter_id_id)');
        $this->addSql('ALTER TABLE `like` DROP INDEX UNIQ_AC6340B39D86650F, ADD INDEX IDX_AC6340B39D86650F (user_id_id)');
        $this->addSql('ALTER TABLE `like` CHANGE user_id_id user_id_id INT NOT NULL, CHANGE filter_id_id filter_id_id INT NOT NULL');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_LIKE_USER_FILTER ON `like` (user_id_id, filter_id_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE filter DROP thumbnail_filename, CHANGE thumbnail_extension thumbnail_extension VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE `like` DROP INDEX IDX_LIKE_FILTER, ADD UNIQUE INDEX UNIQ_AC6340B356F56DA8 (filter_id_id)');
        $this->addSql('ALTER TABLE `like` DROP INDEX IDX_AC6340B39D86650F, ADD UNIQUE INDEX UNIQ_AC6340B39D86650F (user_id_id)');
        $this->addSql('DROP INDEX UNIQ_LIKE_USER_FILTER ON `like`');
        $this->addSql('ALTER TABLE `like` CHANGE user_id_id user_id_id INT DEFAULT NULL, CHANGE filter_id_id filter_id_id INT DEFAULT NULL');
    }
}

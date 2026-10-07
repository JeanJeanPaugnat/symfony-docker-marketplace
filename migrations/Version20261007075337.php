<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261007075337 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE filter (id INT AUTO_INCREMENT NOT NULL, title VARCHAR(255) NOT NULL, description LONGTEXT DEFAULT NULL, thumbnail_extension VARCHAR(255) NOT NULL, downloads_count INT NOT NULL, created_at DATETIME NOT NULL, user_id_id INT NOT NULL, INDEX IDX_7FC45F1D9D86650F (user_id_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE follow (id INT AUTO_INCREMENT NOT NULL, created_at DATETIME NOT NULL, follower_id_id INT DEFAULT NULL, following_id_id INT DEFAULT NULL, UNIQUE INDEX UNIQ_68344470E8DDDA11 (follower_id_id), UNIQUE INDEX UNIQ_683444703CF8336F (following_id_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE `like` (id INT AUTO_INCREMENT NOT NULL, created_at DATETIME NOT NULL, user_id_id INT DEFAULT NULL, filter_id_id INT DEFAULT NULL, UNIQUE INDEX UNIQ_AC6340B39D86650F (user_id_id), UNIQUE INDEX UNIQ_AC6340B356F56DA8 (filter_id_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE user (id INT AUTO_INCREMENT NOT NULL, email VARCHAR(180) NOT NULL, roles JSON NOT NULL, password VARCHAR(255) NOT NULL, username VARCHAR(255) NOT NULL, created_at DATETIME NOT NULL, cgu_validated_at DATETIME NOT NULL, is_verified TINYINT DEFAULT NULL, inactivated_at DATETIME DEFAULT NULL, UNIQUE INDEX UNIQ_IDENTIFIER_EMAIL (email), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE filter ADD CONSTRAINT FK_7FC45F1D9D86650F FOREIGN KEY (user_id_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE follow ADD CONSTRAINT FK_68344470E8DDDA11 FOREIGN KEY (follower_id_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE follow ADD CONSTRAINT FK_683444703CF8336F FOREIGN KEY (following_id_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE `like` ADD CONSTRAINT FK_AC6340B39D86650F FOREIGN KEY (user_id_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE `like` ADD CONSTRAINT FK_AC6340B356F56DA8 FOREIGN KEY (filter_id_id) REFERENCES filter (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE filter DROP FOREIGN KEY FK_7FC45F1D9D86650F');
        $this->addSql('ALTER TABLE follow DROP FOREIGN KEY FK_68344470E8DDDA11');
        $this->addSql('ALTER TABLE follow DROP FOREIGN KEY FK_683444703CF8336F');
        $this->addSql('ALTER TABLE `like` DROP FOREIGN KEY FK_AC6340B39D86650F');
        $this->addSql('ALTER TABLE `like` DROP FOREIGN KEY FK_AC6340B356F56DA8');
        $this->addSql('DROP TABLE filter');
        $this->addSql('DROP TABLE follow');
        $this->addSql('DROP TABLE `like`');
        $this->addSql('DROP TABLE user');
    }
}

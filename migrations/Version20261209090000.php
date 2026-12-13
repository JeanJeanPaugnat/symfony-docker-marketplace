<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * La première migration créait follow avec un index UNIQUE sur follower_id_id
 * et un autre sur following_id_id : sur une base neuve, un utilisateur ne
 * pouvait suivre qu'une seule personne et n'être suivi que par une seule.
 *
 * Les bases déjà corrigées à la main (schema:update) n'ont plus ces index :
 * la migration ne fait alors rien.
 */
final class Version20261209090000 extends AbstractMigration
{
    private const BROKEN_INDEXES = [
        'UNIQ_68344470E8DDDA11' => ['IDX_68344470E8DDDA11', 'follower_id_id'],
        'UNIQ_683444703CF8336F' => ['IDX_683444703CF8336F', 'following_id_id'],
    ];

    public function getDescription(): string
    {
        return 'Follow: replace the per-column UNIQUE indexes with plain indexes';
    }

    public function up(Schema $schema): void
    {
        $table = $schema->getTable('follow');

        foreach (self::BROKEN_INDEXES as $uniqueIndex => [$plainIndex, $column]) {
            if ($table->hasIndex($uniqueIndex)) {
                // Index simple créé avant de supprimer l'unique : la clé étrangère a toujours un index
                $this->addSql(sprintf('CREATE INDEX %s ON follow (%s)', $plainIndex, $column));
                $this->addSql(sprintf('DROP INDEX %s ON follow', $uniqueIndex));
            }
        }
    }

    public function down(Schema $schema): void
    {
        // Pas de retour en arrière : recréer ces index uniques réintroduirait le bug
        // (et échouerait dès qu'un utilisateur suit deux personnes).
    }
}

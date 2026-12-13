# Sketch Shop — marketplace de filtres p5.js

Sketch Shop est une marketplace où chacun peut publier, découvrir et télécharger des **filtres graphiques écrits en [p5.js](https://p5js.org/)**.

Projet réalisé dans le cadre de la ressource R5.06 (développement back-end) du BUT MMI.

## Fonctionnalités

- **Comptes** : inscription avec confirmation de l'adresse e-mail, connexion par formulaire ou avec Google (OAuth 2).
- **Filtres** : publication d'un sketch `.js` avec une miniature, page de détail, téléchargement (avec compteur), remplacement des fichiers et suppression par l'auteur.
- **Social** : likes, abonnements entre utilisateurs, page profil publique, favoris, modification de son profil.
- **Administration** (`/admin`, rôle `ROLE_ADMIN`) : gestion des utilisateurs et des filtres avec EasyAdmin. Un compte peut être désactivé en renseignant « Désactivé le ».

## Stack

| Couche | Outils |
|---|---|
| Back-end | Symfony 8.1, PHP 8.5, Doctrine ORM 3 |
| Serveur | FrankenPHP + Caddy (base [dunglas/symfony-docker](https://github.com/dunglas/symfony-docker)) |
| Base de données | MySQL 8 |
| Front | Twig, Tailwind CSS (symfonycasts/tailwind-bundle), AssetMapper |
| Admin | EasyAdmin 5 |
| Auth | Symfony Security, VerifyEmailBundle, KnpU OAuth2 (Google) |
| Analyse des sketches | [Peast](https://github.com/mck89/peast) (parseur JavaScript en PHP) |
| Dev | Mailpit (e-mails), phpMyAdmin |

## Installation

Prérequis : Docker Compose v2.10+.

```bash
git clone https://github.com/JeanJeanPaugnat/symfony-docker-marketplace.git
cd symfony-docker-marketplace

docker compose build --pull --no-cache
docker compose up --wait
```

Les migrations sont jouées automatiquement au démarrage du conteneur PHP.

Crée ensuite un fichier `.env.local`. Il n'est jamais versionné, c'est là que vont les secrets :

```dotenv
MAILER_DSN=smtp://mailer:1025
OAUTH_GOOGLE_CLIENT_ID=...
OAUTH_GOOGLE_CLIENT_SECRET=...
```

Pour Google, crée des identifiants OAuth « Application Web » dans la Google Cloud Console avec l'URI de redirection `https://localhost/connect/google/check`.

Compile enfin le CSS :

```bash
docker compose exec php bin/console tailwind:build --watch
```

| Service | URL |
|---|---|
| Application | https://localhost (accepte le certificat auto-signé) |
| Mailpit (e-mails envoyés) | http://localhost:8025 |
| phpMyAdmin (dev uniquement) | http://127.0.0.1:8080 |

### Devenir administrateur

Inscris-toi, confirme ton e-mail (le lien arrive dans Mailpit), puis :

```bash
docker compose exec php bin/console dbal:run-sql "UPDATE user SET roles = '[\"ROLE_ADMIN\"]' WHERE email = 'toi@example.com'"
```

Une fois administrateur, tu peux donner ce rôle à d'autres comptes depuis `/admin`.

## Tests

```bash
# première fois uniquement : base de test (créée automatiquement sur un volume MySQL neuf)
docker compose exec php bin/console -e test doctrine:database:create --if-not-exists
docker compose exec php bin/console -e test doctrine:migrations:migrate -n

docker compose exec php bin/phpunit
```

La suite couvre :
- le validateur de sketches (tests unitaires) ;
- la connexion (comptes vérifiés, non vérifiés, désactivés) ;
- l'inscription et la confirmation d'e-mail ;
- la modification du profil ;
- la publication, le remplacement, la suppression et le téléchargement des filtres, et les likes ;
- la pagination de l'accueil.

La CI GitHub Actions lance les mêmes tests à chaque pull request.

> Si ton volume MySQL existait avant l'ajout des tests, l'utilisateur applicatif n'a pas les droits sur `app_test`. Lance une fois :
> ```bash
> docker compose exec database sh -c 'mysql -uroot -p"$MYSQL_ROOT_PASSWORD" -e "CREATE DATABASE IF NOT EXISTS app_test; GRANT ALL ON app_test.* TO '"'"'$MYSQL_USER'"'"'@'"'"'%'"'"';"'
> ```

## Organisation du code

```
src/
├── Controller/          # pages publiques, profil, filtres, inscription, Google
│   └── Admin/           # dashboard et CRUD EasyAdmin
├── Entity/              # User, Filter, Like, Follow
├── EventSubscriber/     # déconnexion des comptes désactivés
├── Security/            # UserChecker, envoi/validation du lien de confirmation
└── Service/
    ├── FilterStorage.php       # upload et lecture sécurisée des fichiers
    ├── P5FilterValidator.php   # analyse statique des sketches envoyés
    └── ProfileViewBuilder.php  # données de la page profil
```

## Sécurité

- Jeton CSRF sur toutes les actions POST, et vérification que l'utilisateur est bien le propriétaire avant toute modification ou suppression.
- Uploads :
  - les fichiers sont renommés aléatoirement ;
  - le type de la miniature est vérifié d'après son contenu ;
  - les chemins sont résolus avec `realpath()` et confinés au dossier d'upload ;
  - les sketches sont proposés **uniquement au téléchargement** : le site ne les exécute jamais.
- Sketches : le fichier est transformé en arbre syntaxique (sans être exécuté) pour vérifier qu'il s'agit d'un sketch p5.js (`setup()` ou `draw()`). Le validateur refuse les API réseau, le stockage navigateur, `eval` et ses équivalents (`Function`, `.constructor`, `setTimeout` avec une chaîne), ainsi que les accès calculés aux objets globaux. Comme c'est une liste noire, c'est une couche de défense, pas un bac à sable.
- Comptes : la connexion est refusée tant que l'e-mail n'est pas confirmé, et aux comptes désactivés, dont la session ouverte est aussi fermée. Changer d'e-mail ou de mot de passe demande le mot de passe actuel.

## Commandes utiles

```bash
docker compose exec php bin/console cache:clear          # vider le cache
docker compose exec php bin/console make:migration       # migration après un changement d'entité
docker compose exec php bin/console make:admin:crud      # nouveau CRUD EasyAdmin
docker compose exec php bin/console importmap:require x  # ajouter une lib JS
```

La documentation de la base Docker (production, TLS, Xdebug…) se trouve dans [docs/](docs/).

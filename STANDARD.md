Pour lancer les classes tailwind:
php bin/console tailwind:build --watch

Pour vider le cache php symfony:
php bin/console cache:clear


Dev container à lancer au démarage.


pour reactiver le importmap pour ajouter des libs js (tant que j'ai pas besoin de js je peux m'en passer):
php bin/console importmap:require


Pour créer un controleur CRUD par entité:
php bin/console make:admin:crud
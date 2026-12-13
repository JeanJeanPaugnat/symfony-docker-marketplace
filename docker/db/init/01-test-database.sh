#!/bin/sh
# Exécuté par l'image MySQL au premier démarrage (volume vide) :
# crée la base utilisée par PHPUnit (APP_ENV=test ajoute le suffixe "_test")
# et donne les droits à l'utilisateur applicatif, qui n'a sinon accès qu'à $MYSQL_DATABASE.
mysql --protocol=socket -uroot -p"$MYSQL_ROOT_PASSWORD" <<SQL
CREATE DATABASE IF NOT EXISTS \`${MYSQL_DATABASE}_test\`;
GRANT ALL PRIVILEGES ON \`${MYSQL_DATABASE}_test\`.* TO '${MYSQL_USER}'@'%';
SQL

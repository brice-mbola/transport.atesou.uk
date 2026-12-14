#!/usr/bin/env bash
# =============================================================================
#  Installation de la gestion de rizerie en UNE commande (gestion + transport + employés)
#  Usage :   sudo bash install.sh [--reset | --code-only] [dossier_du_docker-compose]
#    (rien)       installation neuve : refuse de continuer si des tables existent déjà
#    --reset      tout effacer et réinstaller à zéro (sauvegarde automatique avant)
#    --code-only  mise à jour du code uniquement (aucune base touchée)
# =============================================================================
set -euo pipefail
SRC="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
MODE=install; STACK=/srv/docker/apache-php-mysql
for a in "$@"; do case "$a" in --reset) MODE=reset;; --code-only) MODE=code;; *) STACK="$a";; esac; done
say(){ printf '\n== %s\n' "$*"; }
die(){ printf '\nERREUR : %s\n' "$*" >&2; exit 1; }
command -v docker >/dev/null || die "Docker est introuvable."
cd "$STACK" 2>/dev/null || die "Dossier introuvable : $STACK (indiquez-le en argument)"
ls docker-compose.y*ml >/dev/null 2>&1 || ls compose.y*ml >/dev/null 2>&1 || die "Aucun fichier docker-compose dans $STACK"
[ -f .env ] || touch .env
envget(){ grep -m1 "^$1=" .env | cut -d= -f2- | tr -d "\"'" || true; }
envset(){ grep -q "^$1=" .env || printf '%s=%s\n' "$1" "$2" >> .env; }
rand(){ openssl rand -hex 12 2>/dev/null || date +%s%N | sha256sum | cut -c1-24; }

say "1/7 Vérification de votre docker-compose"
SV=$(docker compose config --services)
for s in db web2 web3; do echo "$SV" | grep -qx "$s" || die "Le service '$s' est absent de votre docker-compose.yml (trouvés : $(echo $SV | tr '\n' ' '))."; done

deploy_code(){   # $1 = dossier source dans le paquet, $2 = dossier du site
  mkdir -p "$2"; local keep=""
  if [ -f "$2/app/config.php" ] && ! grep -q "Nom de la rizerie" "$2/app/config.php"; then keep=$(mktemp); cp "$2/app/config.php" "$keep"; fi
  rm -rf "$2/app" "$2/bin" "$2/index.php"
  cp -r "$SRC/$1/." "$2/"
  if [ -n "$keep" ]; then cp "$keep" "$2/app/config.php"; rm -f "$keep"; else write_config "$2/app/config.php"; fi
}
ask_company(){
  [ -n "${ENT_SET:-}" ] && return 0
  read -r -p "Nom de l'entreprise (imprimé sur les factures) : " ENT || true
  read -r -p "Adresse : " ADR || true; read -r -p "Téléphone : " TEL || true; read -r -p "Devise (ex : Ar, FCFA) : " DEV || true
  ENT_SET=1
}
write_config(){ ask_company; local e="${ENT:-Ma rizerie}" a="${ADR:-}" t="${TEL:-}" d="${DEV:-}"
  e=${e//\'/\\\'}; a=${a//\'/\\\'}; t=${t//\'/\\\'}; d=${d//\'/\\\'}
  printf "<?php\nreturn ['entreprise'=>'%s','adresse'=>'%s','telephone'=>'%s','devise'=>'%s'];\n" "$e" "$a" "$t" "$d" > "$1"; }
finish_code(){
  mkdir -p www2/uploads/tiers www2/uploads/employes www3/uploads/camions
  if [ "$(id -u)" = 0 ]; then chown -R www-data:www-data www2 www3; else echo "(non-root : pensez à : sudo chown -R www-data:www-data www2 www3)"; fi
}

if [ "$MODE" = code ]; then
  say "2/2 Mise à jour du code (bases inchangées)"
  deploy_code gestion www2; deploy_code transport www3; finish_code
  docker compose up -d >/dev/null
  say "Terminé : code mis à jour."; exit 0
fi

say "2/7 Mots de passe"
GP=$(envget GESTION_DB_PASSWORD); [ -n "$GP" ] || { GP=$(rand); envset GESTION_DB_PASSWORD "$GP"; }
TP=$(envget TRANSPORT_DB_PASSWORD); [ -n "$TP" ] || { TP=$(rand); envset TRANSPORT_DB_PASSWORD "$TP"; }
EP=$(envget EMPLOYES_DB_PASSWORD); [ -n "$EP" ] || { EP=$(rand); envset EMPLOYES_DB_PASSWORD "$EP"; }
RP=$(envget MYSQL_ROOT_PASSWORD)
if [ -z "$RP" ]; then read -r -s -p "Mot de passe root de MySQL : " RP; echo; fi

say "3/7 Démarrage de MySQL"
docker compose up -d db >/dev/null
q(){ docker compose exec -T -e MYSQL_PWD="$RP" db mysql -u root -N -B -e "$1"; }
for i in $(seq 1 30); do q "SELECT 1" >/dev/null 2>&1 && break; sleep 2; [ "$i" = 30 ] && die "MySQL ne répond pas (mot de passe root ?)"; done

say "4/7 Bases de données"
N=$(q "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema IN ('gestion','transport','employes');")
if [ "$N" -gt 0 ]; then
  [ "$MODE" = reset ] || die "Des tables existent déjà ($N). Pour tout réinstaller à zéro : sudo bash install.sh --reset  (une sauvegarde est faite avant). Pour mettre à jour le code seulement : --code-only."
  EXIST=$(q "SELECT GROUP_CONCAT(schema_name SEPARATOR ' ') FROM information_schema.schemata WHERE schema_name IN ('gestion','transport','employes');")
  BK="${HOME:-/root}/rizerie_sauvegarde_$(date +%F_%H%M).sql"
  docker compose exec -T -e MYSQL_PWD="$RP" db mysqldump -u root --single-transaction --no-tablespaces --databases $EXIST > "$BK"
  tail -1 "$BK" | grep -q "Dump completed" || die "La sauvegarde est incomplète : arrêt (rien n'a été supprimé)."
  echo "Sauvegarde : $BK"
  q "DROP DATABASE IF EXISTS gestion; DROP DATABASE IF EXISTS transport; DROP DATABASE IF EXISTS employes;"
  rm -f www2/uploads/tiers/* www2/uploads/employes/* www3/uploads/camions/* 2>/dev/null || true
fi
for pair in gestion:gestionuser:"$GP" transport:transportuser:"$TP" employes:employesuser:"$EP"; do
  IFS=: read -r db user pw <<<"$pair"
  q "CREATE DATABASE IF NOT EXISTS $db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; CREATE USER IF NOT EXISTS '$user'@'%' IDENTIFIED BY '$pw'; ALTER USER '$user'@'%' IDENTIFIED BY '$pw'; GRANT ALL PRIVILEGES ON $db.* TO '$user'@'%'; FLUSH PRIVILEGES;"
  docker compose exec -T -e MYSQL_PWD="$pw" db mysql -u "$user" "$db" < "$SRC/database/$db.sql"
  echo "  $db : créée"
done

say "5/7 Code des sites (gestion -> www2, transport -> www3)"
deploy_code gestion www2; deploy_code transport www3; finish_code
cp "$SRC/bin/rizerie-backup.sh" ./rizerie-backup.sh && chmod +x rizerie-backup.sh

say "6/7 Connexion des conteneurs aux trois bases"
if [ -f docker-compose.override.yml ] && ! grep -q EMPLOYES_DB_NAME docker-compose.override.yml; then
  die "Un docker-compose.override.yml existe déjà : ajoutez-y les variables de $SRC/docker-compose.override.example.yml puis relancez avec --code-only et 'docker compose up -d'."
fi
[ -f docker-compose.override.yml ] || cp "$SRC/docker-compose.override.example.yml" docker-compose.override.yml
docker compose up -d >/dev/null; sleep 6

say "7/7 Compte administrateur"
read -r -p "Identifiant de l'administrateur : " AL
read -r -s -p "Mot de passe (8 caractères minimum) : " AP; echo
docker compose exec -T -e ADMIN_LOGIN="$AL" -e ADMIN_PASSWORD="$AP" web2 php /var/www/html/bin/create_admin.php

say "Contrôle des connexions"
echo "Gestion (site gestion) :"; docker compose exec -T web2 php /var/www/html/bin/check.php
echo "Transport (site transport) :"; docker compose exec -T web3 php /var/www/html/bin/check.php
cat <<MSG

Installation terminée.
  - Gestion   : votre site gestion (web2)    - Transport : votre site transport (web3)
  - Sauvegarde des 3 bases : $STACK/rizerie-backup.sh   (à planifier avec cron, ex. : 0 2 * * * cd $STACK && ./rizerie-backup.sh)
  - Mise à jour future du code seul : sudo bash install.sh --code-only
MSG

#!/usr/bin/env bash
# =============================================================================
#  Installation de la gestion de rizerie en UNE commande (gestion + transport + employés)
#  Usage :   sudo bash install.sh [--reset | --code-only] [--only gestion|transport] [dossier_du_docker-compose]
#    --only X     (avec --upgrade ou --code-only) ne déploie que le code de gestion OU de transport ;
#                 les bases sont quand même mises à niveau (opérations additives, idempotentes, sauvegardées)
#    (rien)       installation neuve : refuse de continuer si des tables existent déjà
#    --reset      tout effacer et réinstaller à zéro (sauvegarde automatique avant)
#    --code-only  mise à jour du code uniquement (aucune base touchée)
#    --upgrade    mise à niveau 1.0 -> 1.1 -> 1.2 -> 1.2.1 : sauvegarde, une seule opération sur la base gestion, puis code (données conservées)
# =============================================================================
set -euo pipefail
SRC="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
MODE=install; STACK=/srv/docker/apache-php-mysql; ONLY=""
while [ $# -gt 0 ]; do case "$1" in --reset) MODE=reset;; --code-only) MODE=code;; --upgrade) MODE=upgrade;; --only) ONLY="${2:-}"; shift;; *) STACK="$1";; esac; shift; done
case "$ONLY" in ""|gestion|transport) ;; *) echo "ERREUR : --only attend 'gestion' ou 'transport'." >&2; exit 1;; esac
[ -z "$ONLY" ] || [ "$MODE" = upgrade ] || [ "$MODE" = code ] || { echo "ERREUR : --only s'utilise avec --upgrade ou --code-only." >&2; exit 1; }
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
deploy_sel(){   # --only : un seul des deux sites ; sinon les deux
  [ "$ONLY" = transport ] || deploy_code gestion www2
  [ "$ONLY" = gestion ] || deploy_code transport www3
}
finish_code(){
  mkdir -p www2/uploads/tiers www2/uploads/employes www3/uploads/camions
  if [ "$(id -u)" = 0 ]; then chown -R www-data:www-data www2 www3; else echo "(non-root : pensez à : sudo chown -R www-data:www-data www2 www3)"; fi
}

if [ "$MODE" = upgrade ]; then
  say "Mise à niveau vers la version $(cat "$SRC/VERSION") (données conservées)"
  GP=$(envget GESTION_DB_PASSWORD); [ -n "$GP" ] || die "GESTION_DB_PASSWORD est absent de .env"
  g(){ docker compose exec -T -e MYSQL_PWD="$GP" db mysql -u gestionuser gestion "$@"; }
  docker compose up -d db >/dev/null
  for i in $(seq 1 45); do g -N -B -e "SELECT 1" >/dev/null 2>&1 && break; sleep 2; [ "$i" = 45 ] && die "MySQL ne répond pas après 90 secondes : consultez 'docker compose logs db'. Rien n'a été modifié."; done
  BK="${HOME:-/root}/gestion_avant_mise_a_niveau_$(date +%F_%H%M).sql"
  docker compose exec -T -e MYSQL_PWD="$GP" db mysqldump -u gestionuser --single-transaction --no-tablespaces gestion > "$BK" || die "La sauvegarde a échoué : arrêt, rien n'a été modifié."
  tail -1 "$BK" | grep -q "Dump completed" || die "La sauvegarde est incomplète : arrêt, rien n'a été modifié."
  echo "Sauvegarde : $BK"
  V=$(g -N -B -e "SELECT valeur FROM parametres WHERE cle='version'" 2>/dev/null || true)
  if [ -z "$V" ]; then g < "$SRC/database/upgrade_1_1.sql"; echo "Base gestion mise à niveau (1.0.0 -> 1.1.0)."; V=1.1.0; fi
  if [ "$V" = "1.1.0" ]; then
    g < "$SRC/database/upgrade_1_2.sql"; echo "Base gestion mise à niveau (1.1.0 -> 1.2.0) : catégories de clients et fournisseurs."
    RP=$(envget MYSQL_ROOT_PASSWORD)   # les clients déjà utilisés par le site transport passent en catégorie « Transport »
    if [ -n "$RP" ]; then docker compose exec -T -e MYSQL_PWD="$RP" db mysql -u root -e "UPDATE gestion.tiers SET categorie='transport' WHERE type='client' AND occasionnel=0 AND id IN (SELECT societe_id FROM transport.transport_etapes WHERE societe_id IS NOT NULL)" && echo "Clients du transport classés en catégorie Transport." || echo "ATTENTION : clients du transport non classés automatiquement : modifiez leur catégorie dans Clients et fournisseurs."
    else echo "ATTENTION : MYSQL_ROOT_PASSWORD absent de .env : choisissez la catégorie Transport pour les clients du transport (Clients et fournisseurs > Modifier)."; fi
  else echo "Base gestion déjà en version $V : aucune modification."; fi
  # base transport : colonnes tonnage / tarif / avance (transport 1.2), appliquées une seule fois
  TP=$(envget TRANSPORT_DB_PASSWORD)
  if [ -n "$TP" ] && [ -f "$SRC/database/upgrade_transport_1_2.sql" ]; then
    t(){ docker compose exec -T -e MYSQL_PWD="$TP" db mysql -u transportuser transport "$@"; }
    NC=$(t -N -B -e "SELECT COUNT(*) FROM information_schema.columns WHERE table_schema='transport' AND table_name='transport_etapes' AND column_name='tonnage_kg'" 2>/dev/null || echo x)
    if [ "$NC" = "0" ]; then
      BT="${HOME:-/root}/transport_avant_mise_a_niveau_$(date +%F_%H%M).sql"
      docker compose exec -T -e MYSQL_PWD="$TP" db mysqldump -u transportuser --single-transaction --no-tablespaces transport > "$BT" || die "La sauvegarde de la base transport a échoué : arrêt."
      tail -1 "$BT" | grep -q "Dump completed" || die "La sauvegarde de la base transport est incomplète : arrêt."
      echo "Sauvegarde transport : $BT"; t < "$SRC/database/upgrade_transport_1_2.sql"; echo "Base transport mise à niveau (tonnage, tarif, avance)."
    elif [ "$NC" = "1" ]; then echo "Base transport déjà à jour."; else echo "ATTENTION : base transport illisible ($NC) : mise à niveau non faite."; fi
  fi
  # module GPS Traccar (transport 1.2.3) : table transport_gps_devices, créée une seule fois (la base transport est sauvegardée avant)
  if [ -n "$TP" ] && [ -f "$SRC/database/upgrade_transport_gps.sql" ]; then
    t(){ docker compose exec -T -e MYSQL_PWD="$TP" db mysql -u transportuser transport "$@"; }
    NG=$(t -N -B -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='transport' AND table_name='transport_gps_devices'" 2>/dev/null || echo x)
    if [ "$NG" = "0" ]; then
      BG="${HOME:-/root}/transport_avant_gps_$(date +%F_%H%M).sql"
      docker compose exec -T -e MYSQL_PWD="$TP" db mysqldump -u transportuser --single-transaction --no-tablespaces transport > "$BG" || die "La sauvegarde de la base transport a échoué : arrêt."
      tail -1 "$BG" | grep -q "Dump completed" || die "La sauvegarde de la base transport est incomplète : arrêt."
      echo "Sauvegarde transport : $BG"; t < "$SRC/database/upgrade_transport_gps.sql"; echo "Base transport : module GPS ajouté (table transport_gps_devices)."
    elif [ "$NG" = "1" ]; then echo "Module GPS : table déjà présente."; else echo "ATTENTION : base transport illisible ($NG) : module GPS non installé."; fi
    if ! grep -qs "TRACCAR_API_URL" docker-compose*.y*ml compose.y*ml 2>/dev/null; then echo "GPS : définissez TRACCAR_API_URL, TRACCAR_API_USER et TRACCAR_API_PASSWORD pour le service web3 (voir README, section 1.2.4) ; sans cela la page Suivi GPS affiche « Service GPS indisponible »."; fi
  fi
  # 1.2.5 : e-mail personnel des utilisateurs (base gestion) et journal des e-mails aux convoyeurs (base transport), idempotents
  if [ -f "$SRC/database/upgrade_email_1_2_5.sql" ]; then g < "$SRC/database/upgrade_email_1_2_5.sql" && echo "Base gestion : colonne e-mail des utilisateurs prête."; fi
  # 1.2.4 (gestion) / 1.2.5 (transport) : rôle chauffeur + lien utilisateur-employé, primes de voyage, droit de lecture des employés pour transport
  if [ -f "$SRC/database/upgrade_employe_1_2_4.sql" ]; then g < "$SRC/database/upgrade_employe_1_2_4.sql" && echo "Base gestion : rôle chauffeur et lien utilisateur-employé prêts."; fi
  TP2=$(envget TRANSPORT_DB_PASSWORD)
  if [ -n "$TP2" ] && [ -f "$SRC/database/upgrade_transport_mail.sql" ]; then
    docker compose exec -T -e MYSQL_PWD="$TP2" db mysql -u transportuser transport < "$SRC/database/upgrade_transport_mail.sql" && echo "Base transport : journal des e-mails prêt."
  fi
  if [ -n "$TP2" ] && [ -f "$SRC/database/upgrade_transport_primes.sql" ]; then
    docker compose exec -T -e MYSQL_PWD="$TP2" db mysql -u transportuser transport < "$SRC/database/upgrade_transport_primes.sql" && echo "Base transport : primes de voyage prêtes (barème, équipe, paiements, journal)."
  fi
  RPG=$(envget MYSQL_ROOT_PASSWORD)
  if [ -n "$RPG" ]; then docker compose exec -T -e MYSQL_PWD="$RPG" db mysql -u root -e "GRANT SELECT ON employes.employes TO 'transportuser'@'%'; FLUSH PRIVILEGES;" && echo "Transport peut lire la liste des employés (lecture seule)."
  else echo "ATTENTION : MYSQL_ROOT_PASSWORD absent de .env : donnez à transportuser le droit SELECT sur employes.employes (sinon la liste des employés du voyage sera vide)."; fi
  if ! grep -qs "SMTP_HOST" docker-compose*.y*ml compose.y*ml 2>/dev/null; then echo "E-mails : définissez SMTP_HOST (ex. mail), SMTP_PORT (ex. 1025) et MAIL_FROM pour le service web3 pour activer l'envoi au convoyeur (voir README, section 1.2.5). Sans SMTP_HOST, rien n'est envoyé et rien ne bloque."; fi
  # avances de clients déjà validées (transport) : conversion en correction de solde, sans double compte de caisse (idempotent)
  RP=$(envget MYSQL_ROOT_PASSWORD)
  if [ -n "$RP" ] && [ -f "$SRC/database/upgrade_avance_1_2_3.sql" ]; then
    AV=$(docker compose exec -T -e MYSQL_PWD="$RP" db mysql -u root -N -B < "$SRC/database/upgrade_avance_1_2_3.sql" 2>&1 | tail -1)
    case "$AV" in ''|*[!0-9]*) echo "ATTENTION : conversion des avances transport non confirmée ($AV).";; 0) echo "Avances transport : rien à convertir.";; *) echo "Avances transport converties sans double compte de caisse : $AV.";; esac
  else echo "ATTENTION : MYSQL_ROOT_PASSWORD absent de .env : conversion des avances de transport non faite (voir database/upgrade_avance_1_2_3.sql)."; fi
  deploy_sel; finish_code
  docker compose up -d >/dev/null; sleep 5
  echo "Contrôle des connexions :"; [ "$ONLY" = transport ] || docker compose exec -T web2 php /var/www/html/bin/check.php; [ "$ONLY" = gestion ] || docker compose exec -T web3 php /var/www/html/bin/check.php
  say "Terminé : version $(cat "$SRC/VERSION") en service."; exit 0
fi

if [ "$MODE" = code ]; then
  say "2/2 Mise à jour du code (bases inchangées)"
  deploy_sel; finish_code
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
  if [ -n "$(q "SELECT schema_name FROM information_schema.schemata WHERE schema_name='actionnaires';")" ] && [ "${FORCE_RESET_WITH_ACTIONNAIRES:-}" != 1 ]; then
    die "Une base 'actionnaires' existe (site admin.atesou.uk). Ses apports, retraits, dividendes et charges sont liés à gestion.caisse : effacer gestion la rendrait incohérente. Sauvegardez-la et décidez d'abord de son sort. Pour forcer malgré tout : FORCE_RESET_WITH_ACTIONNAIRES=1 sudo -E bash install.sh --reset"
  fi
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
q "GRANT SELECT ON employes.employes TO 'transportuser'@'%'; FLUSH PRIVILEGES;"   # transport lit la liste des employés (primes de voyage)

say "5/7 Code des sites (gestion -> www2, transport -> www3)"
deploy_sel; finish_code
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

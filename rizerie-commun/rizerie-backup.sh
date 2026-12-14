#!/usr/bin/env bash
# Sauvegarde des 3 bases (gestion, transport, employes). Usage : ./rizerie-backup.sh [dossier_de_sauvegarde]
set -euo pipefail
cd "$(dirname "$0")"
env(){ grep -m1 "^$1=" .env | cut -d= -f2- | tr -d "\"'"; }
DIR="${1:-/srv/backups/rizerie}"; mkdir -p "$DIR"; D=$(date +%F_%H%M)
for pair in gestion:gestionuser:GESTION_DB_PASSWORD transport:transportuser:TRANSPORT_DB_PASSWORD employes:employesuser:EMPLOYES_DB_PASSWORD; do
  IFS=: read -r db user var <<<"$pair"
  docker compose exec -T -e MYSQL_PWD="$(env "$var")" db mysqldump -u "$user" --single-transaction --no-tablespaces "$db" | gzip > "$DIR/${db}_$D.sql.gz"
done
find "$DIR" -name '*.sql.gz' -mtime +30 -delete
echo "Sauvegarde terminée dans $DIR"

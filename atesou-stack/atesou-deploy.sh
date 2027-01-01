#!/usr/bin/env bash
# =============================================================================
#  ATESOU — déploiement des TROIS applications en une commande
#    admin.atesou.uk     (Actionnaires)        -> service web  / dossier www
#    gestion.atesou.uk   (Rizerie gestion)     -> service web2 / dossier www2
#    transport.atesou.uk (Rizerie transport)   -> service web3 / dossier www3
#
#  Usage :  ./atesou-deploy.sh [tout|admin|rizerie|gestion|transport] [options]
#     tout      (défaut) admin puis gestion + transport
#     admin     seulement Actionnaires
#     rizerie   seulement gestion + transport
#     gestion   seulement le code de gestion.atesou.uk (versions indépendantes : gestion v1.2.x)
#     transport seulement le code de transport.atesou.uk (transport v1.2.x)
#  Options :
#     --base DIR     dossier contenant les 3 dépôts clonés (défaut /srv/atesou)
#     --compose DIR  dossier du docker compose (défaut /srv/docker/apache-php-mysql)
#     --pull         git pull --ff-only (branche main) des 3 dépôts avant de déployer
#     --check        vérifie seulement (dépôts, versions, paquets) : ne déploie rien
#
#  Les dépôts sont toujours déployés depuis leur branche main, propres (rien de modifié).
#  Aucun secret n'est lu ni écrit ici : .env et mots de passe restent sur le serveur.
# =============================================================================
set -euo pipefail
WHAT=tout; BASE=/srv/atesou; STACK=/srv/docker/apache-php-mysql; PULL=0; CHECK=0
while [ $# -gt 0 ]; do case "$1" in
  tout|admin|rizerie|gestion|transport) WHAT=$1;;
  --base) BASE=$2; shift;; --compose) STACK=$2; shift;;
  --pull) PULL=1;; --check) CHECK=1;;
  -h|--help) sed -n 2,24p "$0"; exit 0;;
  *) echo "Option inconnue : $1"; exit 1;; esac; shift; done
say(){ printf '\n== %s\n' "$*"; }
die(){ printf '\nERREUR : %s\n' "$*" >&2; exit 1; }
A="$BASE/admin.atesou.uk"; G="$BASE/gestion.atesou.uk"; T="$BASE/transport.atesou.uk"

say "1/5 Dépôts"
IS_ADMIN=0; IS_RIZ=0
case "$WHAT" in tout) IS_ADMIN=1; IS_RIZ=1;; admin) IS_ADMIN=1;; *) IS_RIZ=1;; esac
# le paquet Rizerie est construit depuis les deux dépôts (bases comprises) ; avec gestion|transport, seul le code choisi est déployé
need(){ { [ "$IS_ADMIN" = 1 ] && [ "$1" = "$A" ]; } || { [ "$IS_RIZ" = 1 ] && [ "$1" != "$A" ]; }; }
for d in "$A" "$G" "$T"; do
  need "$d" || continue
  [ -d "$d/.git" ] || die "Dépôt absent : $d. Clonez-le : git clone https://github.com/brice-mbola/$(basename "$d").git $d"
  [ "$(git -C "$d" branch --show-current)" = main ] || die "$d n'est pas sur la branche main."
  [ -z "$(git -C "$d" status --porcelain)" ] || die "$d contient des fichiers modifiés : nettoyez-le avant de déployer."
  if [ "$PULL" = 1 ]; then git -C "$d" pull -q --ff-only || die "git pull impossible dans $d"; fi
  printf '  %-22s %s\n' "$(basename "$d")" "$(git -C "$d" log --oneline -1)"
done

WORK=$(mktemp -d); trap 'rm -rf "$WORK"' EXIT

build_admin(){
  ZIPA="$WORK/actionnaires-atesou-depot.zip"
  git -C "$A" archive --format=zip --prefix=actionnaires-site/ -o "$ZIPA" HEAD -- . ':!versions' ':!docs' ':!.gitignore'
  unzip -l "$ZIPA" | grep -q 'database/migrate_all.sql' || die "paquet admin incomplet"
  AV=$(git -C "$A" show HEAD:app/bootstrap.php | grep -o "APP_VERSION='V[0-9][0-9.]*" | grep -o 'V[0-9][0-9.]*' | head -n1)
  echo "  Actionnaires $AV : paquet prêt"
}
build_rizerie(){
  P="$WORK/rizerie"; mkdir -p "$P/gestion" "$P/transport" "$P/database" "$P/bin"
  ex(){ git -C "$1" archive HEAD -- index.php app bin .htaccess uploads | tar -x -C "$2"; }
  ex "$G" "$P/gestion"; ex "$T" "$P/transport"
  git -C "$G" archive HEAD -- database | tar -x -C "$P"
  git -C "$T" archive HEAD -- database | tar -x -C "$P"
  git -C "$G" archive HEAD -- rizerie-commun | tar -x -C "$WORK"
  C="$WORK/rizerie-commun"
  cp "$C/install.sh" "$C/VERSION" "$C/docker-compose.override.example.yml" "$P/"; cp "$C/rizerie-backup.sh" "$P/bin/"
  for f in gestion/index.php transport/index.php database/gestion.sql database/transport.sql database/employes.sql install.sh VERSION; do [ -e "$P/$f" ] || die "paquet rizerie incomplet : $f manque"; done
  bash -n "$P/install.sh" || die "install.sh invalide"
  echo "  Rizerie $(cat "$P/VERSION") : paquet prêt (gestion + transport)"
}

say "2/5 Paquets (construits depuis Git, rien n'est copié à la main)"
[ "$IS_ADMIN" = 1 ] && build_admin
[ "$IS_RIZ" = 1 ] && build_rizerie
if [ "$CHECK" = 1 ]; then say "Vérification terminée : rien n'a été déployé."; exit 0; fi

command -v docker >/dev/null || die "Docker est introuvable."
cd "$STACK" 2>/dev/null || die "Dossier compose introuvable : $STACK (option --compose)"
SV=$(docker compose config --services)
for s in db web web2 web3; do
  case "$WHAT" in admin) { [ "$s" = web2 ] || [ "$s" = web3 ]; } && continue;; rizerie) [ "$s" = web ] && continue;; gestion) { [ "$s" = web ] || [ "$s" = web3 ]; } && continue;; transport) { [ "$s" = web ] || [ "$s" = web2 ]; } && continue;; esac
  echo "$SV" | grep -qx "$s" || die "Service '$s' absent de votre compose (trouvés : $(echo $SV | tr '\n' ' '))"
done

say "3/5 Sauvegarde commune des bases avant toute modification"
if [ -x ./rizerie-backup.sh ]; then ./rizerie-backup.sh || die "sauvegarde Rizerie échouée : arrêt, rien modifié"; else echo "  (rizerie-backup.sh absent : installé au premier déploiement Rizerie)"; fi

if [ "$IS_ADMIN" = 1 ]; then
  say "4/5 Actionnaires (admin.atesou.uk)"
  COMPOSE_DIR="$STACK" "$A/deploy-actionnaires.sh" "$ZIPA"
fi
if [ "$IS_RIZ" = 1 ]; then
  say "5/5 Rizerie ($( [ "$WHAT" = gestion ] && echo gestion.atesou.uk || { [ "$WHAT" = transport ] && echo transport.atesou.uk || echo gestion.atesou.uk + transport.atesou.uk; } ))"
  if [ -d www2 ] && [ -d www3 ]; then MODE=--upgrade; else MODE=""; fi
  ONLYOPT=""; case "$WHAT" in gestion|transport) ONLYOPT="--only $WHAT"; [ -n "$MODE" ] || MODE=--code-only;; esac
  bash "$WORK/rizerie/install.sh" $MODE $ONLYOPT "$STACK"
fi
say "Terminé."
git -C "$A" log --oneline -1 2>/dev/null | sed 's/^/  admin     /' || true
git -C "$G" log --oneline -1 2>/dev/null | sed 's/^/  gestion   /' || true
git -C "$T" log --oneline -1 2>/dev/null | sed 's/^/  transport /' || true

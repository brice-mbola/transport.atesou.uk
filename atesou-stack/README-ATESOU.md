# Application ATESOU — déployer les trois dépôts ensemble

L'application ATESOU = **trois dépôts** qui partagent la même pile Docker et les mêmes bases MySQL :

| Dépôt | Application | Service / dossier | Base |
|---|---|---|---|
| `admin.atesou.uk` | Actionnaires | `web` / `www` | `actionnaires` (lit `gestion` et `transport`) |
| `gestion.atesou.uk` | Rizerie gestion | `web2` / `www2` | `gestion`, `employes` |
| `transport.atesou.uk` | Rizerie transport | `web3` / `www3` | `transport` (+ `gestion`) |

Ce dossier `atesou-stack/` est **identique dans les trois dépôts** : n'importe lequel suffit.

## Première mise en place (une fois)
    sudo mkdir -p /srv/atesou && cd /srv/atesou
    git clone https://github.com/brice-mbola/admin.atesou.uk.git
    git clone https://github.com/brice-mbola/gestion.atesou.uk.git
    git clone https://github.com/brice-mbola/transport.atesou.uk.git
(dépôts privés : se connecter avant avec `gh auth login` ou un jeton d'accès.)
Vérifier que votre `compose.yaml` correspond à `compose.atesou.example.yaml` et que le `.env` contient les variables de `env.atesou.example`.

## Déployer (à chaque version)
    cd /srv/atesou/admin.atesou.uk/atesou-stack
    ./atesou-deploy.sh --check          # contrôle seulement : dépôts, versions, paquets
    ./atesou-deploy.sh --pull           # met à jour les 3 dépôts (main) puis déploie tout

Variantes : `./atesou-deploy.sh admin` (Actionnaires seul) `./atesou-deploy.sh rizerie` (gestion + transport), `./atesou-deploy.sh gestion` (code de gestion seul) ou `./atesou-deploy.sh transport` (code de transport seul). Avec gestion ou transport seul, l'autre site n'est pas touché ; les bases sont quand même mises à niveau (opérations additives, sauvegardées avant).
Options : `--base DIR` (dépôts, défaut `/srv/atesou`), `--compose DIR` (défaut `/srv/docker/apache-php-mysql`).

## Ce que fait le script
1. Vérifie que chaque dépôt est sur `main` et propre (aucun fichier modifié).
2. Construit les paquets directement depuis Git (plus de zips à envoyer à la main).
3. Sauvegarde les bases (`rizerie-backup.sh`) avant toute modification.
4. Déploie Actionnaires (`deploy-actionnaires.sh` : sauvegarde, migration, contrôle PHP, retour arrière).
5. Déploie Rizerie (`install.sh --upgrade` : mises à niveau des bases gestion et transport, puis code de `www2` et `www3`).

Ordre : admin d'abord, car la migration d'Actionnaires crée les comptes en lecture seule dont il se sert, puis Rizerie.
Les secrets (`.env`, `app/local.*.php`, sauvegardes) restent sur le serveur ; le script ne les lit pas.

## Règles de version
- Une branche par version, puis fusion dans `main` ; seul `main` est déployé.
- gestion et transport ont chacun leur numérotation (gestion v1.2.3+, transport v1.2.4+), déployables séparément ; chaque version est marquée par un tag Git (`v1.2.3` dans gestion, `v1.2.4` dans transport). Le fichier `rizerie-commun/VERSION` reste l'étiquette du paquet commun.
- Les zips `rizerie-vX.Y.Z.zip` et `actionnaires-atesou-vX-Y.zip` restent possibles (déploiement manuel) mais ne sont plus nécessaires.

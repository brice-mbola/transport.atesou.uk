# transport.atesou.uk

Application **transport** de la Rizerie (camions, voyages, caisses de déplacement des convoyeurs, crédits) — **transport 1.0** (2026-12-09), issue de `rizerie-final.zip` (Rizerie 1.0.0).

## Contenu
- `index.php`, `app/`, `bin/`, `uploads/.htaccess` : le code du site (déployé dans `www3` sur le serveur).
- `database/transport.sql` : schéma de la base `transport`.
- `rizerie-commun/` : fichiers partagés avec gestion.atesou.uk (`install.sh`, sauvegarde, exemple docker-compose, README d'origine, VERSION).

## Liens avec les autres dépôts
Le site transport lit la base `gestion` (classe `app/Core/Gestion.php`). La base `transport` est lue en lecture seule par admin.atesou.uk (utilisateur `transport_readonly`).

## Remarque sur install.sh
`install.sh` attend le paquet complet (`gestion/` + `transport/` + `database/` côte à côte). Pour l'utiliser, reconstituer ce paquet avec le code du dépôt gestion.atesou.uk dans `gestion/`.

## Déploiement de l'application ATESOU complète
Les trois dépôts (admin, gestion, transport) se déploient ensemble avec `atesou-stack/atesou-deploy.sh` : voir [atesou-stack/README-ATESOU.md](atesou-stack/README-ATESOU.md).

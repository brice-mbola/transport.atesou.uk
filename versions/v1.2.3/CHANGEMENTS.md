# transport 1.2.3 — module Suivi GPS (voir aussi Rizerie 1.2.4)

## Module Suivi GPS (Traccar) — dépôt transport.atesou.uk
Paquet préparé par l'utilisateur (transport-gps-update.zip), relu, corrigé et testé avec un faux serveur Traccar.
- Fichiers ajoutés : `app/Core/GpsService.php`, `app/Models/GpsDevice.php`, `app/Controllers/GpsController.php`, `app/Views/gps/index.php`, `database/upgrade_transport_gps.sql` ; `database/transport.sql` complété pour les nouvelles installations ; `app/Core/Auth.php` : lien « Suivi GPS » (administrateur et convoyeurs seulement).
- Accès : administrateur = tous les camions associés ; convoyeur = uniquement le camion de ses voyages du jour (brouillon ou validé) ; comptable et stockage refusés. Contrôle refait à chaque requête de position et d'historique.
- Aucune position n'est copiée dans MySQL : tout reste dans Traccar.

## Corrections faites à la relecture
- **Migration** : la clé étrangère `ON UPDATE CASCADE` est incompatible avec les colonnes générées (MariaDB et MySQL refusent la création) → `ON UPDATE RESTRICT` (les numéros de camion ne changent jamais).
- Messages d'erreur : plus de détail technique ni de nom de variable envoyé au navigateur ; message générique + journal serveur.
- Historique : dates envoyées à Traccar en UTC (`…Z`).
- Vitesse affichée en km/h (Traccar la fournit en nœuds).
- Leaflet chargé avec contrôle d'intégrité (SRI).

## Installation (`install.sh --upgrade`)
- Crée la table `transport_gps_devices` une seule fois, après sauvegarde de la base transport (`~/transport_avant_gps_….sql`).
- Reste à faire à la main (secrets) : définir `TRACCAR_API_URL`, `TRACCAR_API_USER`, `TRACCAR_API_PASSWORD` pour le service `web3` (compte Traccar dédié, jamais dans Git), puis `docker compose up -d`.

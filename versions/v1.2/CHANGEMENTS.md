# transport 1.2 (par rapport à transport 1.1) — seuls les fichiers modifiés sont dans la branche

## Voyage brouillon
- `app/Views/voyage/voir.php`, `app/Models/Voyage.php`, `app/Controllers/VoyageController.php` : **fret facturé = tonnage (kg) × tarif (Ar/kg)**, calculé automatiquement (un ancien fret saisi à la main est conservé jusqu'à la saisie du tonnage et du tarif). **Avance payée par le client** : remise en espèces au convoyeur, enregistrée tout de suite dans sa caisse de déplacement (une ligne par déplacement, ajustable) et déduite du fret restant à recevoir. À la validation, la vente de gestion est créée avec l'avance déjà payée (sans double compte en caisse) ; pour « Autre », seul le solde après avance est encaissé.
- Garde-fous : l'avance ne dépasse pas le fret, exige une société, ne peut pas rendre la caisse du convoyeur négative ; un déplacement ou un brouillon avec avance ne se supprime pas sans l'avoir remise à 0.

## Caisses de déplacement
- `app/Controllers/CaisseController.php`, `app/Views/caisse/index.php`, `app/Models/Voyage.php` : un onglet par convoyeur (solde + retour à la caisse de gestion) ; mouvements voyage par voyage, que l'on feuillette (voyage précédent / suivant) sans mélanger les voyages.

## Menu téléphone
- `app/Views/layout.php` : bouton « Menu » sur petit écran.

## Base de données
- `database/upgrade_transport_1_2.sql` (colonnes `tonnage_kg`, `tarif_kg`, `avance`, `avance_caisse_id` sur `transport_etapes`), `database/transport.sql` à jour. Appliquée automatiquement, une seule fois, par `install.sh --upgrade` (paquet rizerie-v1.2.1.zip).

## Prérequis
gestion 1.2 (catégorie « Transport » des clients).

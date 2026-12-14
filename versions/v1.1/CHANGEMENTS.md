# transport 1.1 — clients de catégorie Transport (par rapport à transport 1.0)

## Modifié
- `app/Models/Voyage.php` : seuls les clients de catégorie « Transport » (créée dans gestion 1.2) sont proposés dans les voyages ; le compte système « Autre » est créé avec la catégorie requise.

## Prérequis
gestion 1.2 (colonne `tiers.categorie`) doit être installé avant ou avec cette version (`install.sh --upgrade`).

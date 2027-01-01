# Rizerie 1.2.6 (gestion 1.2.4 + transport 1.2.5) — primes de voyage, étape 1

Règle de référence : `docs/REGLE_REFERENCE_PRIMES_VOYAGE_TRANSPORT_ATESOU.md` (dépôt transport).

## Gestion 1.2.4
- Nouveau rôle **Chauffeur** (se connecte à transport, voit seulement « Mon solde »).
- **Lien utilisateur → fiche employé** (`users.employe_id`, base gestion) : choisi à la création et modifiable dans la page Utilisateurs (un employé ne peut être lié qu'à un seul compte). `database/upgrade_employe_1_2_4.sql`, idempotent.

## Transport 1.2.5
- **Barème des primes** (menu « Barème des primes », administrateur) : tarif de base par fonction (chauffeur, convoyeur, aide chauffeur), jamais codé en dur, non négatif. Un changement ne s'applique qu'aux nouvelles affectations. Journal des primes en dessous.
- **Équipe du voyage** (brouillon) : un chauffeur + un convoyeur ou aide chauffeur, choisis dans les employés existants (aucun doublon créé). Prime finale = base + ajustement (+, 0 ou −, **administrateur seul**, motif obligatoire si ≠ 0, jamais négative). Base, ajustement, motif et finale sont conservés dans le voyage.
- **Un brouillon ne crée aucune sortie de caisse.** Versement (administrateur) : une ligne par paiement (montant, date, auteur, référence, note), sortie réelle dans la caisse du voyage (mouvement « Prime de voyage — nom »), plusieurs versements possibles jusqu'au total de la prime ; le total payé ne peut pas dépasser la prime (contrôle atomique, verrou, jeton anti double envoi). Possible aussi après la validation du voyage.
- **Statuts calculés** depuis les paiements réels : Prévue, Partiellement payée, Payée, Annulée.
- **Annulation** (motif obligatoire) : les sommes déjà versées sont **remboursées** dans la caisse du voyage (ligne de remboursement), rien n'est supprimé. Ajustement impossible dès qu'un paiement existe.
- **Mon solde** (menu, tout employé dont le compte est lié à une fiche employé) : ses primes, ce qu'il a reçu, ce qui reste. Chacun ne voit que ses propres lignes (contrôle côté serveur). Un chauffeur arrive directement sur cette page.
- PDF, e-mail et ticket 50 mm du convoyeur : sa prime (prime, payé, reste). Le résultat du bilan tient compte des remboursements de primes.
- Journal `transport_prime_journal` (création, ajustement, paiement, annulation, barème).
- Tables (`database/upgrade_transport_primes.sql`, idempotent) : `transport_primes_bareme`, `transport_equipe`, `transport_prime_paiements`, `transport_prime_journal`.
- La liste des employés se lit en **lecture seule** (`SELECT` sur `employes.employes` donné à `transportuser` par `install.sh`). Le salaire mensuel n'est jamais modifié.

## Pas encore fait (étape 2)
- Paiement depuis la **caisse Gestion** (le choix est visible mais grisé), écriture dans la base employés (`paies`, type « prime ») et effet sur les totaux d'admin : à coder sur demande.

## Installation
`install.sh --upgrade` (ou `atesou-deploy.sh rizerie`) : migrations idempotentes après sauvegarde, droit de lecture des employés pour transport. Aucun changement du compose.

## Tests locaux (MariaDB)
Barème (négatif, texte), base + ajustement, plafond des versements, paiements partiels, double envoi, dépassement, solde de caisse insuffisant, annulation avec remboursement, brouillon sans mouvement de caisse, 2 paiements simultanés (un seul accepté), visibilité par employé, rôles (chauffeur, comptable, convoyeur), PDF/ticket, pages en HTTP.

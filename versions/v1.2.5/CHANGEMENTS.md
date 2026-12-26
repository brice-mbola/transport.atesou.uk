# Rizerie 1.2.5 (gestion 1.2.3 + transport 1.2.4)

## E-mail au convoyeur (transport)
- **Adresse e-mail personnelle** de chaque utilisateur (fiche Utilisateurs de gestion : champ à la création et colonne modifiable). Colonne `users.email` ajoutée par `database/upgrade_email_1_2_5.sql` (idempotent).
- **À la validation d'un voyage** : e-mail au convoyeur du voyage avec le **PDF du voyage** (bilan) en pièce jointe. **À chaque remise d'argent** : e-mail court (montant remis, solde de sa caisse), sans PDF.
- Expéditeur affiché = utilisateur qui a saisi (nom), « Répondre à » = son adresse. L'expéditeur réel est le compte du relais (Mailpit → Gmail).
- Convoyeur sans adresse valide, serveur de mail arrêté ou envoi non configuré : **l'opération n'est jamais bloquée** ; avertissement affiché une fois à l'écran et ligne dans le journal `transport_mails` (nouvelle table, `database/upgrade_transport_mail.sql`, idempotent).
- Envoi SMTP direct (classe `Mailer`, sans bibliothèque). Variables du service web3 : `SMTP_HOST` (ex. `mail`), `SMTP_PORT` (1025), `MAIL_FROM`, facultatifs `MAIL_FROM_NAME`, `SMTP_USER`, `SMTP_PASSWORD`. Sans `SMTP_HOST`, rien n'est envoyé.
- PDF généré par l'application (classe `SimplePdf`, A4, polices standard, accents) : aucune bibliothèque ni outil à installer.

## Ticket 50 mm (imprimante thermique)
- Page « Ticket 50 mm » (voyage/ticket) depuis le voyage et le bilan : 48 mm utiles, sans menu ni couleur, bouton « Imprimer le ticket ». Admin : tous les voyages ; convoyeur : ses voyages en brouillon.
- Impression : navigateur (USB) ou service d'impression Android (RawBT) pour le Bluetooth. Non testé sur une vraie imprimante : largeur et taille de police à ajuster au premier essai.

## Installation (`install.sh --upgrade`)
- Ajoute la colonne `users.email` (base gestion) et la table `transport_mails` (base transport), idempotent, rien d'existant modifié.
- Affiche un rappel si `SMTP_HOST` n'est défini nulle part. Le contrôle des variables Traccar tient maintenant compte de `compose.yaml`.
- `docker-compose.override.example.yml` : variables SMTP pour web3.

## Tests (local, serveur SMTP factice)
Validation et remise envoyées (en-têtes, accents, PDF joint lisible), convoyeur sans adresse, serveur de mail injoignable, SMTP non configuré, adresse piégée (retour à la ligne) refusée, message d'avertissement affiché une seule fois, pages ticket / bilan / voyage sans erreur, migrations rejouées deux fois.

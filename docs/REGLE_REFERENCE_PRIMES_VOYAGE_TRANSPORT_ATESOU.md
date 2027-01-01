# Règle de référence — Primes de voyage de l’équipe
## Projet : Transport ATESOU (`transport.atesou.uk`)

**Statut :** Règle fonctionnelle validée  
**Périmètre :** Paramètres Transport, brouillon de voyage, paiements et traçabilité financière  
**Équipe concernée :** Chauffeur et convoyeur

---

## 1. Objectif

Définir une gestion cohérente des primes de voyage versées au chauffeur et au convoyeur affectés à un voyage.

Les primes de voyage sont distinctes du salaire mensuel des employés. Elles sont configurées dans Transport, calculées pour chaque voyage, puis enregistrées uniquement au moment où un paiement est réellement effectué.

Cette règle doit être respectée lors de toute évolution du module Transport.

## 2. Séparation entre salaire et prime de voyage

- Le chauffeur et le convoyeur sont des employés référencés dans la base ou le module `employes`.
- Leur compte de rémunération mensuelle reste géré par le système Employés.
- La prime de voyage est une rémunération complémentaire liée à un voyage précis.
- Transport ne doit pas modifier le salaire mensuel ni confondre une prime de voyage avec un paiement de salaire.
- La prime de voyage doit pouvoir être retrouvée dans l’historique de l’employé, avec son voyage d’origine et ses paiements.

## 3. Barème des primes dans les paramètres de Transport

Le barème est géré dans les **Paramètres de Transport**, avec un tarif de base par fonction.

Exemple indicatif (montants à configurer par l’organisation) :

| Fonction | Prime de base d’exemple |
|---|---:|
| Chauffeur | 50 000 Ar |
| Convoyeur | 30 000 Ar |

Exigences :

1. Un administrateur autorisé peut consulter et modifier les tarifs.
2. Chaque tarif est associé à une fonction.
3. Les montants sont exprimés en ariary (Ar), sauf si une évolution du système introduit explicitement une autre devise.
4. Les valeurs ci-dessus sont des exemples et ne doivent pas être codées en dur.
5. Le système doit contrôler qu’un tarif saisi est valide et non négatif.
6. Les changements de barème s’appliquent aux nouvelles affectations/primes, pas rétroactivement aux voyages déjà enregistrés.

## 4. Application dans le brouillon de voyage

Lorsqu’un utilisateur affecte un employé à l’équipe d’un brouillon de voyage :

1. L’employé est sélectionné depuis les employés existants ; éviter la création d’un doublon d’employé dans Transport.
2. La fonction exercée pour le voyage est déterminée (chauffeur ou convoyeur).
3. Transport récupère le tarif de base correspondant dans ses paramètres.
4. Le tarif de base est proposé pour cette personne et ce voyage.
5. L’utilisateur autorisé peut saisir un ajustement manuel positif, nul ou négatif.
6. Le système calcule et affiche la prime finale.
7. La base, l’ajustement, la prime finale et la version ou valeur du barème utilisée sont conservés comme données propres au voyage.

**Formule :**

`Prime finale = Prime de base + Ajustement manuel`

Le système doit empêcher qu’une prime finale négative soit enregistrée. Si l’ajustement conduit à un montant négatif, il doit demander une correction.

L’ajustement manuel doit pouvoir être accompagné d’un motif, notamment lorsqu’il est différent de zéro.

## 5. Historisation du tarif

Une prime déjà créée pour un voyage doit conserver son montant de base et son calcul, même si le barème général est modifié par la suite.

En conséquence :

- Ne pas recalculer automatiquement les primes des voyages existants à partir du nouveau barème.
- Ne pas modifier les primes historiques lors d’une modification des paramètres.
- Toute correction d’une prime déjà utilisée ou payée doit être explicite, autorisée et traçable.
- Conserver les valeurs appliquées au voyage plutôt que de dépendre uniquement du tarif courant des paramètres.

## 6. Paiement réel et caisses autorisées

Une prime peut être payée depuis l’une des deux sources suivantes :

### 6.1 Caisse du voyage

Lorsque le chauffeur ou le convoyeur reçoit l’argent directement de la caisse du voyage :

- enregistrer une sortie réelle dans la caisse du voyage ;
- lier le mouvement à la prime, à l’employé et au voyage ;
- conserver le montant, la date, l’auteur et la référence du mouvement.

### 6.2 Caisse Gestion de la société ATESOU

Lorsque la société paie la prime depuis la caisse de Gestion, éventuellement en même temps que le salaire mensuel :

- enregistrer le paiement dans Gestion selon les règles de ce module ;
- identifier explicitement qu’il s’agit d’une **prime de voyage**, et non du salaire mensuel ;
- lier le paiement à l’employé et au voyage concernés ;
- conserver la référence du mouvement de caisse Gestion.

Transport ne doit pas simuler un mouvement dans une caisse appartenant à un autre module. Le paiement doit être enregistré par le mécanisme officiel de la caisse concernée.

## 7. Paiements partiels ou répartis entre les deux caisses

Le paiement peut être effectué en plusieurs fois.

Exemples de cas à prendre en charge :

- paiement intégral depuis la caisse du voyage ;
- paiement intégral depuis la caisse Gestion ;
- paiement partiel depuis la caisse du voyage, puis solde depuis Gestion ;
- paiement partiel depuis Gestion, puis solde depuis la caisse du voyage ;
- plusieurs paiements successifs, tant que le total payé ne dépasse pas la prime finale.

Chaque versement doit être enregistré séparément avec sa propre source de caisse, sa date, son montant et sa référence.

**Contrôle obligatoire :**

`Total payé = somme des paiements réellement enregistrés`

`Reste à payer = Prime finale - Total payé`

Le système doit refuser tout paiement qui ferait dépasser la prime finale, sauf si une procédure de correction explicitement autorisée est prévue.

## 8. Statuts de la prime

Les statuts doivent refléter la situation financière réelle :

| Statut | Signification |
|---|---|
| Prévue | Prime calculée, aucun paiement enregistré |
| Partiellement payée | Au moins un paiement réel, mais un solde reste dû |
| Payée | Le total des paiements réels correspond à la prime finale |
| Annulée | Prime annulée selon une action autorisée, avec motif et historique |

La création ou l’enregistrement d’un brouillon de voyage ne doit jamais créer automatiquement une sortie de caisse ni marquer une prime comme payée.

## 9. Traçabilité minimale

Pour chaque prime, conserver au minimum :

- identifiant de la prime ;
- identifiant de l’employé ;
- identité de l’employé issue du référentiel Employés ;
- voyage concerné ;
- fonction exercée pendant le voyage ;
- prime de base appliquée ;
- ajustement manuel ;
- motif de l’ajustement, si applicable ;
- prime finale ;
- statut ;
- date de création et utilisateur créateur ;
- historique des paiements.

Pour chaque paiement, conserver au minimum :

- identifiant du paiement ;
- identifiant de la prime ;
- employé et voyage concernés, directement ou par relation ;
- caisse source (`voyage` ou `gestion`) ;
- montant réellement versé ;
- date effective du paiement ;
- utilisateur ayant enregistré le paiement ;
- référence du mouvement dans la caisse source ;
- éventuelle note ou pièce justificative, si le système le permet.

Les paiements ne doivent pas être supprimés silencieusement. Les corrections, annulations ou remboursements doivent respecter les mécanismes d’audit et de traçabilité des modules financiers.

## 10. Règles de sécurité et d’intégrité

- Seuls les rôles autorisés peuvent gérer le barème, ajuster une prime ou enregistrer un paiement.
- Vérifier les droits côté serveur ; ne pas se fier uniquement à l’interface.
- Utiliser les identifiants d’employés et de voyages existants.
- Empêcher les doublons de paiement et les doubles soumissions.
- Vérifier le solde restant au moment de chaque paiement, de façon atomique, pour éviter les dépassements en cas d’actions simultanées.
- Respecter les règles et interfaces officielles de Gestion et des caisses de voyage.
- Conserver un historique des opérations sensibles.

## 11. Parcours utilisateur attendu

1. Un administrateur configure les tarifs par fonction dans **Paramètres Transport**.
2. Un utilisateur crée un brouillon de voyage.
3. Il affecte un chauffeur et un convoyeur depuis les employés existants.
4. Transport propose automatiquement la prime de base correspondant à chaque fonction.
5. L’utilisateur autorisé peut ajuster chaque prime et justifier l’ajustement.
6. Le brouillon affiche les primes prévues sans mouvement de caisse.
7. Lorsqu’un paiement est réellement effectué, l’utilisateur enregistre le versement et choisit la caisse source.
8. Le système met à jour le total payé, le reste à payer et le statut.
9. L’historique du voyage et celui de l’employé permettent de retrouver la prime et tous ses versements.

## 12. Critères d’acceptation

La fonctionnalité est conforme si les tests démontrent que :

- [ ] Les tarifs chauffeur et convoyeur sont configurables dans les Paramètres Transport.
- [ ] Le tarif est proposé automatiquement lors de l’affectation au voyage.
- [ ] Un ajustement manuel positif, nul ou négatif est possible, avec contrôle du résultat.
- [ ] Le montant calculé est conservé pour le voyage et ne change pas lorsque le barème est modifié.
- [ ] Un brouillon ne crée aucun mouvement financier.
- [ ] Un paiement depuis la caisse du voyage produit un mouvement réel dans cette caisse.
- [ ] Un paiement depuis la caisse Gestion produit un mouvement réel dans Gestion et reste identifié comme prime de voyage.
- [ ] Plusieurs paiements partiels sont pris en charge.
- [ ] Le paiement peut être réparti entre les deux caisses.
- [ ] Le total payé ne peut pas dépasser la prime finale.
- [ ] Le statut est calculé à partir des paiements réels.
- [ ] Les primes restent distinctes du salaire mensuel.
- [ ] Chaque paiement est traçable depuis le voyage et l’employé.
- [ ] Les autorisations sont vérifiées côté serveur.

## 13. Points techniques à respecter pendant le développement

Ce document définit la règle fonctionnelle, pas un schéma SQL imposé.

Avant de créer ou modifier des tables et des API :

1. Examiner l’architecture et les conventions déjà utilisées dans `transport.atesou.uk`.
2. Examiner les interfaces existantes entre Transport, Employés et Gestion.
3. Réutiliser les mécanismes existants de caisse, d’authentification, d’autorisations et d’audit.
4. Éviter de dupliquer les données des employés ou de créer une seconde comptabilité dans Transport.
5. Proposer les migrations nécessaires et leurs effets avant leur application.
6. Prévoir des tests couvrant les paiements partiels, les deux sources de caisse, les changements de barème et les soumissions concurrentes.

En cas de contradiction avec une implémentation existante, ne pas contourner silencieusement les règles financières : documenter le conflit et le faire valider avant de modifier le comportement.

---

**Décision de référence :** barème par fonction dans les Paramètres Transport ; prime de base avec ajustement manuel dans chaque voyage ; paiement enregistré pendant ou après le voyage, uniquement selon le paiement réellement effectué ; source de paiement possible depuis la caisse du voyage ou la caisse Gestion.

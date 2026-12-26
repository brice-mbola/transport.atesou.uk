-- transport 1.2.4 : journal des e-mails envoyés aux convoyeurs (idempotent). Aucune donnée existante modifiée.
CREATE TABLE IF NOT EXISTS transport_mails (
  id INT AUTO_INCREMENT PRIMARY KEY,
  voyage_id INT NOT NULL,
  type ENUM('validation','remise') NOT NULL,
  destinataire VARCHAR(160) NOT NULL DEFAULT '',
  statut ENUM('envoye','echec','sans_adresse') NOT NULL,
  erreur VARCHAR(200) NOT NULL DEFAULT '',
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_mails_voyage (voyage_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

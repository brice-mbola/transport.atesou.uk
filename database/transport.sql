-- Base "transport" (version finale, installation neuve). Les références vers users et tiers (base gestion) sont de simples numéros.
CREATE TABLE transport_camions(id INT AUTO_INCREMENT PRIMARY KEY, immatriculation VARCHAR(30) UNIQUE NOT NULL, designation VARCHAR(80) NULL, photo VARCHAR(120) NULL, actif TINYINT(1) NOT NULL DEFAULT 1);
CREATE TABLE transport_voyages(id INT AUTO_INCREMENT PRIMARY KEY, date DATE NOT NULL, camion_id INT NOT NULL, convoyeur_id INT NOT NULL, statut ENUM('brouillon','valide') NOT NULL DEFAULT 'brouillon', cree_par INT NOT NULL, cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, valide_par INT NULL, valide_le DATETIME NULL, FOREIGN KEY(camion_id) REFERENCES transport_camions(id));
CREATE TABLE transport_etapes(id INT AUTO_INCREMENT PRIMARY KEY, transaction_id INT NULL, voyage_id INT NOT NULL, ordre INT NOT NULL, deplacement DECIMAL(14,2) NOT NULL DEFAULT 0, gasoil DECIMAL(14,2) NOT NULL DEFAULT 0, docker DECIMAL(14,2) NOT NULL DEFAULT 0, lieu_chargement VARCHAR(120) NULL, societe_id INT NULL, lieu_dechargement VARCHAR(120) NULL, fret DECIMAL(14,2) NOT NULL DEFAULT 0, fret_paye DECIMAL(14,2) NOT NULL DEFAULT 0, echeance DATE NULL, tonnage_kg DECIMAL(14,2) NULL, tarif_kg DECIMAL(14,2) NULL, avance DECIMAL(14,2) NOT NULL DEFAULT 0, avance_caisse_id INT NULL, FOREIGN KEY(voyage_id) REFERENCES transport_voyages(id));
CREATE TABLE transport_caisse(id INT AUTO_INCREMENT PRIMARY KEY, voyage_id INT NOT NULL, type ENUM('remise','depense','encaissement','report','transfert','retour') NOT NULL, montant DECIMAL(14,2) NOT NULL, motif VARCHAR(200) NOT NULL, date_heure DATETIME NOT NULL, user_id INT NOT NULL, FOREIGN KEY(voyage_id) REFERENCES transport_voyages(id));
CREATE TABLE transport_paiements(id INT AUTO_INCREMENT PRIMARY KEY, etape_id INT NOT NULL, date DATE NOT NULL, montant DECIMAL(14,2) NOT NULL, mode ENUM('especes','mobile_money','virement','cheque') NOT NULL DEFAULT 'especes', reference VARCHAR(60) NULL, user_id INT NOT NULL, FOREIGN KEY(etape_id) REFERENCES transport_etapes(id));

-- Module GPS Traccar (transport 1.2.3)
CREATE TABLE transport_gps_devices (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  camion_id INT NOT NULL,
  device_unique_id VARCHAR(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  device_name VARCHAR(100) NULL,
  actif TINYINT(1) NOT NULL DEFAULT 1,
  camion_actif INT GENERATED ALWAYS AS (CASE WHEN actif=1 THEN camion_id ELSE NULL END) STORED,
  appareil_actif VARCHAR(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci
    GENERATED ALWAYS AS (CASE WHEN actif=1 THEN device_unique_id ELSE NULL END) STORED,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  modifie_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_gps_camion_actif (camion_actif),
  UNIQUE KEY uq_gps_appareil_actif (appareil_actif),
  KEY idx_gps_camion (camion_id),
  CONSTRAINT fk_gps_camion
    FOREIGN KEY (camion_id) REFERENCES transport_camions(id)
    ON UPDATE RESTRICT ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Index d'autorisation : à créer séparément seulement s'il n'existe pas déjà.
CREATE INDEX idx_gps_voyages_convoyeur_date
  ON transport_voyages(convoyeur_id, date, statut, camion_id);

-- e-mails aux convoyeurs (transport 1.2.4)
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

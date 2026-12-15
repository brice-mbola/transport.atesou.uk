-- Migration GPS Transport - à tester avant toute application en production.
-- Ne stocke aucune coordonnée : Traccar reste la source de vérité des positions.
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

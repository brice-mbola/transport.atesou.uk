-- transport 1.2.5 : primes de voyage (barème par fonction, équipe du voyage, paiements, journal). Idempotent.
CREATE TABLE IF NOT EXISTS transport_primes_bareme(
  fonction ENUM('chauffeur','convoyeur','aide_chauffeur') PRIMARY KEY,
  montant DECIMAL(14,2) NOT NULL DEFAULT 0,
  maj_le DATETIME NULL, maj_par INT NULL);
INSERT IGNORE INTO transport_primes_bareme(fonction,montant) VALUES('chauffeur',0),('convoyeur',0),('aide_chauffeur',0);
CREATE TABLE IF NOT EXISTS transport_equipe(
  id INT AUTO_INCREMENT PRIMARY KEY, voyage_id INT NOT NULL, employe_id INT NOT NULL, employe_nom VARCHAR(120) NOT NULL,
  fonction ENUM('chauffeur','convoyeur','aide_chauffeur') NOT NULL,
  prime_base DECIMAL(14,2) NOT NULL, ajustement DECIMAL(14,2) NOT NULL DEFAULT 0, motif_ajustement VARCHAR(200) NULL, prime_finale DECIMAL(14,2) NOT NULL,
  annulee TINYINT(1) NOT NULL DEFAULT 0, annulee_le DATETIME NULL, annulee_par INT NULL, annulee_motif VARCHAR(200) NULL,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, cree_par INT NOT NULL,
  KEY idx_equipe_voyage(voyage_id), KEY idx_equipe_employe(employe_id),
  FOREIGN KEY(voyage_id) REFERENCES transport_voyages(id));
CREATE TABLE IF NOT EXISTS transport_prime_paiements(
  id INT AUTO_INCREMENT PRIMARY KEY, equipe_id INT NOT NULL, sens ENUM('paiement','remboursement') NOT NULL DEFAULT 'paiement',
  source ENUM('voyage','gestion') NOT NULL, montant DECIMAL(14,2) NOT NULL, date_paiement DATE NOT NULL,
  caisse_id INT NULL, reference VARCHAR(60) NULL, note VARCHAR(200) NULL, jeton VARCHAR(40) NULL UNIQUE,
  user_id INT NOT NULL, cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY(equipe_id) REFERENCES transport_equipe(id));
CREATE TABLE IF NOT EXISTS transport_prime_journal(
  id INT AUTO_INCREMENT PRIMARY KEY, equipe_id INT NULL, voyage_id INT NULL, action VARCHAR(30) NOT NULL,
  detail VARCHAR(300) NULL, user_id INT NOT NULL, cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP);

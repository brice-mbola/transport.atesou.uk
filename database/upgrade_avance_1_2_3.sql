-- transport 1.2.2 : les avances de clients déjà validées avaient été enregistrées comme un paiement en espèces dans gestion
-- (argent compté dans la caisse de gestion ET dans la caisse du convoyeur). On les convertit en correction de solde, sans caisse.
-- Idempotent : une avance déjà convertie (motif « Avance transport reçue par le convoyeur (opération N) ») n'est plus touchée.
-- À exécuter avec un compte ayant accès aux deux bases (root).
SET NAMES utf8mb4;
USE gestion;
DROP TEMPORARY TABLE IF EXISTS tmp_avance;
CREATE TEMPORARY TABLE tmp_avance AS
  SELECT p.id pid, t.id tid, t.tiers_id, p.date, p.montant
  FROM transport.transport_etapes e
  JOIN gestion.transactions t ON t.id=e.transaction_id AND t.statut='valide'
  JOIN gestion.paiements p ON p.id=(SELECT MIN(p2.id) FROM gestion.paiements p2 WHERE p2.transaction_id=t.id)
  WHERE e.avance>0 AND ROUND(p.montant,2)=ROUND(e.avance,2) AND p.mode='especes'
    AND NOT EXISTS (SELECT 1 FROM gestion.versements v WHERE v.tiers_id=t.tiers_id AND v.motif=CONCAT('Avance transport reçue par le convoyeur (opération ',t.id,')'));
INSERT INTO gestion.versements(tiers_id,date,type,montant,motif)
  SELECT tiers_id,date,'correction',montant,CONCAT('Avance transport reçue par le convoyeur (opération ',tid,')') FROM tmp_avance;
DELETE p FROM gestion.paiements p JOIN tmp_avance a ON a.pid=p.id;
SELECT COUNT(*) AS avances_converties FROM tmp_avance;
DROP TEMPORARY TABLE tmp_avance;

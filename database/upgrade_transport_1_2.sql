-- transport 1.2 : fret = tonnage (kg) x tarif (Ar/kg), avance payée par le client. Appliquée une seule fois (install.sh vérifie la colonne).
ALTER TABLE transport_etapes ADD tonnage_kg DECIMAL(14,2) NULL, ADD tarif_kg DECIMAL(14,2) NULL, ADD avance DECIMAL(14,2) NOT NULL DEFAULT 0, ADD avance_caisse_id INT NULL;

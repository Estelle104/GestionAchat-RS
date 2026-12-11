-- Permet d'enregistrer une ligne entièrement manquante (quantité reçue = 0).
ALTER TABLE receptions_filles
    DROP CONSTRAINT IF EXISTS receptions_filles_quantite_recu_check;

ALTER TABLE receptions_filles
    ADD CONSTRAINT receptions_filles_quantite_recu_check CHECK (quantite_recu >= 0);

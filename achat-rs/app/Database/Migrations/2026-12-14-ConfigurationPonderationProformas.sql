-- Pondérations utilisées pour la comparaison des proformas.
-- Une seule ligne (id = 1) : les pourcentages doivent totaliser 100.
CREATE TABLE IF NOT EXISTS proforma_configuration (
    id SMALLINT PRIMARY KEY DEFAULT 1 CHECK (id = 1),
    poids_prix NUMERIC(5,2) NOT NULL DEFAULT 50.00 CHECK (poids_prix >= 0 AND poids_prix <= 100),
    poids_delai NUMERIC(5,2) NOT NULL DEFAULT 30.00 CHECK (poids_delai >= 0 AND poids_delai <= 100),
    poids_paiement NUMERIC(5,2) NOT NULL DEFAULT 20.00 CHECK (poids_paiement >= 0 AND poids_paiement <= 100),
    CONSTRAINT proforma_configuration_somme_check
        CHECK (poids_prix + poids_delai + poids_paiement = 100)
);

INSERT INTO proforma_configuration (id, poids_prix, poids_delai, poids_paiement)
VALUES (1, 50.00, 30.00, 20.00)
ON CONFLICT (id) DO NOTHING;

-- À exécuter sur une base déjà créée avant le sprint 9.
ALTER TABLE retours_filles
    ADD COLUMN IF NOT EXISTS stock_integre BOOLEAN NOT NULL DEFAULT TRUE;

INSERT INTO etat_global (libelle, description)
VALUES ('Validé', 'Retour fournisseur validé')
ON CONFLICT (libelle) DO NOTHING;

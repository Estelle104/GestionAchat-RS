INSERT INTO etat_global (libelle, description)
VALUES ('Modifié', 'Demande modifiée par son créateur')
ON CONFLICT (libelle) DO NOTHING;

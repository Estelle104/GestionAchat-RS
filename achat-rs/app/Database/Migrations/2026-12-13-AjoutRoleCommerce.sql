-- Le service Commerce est responsable de la création des bons de commande.
INSERT INTO role_utilisateurs (libelle, description)
SELECT 'Commerce', 'Responsable de la création des bons de commande'
WHERE NOT EXISTS (
    SELECT 1 FROM role_utilisateurs WHERE LOWER(libelle) = 'commerce'
);


INSERT INTO utilisateurs (nom, email, mdp, id_type_utilisateur, id_role) VALUES

-- ENTREPRISE
('Commercant', 'commerce@gmail.com',
'$2y$12$T9B01V/05gpCWQwvuGotSOmPOIZo7JcZSiDiAXa9qyiYhHsBBIq6.', 1, 5);
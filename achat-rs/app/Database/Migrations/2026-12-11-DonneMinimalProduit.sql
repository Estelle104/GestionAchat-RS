INSERT INTO categories (libelle, description) VALUES
('Fournitures de bureau', 'Articles utilisés pour le travail administratif'),
('Matériel informatique', 'Équipements informatiques et accessoires'),
('Mobilier de bureau', 'Meubles et équipements de bureau'),
('Matériel électrique', 'Équipements et accessoires électriques'),
('Produits d''entretien', 'Produits destinés au nettoyage et à l''entretien'),
('Fournitures diverses', 'Autres fournitures nécessaires au fonctionnement');

INSERT INTO produits (libelle, id_categorie) VALUES
-- Fournitures de bureau (id = 1)
('Papier A4', 1),
('Stylo bleu', 1),
('Cahier', 1),
('Classeur', 1),
('Enveloppe', 1),

-- Matériel informatique (id = 2)
('Ordinateur portable', 2),
('Clavier USB', 2),
('Souris USB', 2),
('Imprimante', 2),
('Disque dur externe', 2),

-- Mobilier de bureau (id = 3)
('Chaise de bureau', 3),
('Table de bureau', 3),
('Armoire de rangement', 3),

-- Matériel électrique (id = 4)
('Multiprise', 4),
('Rallonge électrique', 4),
('Ampoule LED', 4),

-- Produits d'entretien (id = 5)
('Savon liquide', 5),
('Eau de javel', 5),
('Balai', 5),
('Serpillière', 5),

-- Fournitures diverses (id = 6)
('Trousse de premiers secours', 6),
('Gobelets jetables', 6);
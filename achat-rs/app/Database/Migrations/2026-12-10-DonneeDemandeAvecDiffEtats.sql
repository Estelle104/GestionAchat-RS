INSERT INTO demandes
(id_demandeur, libelle, description, id_etat, date_envoye, date_livraison)
VALUES
-- 3 demandes créées
(5, 'Demande de fournitures informatiques',
 'Demande de matériel informatique pour le service administratif.',
 1, NULL, NULL),

(6, 'Demande de mobilier de bureau',
 'Demande de chaises et de bureaux supplémentaires.',
 1, NULL, NULL),

(5, 'Demande de fournitures de bureau',
 'Demande de papier A4, stylos et classeurs.',
 1, NULL, NULL),

-- 1 demande approuvée
(1, 'Demande de matériel réseau',
 'Demande de câbles Ethernet et de switches pour le réseau.',
 2, '2026-12-08 09:00:00', NULL),

-- 1 demande refusée
(5, 'Demande de remplacement des ordinateurs',
 'Demande de remplacement de plusieurs ordinateurs anciens.',
 3, '2026-12-07 10:30:00', NULL),

-- 1 demande annulée
(5, 'Demande de consommables imprimante',
 'Demande de cartouches et de toners.',
 4, '2026-12-06 14:00:00', NULL),

-- 1 demande clôturée
(1, 'Demande de matériel de nettoyage',
 'Demande de produits et matériels pour le nettoyage des locaux.',
 5, '2026-12-05 08:30:00', '2026-12-09');
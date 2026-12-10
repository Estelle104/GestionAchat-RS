-- =========================================================
-- SPRINT 5 — Jeu de données de test (génération des proformas)
-- Aucune modification de schéma n'est nécessaire.
--
-- Usage :
--   psql -h localhost -U postgres -d gestion_achats_rs -f sprint5_seed.sql
--
-- Le script est idempotent : il supprime puis recrée uniquement
-- les données dont le libellé commence par [TEST].
-- =========================================================

BEGIN;

-- 0) Nettoyage des données de test précédentes
--    (du plus profond au plus haut dans les dépendances)
DELETE FROM factures
WHERE id_reception IN (
    SELECT r.id FROM receptions r
    JOIN livraisons l ON l.id = r.id_livraison
    JOIN bons_commandes bc ON bc.id = l.id_bon_commande
    JOIN proformas p ON p.id = bc.id_proforma
    JOIN demandes d ON d.id = p.id_demande
    WHERE d.libelle LIKE '[TEST]%'
);

DELETE FROM retours
WHERE id_reception IN (
    SELECT r.id FROM receptions r
    JOIN livraisons l ON l.id = r.id_livraison
    JOIN bons_commandes bc ON bc.id = l.id_bon_commande
    JOIN proformas p ON p.id = bc.id_proforma
    JOIN demandes d ON d.id = p.id_demande
    WHERE d.libelle LIKE '[TEST]%'
);

DELETE FROM receptions_filles_details
WHERE id_reception_fille IN (
    SELECT rf.id FROM receptions_filles rf
    JOIN receptions r ON r.id = rf.id_reception
    JOIN livraisons l ON l.id = r.id_livraison
    JOIN bons_commandes bc ON bc.id = l.id_bon_commande
    JOIN proformas p ON p.id = bc.id_proforma
    JOIN demandes d ON d.id = p.id_demande
    WHERE d.libelle LIKE '[TEST]%'
);

DELETE FROM receptions_filles
WHERE id_reception IN (
    SELECT r.id FROM receptions r
    JOIN livraisons l ON l.id = r.id_livraison
    JOIN bons_commandes bc ON bc.id = l.id_bon_commande
    JOIN proformas p ON p.id = bc.id_proforma
    JOIN demandes d ON d.id = p.id_demande
    WHERE d.libelle LIKE '[TEST]%'
);

DELETE FROM receptions
WHERE id_livraison IN (
    SELECT l.id FROM livraisons l
    JOIN bons_commandes bc ON bc.id = l.id_bon_commande
    JOIN proformas p ON p.id = bc.id_proforma
    JOIN demandes d ON d.id = p.id_demande
    WHERE d.libelle LIKE '[TEST]%'
);

DELETE FROM livraisons_filles
WHERE id_livraison IN (
    SELECT l.id FROM livraisons l
    JOIN bons_commandes bc ON bc.id = l.id_bon_commande
    JOIN proformas p ON p.id = bc.id_proforma
    JOIN demandes d ON d.id = p.id_demande
    WHERE d.libelle LIKE '[TEST]%'
);

DELETE FROM livraisons
WHERE id_bon_commande IN (
    SELECT bc.id FROM bons_commandes bc
    JOIN proformas p ON p.id = bc.id_proforma
    JOIN demandes d ON d.id = p.id_demande
    WHERE d.libelle LIKE '[TEST]%'
);

DELETE FROM bons_commandes_filles
WHERE id_bon_commande IN (
    SELECT bc.id FROM bons_commandes bc
    JOIN proformas p ON p.id = bc.id_proforma
    JOIN demandes d ON d.id = p.id_demande
    WHERE d.libelle LIKE '[TEST]%'
);

DELETE FROM bons_commandes
WHERE id_proforma IN (
    SELECT p.id FROM proformas p
    JOIN demandes d ON d.id = p.id_demande
    WHERE d.libelle LIKE '[TEST]%'
);

DELETE FROM proformas_filles
WHERE id_proforma IN (
    SELECT p.id FROM proformas p
    JOIN demandes d ON d.id = p.id_demande
    WHERE d.libelle LIKE '[TEST]%'
);

DELETE FROM proformas
WHERE id_demande IN (SELECT id FROM demandes WHERE libelle LIKE '[TEST]%');

DELETE FROM validations_demandes
WHERE id_demande IN (SELECT id FROM demandes WHERE libelle LIKE '[TEST]%');

DELETE FROM demandes_filles
WHERE id_demande IN (SELECT id FROM demandes WHERE libelle LIKE '[TEST]%');

DELETE FROM demandes
WHERE libelle LIKE '[TEST]%';

-- 1) Référentiel minimal : catégories et produits
INSERT INTO categories (libelle) VALUES
    ('Informatique'),
    ('Fournitures de bureau')
ON CONFLICT (libelle) DO NOTHING;

INSERT INTO produits (libelle, id_categorie)
SELECT v.libelle, c.id
FROM (VALUES
    ('Ordinateur portable', 'Informatique'),
    ('Imprimante laser',    'Informatique'),
    ('Ramette A4',          'Fournitures de bureau'),
    ('Stylo bille',         'Fournitures de bureau')
) AS v(libelle, categorie)
JOIN categories c ON c.libelle = v.categorie
WHERE NOT EXISTS (SELECT 1 FROM produits p WHERE p.libelle = v.libelle);

-- 2) Demande clôturée (cas nominal)
INSERT INTO demandes (id_demandeur, libelle, description, id_etat, date_envoye, date_livraison)
VALUES (
    (SELECT id FROM utilisateurs WHERE email = 'manager1@gestionachats.mg'),
    '[TEST] Demande clôturée Sprint 5',
    'Demande prête pour la génération des proformas.',
    (SELECT id FROM etat_global WHERE libelle = 'Clôturé'),
    now(),
    CURRENT_DATE + 30
);

INSERT INTO demandes_filles (id_demande, id_produit, qte)
SELECT d.id, p.id, v.qte
FROM demandes d
JOIN (VALUES
    ('Ordinateur portable', 2::numeric),
    ('Imprimante laser',    1::numeric),
    ('Ramette A4',         10::numeric)
) AS v(libelle, qte) ON TRUE
JOIN produits p ON p.libelle = v.libelle
WHERE d.libelle = '[TEST] Demande clôturée Sprint 5';

-- 3) Validations cohérentes (Stock, Finance, DG approuvées)
INSERT INTO validations_demandes
    (id_demande, id_utilisateur, id_type_validation, id_etat, date_validation, commentaire)
SELECT d.id, u.id, tv.id, e.id, now(), 'Donnée de test Sprint 5'
FROM demandes d
JOIN (VALUES
    ('stock@gestionachats.mg',   'Stock'),
    ('finance@gestionachats.mg', 'Finance'),
    ('dg@gestionachats.mg',      'Dg')
) AS x(email, type_libelle) ON TRUE
JOIN utilisateurs u      ON u.email = x.email
JOIN type_validations tv ON tv.libelle = x.type_libelle
JOIN etat_global e       ON e.libelle = 'Approuvé'
WHERE d.libelle = '[TEST] Demande clôturée Sprint 5'
ON CONFLICT (id_demande, id_type_validation) DO NOTHING;

-- 4) Demande non clôturée (cas d'erreur : génération interdite)
INSERT INTO demandes (id_demandeur, libelle, description, id_etat, date_envoye, date_livraison)
VALUES (
    (SELECT id FROM utilisateurs WHERE email = 'manager1@gestionachats.mg'),
    '[TEST] Demande non clôturée',
    'Ne doit pas pouvoir générer de proformas.',
    (SELECT id FROM etat_global WHERE libelle = 'Créé'),
    NULL,
    CURRENT_DATE + 15
);

INSERT INTO demandes_filles (id_demande, id_produit, qte)
SELECT d.id, p.id, 3
FROM demandes d
JOIN produits p ON p.libelle = 'Stylo bille'
WHERE d.libelle = '[TEST] Demande non clôturée';

-- 5) Correctif : le 4e fournisseur a un hash de mot de passe erroné
--    (ne correspond pas à « test1234 »). On l'aligne sur les autres comptes.
UPDATE utilisateurs
SET mdp = '$2y$12$T9B01V/05gpCWQwvuGotSOmPOIZo7JcZSiDiAXa9qyiYhHsBBIq6.'
WHERE email = 'contact@constructionpro.mg';

COMMIT;

-- =========================================================
-- Vérifications rapides après exécution
-- =========================================================
-- SELECT id, libelle, id_etat FROM demandes WHERE libelle LIKE '[TEST]%' ORDER BY id;
-- SELECT id, libelle, id_demande, id_utilisateur, id_type_validation
--   FROM validations_demandes
--   WHERE id_demande IN (SELECT id FROM demandes WHERE libelle LIKE '[TEST]%');

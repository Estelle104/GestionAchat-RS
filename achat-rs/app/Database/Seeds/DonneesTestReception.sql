-- Jeu de données de démonstration pour tester le flux de réception.
-- Prérequis : table.sql (ou le schéma équivalent), un compte manager,
-- un fournisseur et les produits « Papier A4 » et « Stylo bleu ».
-- Le script est relançable : il réutilise les enregistrements portant ces libellés.

INSERT INTO etat_global (libelle, description) VALUES
    ('Créé', 'Enregistrement créé'),
    ('Approuvé', 'Enregistrement approuvé'),
    ('Refusé', 'Enregistrement refusé'),
    ('Clôturé', 'Enregistrement clôturé'),
    ('Validé', 'Retour validé'),
    ('Disponible', 'Produit disponible en stock'),
    ('Quarantaine', 'Produit isolé en attente de décision')
ON CONFLICT (libelle) DO NOTHING;

INSERT INTO anomalies (libelle, description) VALUES
    ('Non conforme', 'Produit non conforme aux spécifications à la réception'),
    ('Produit manquant', 'Produit manquant à la réception')
ON CONFLICT (libelle) DO NOTHING;

INSERT INTO types_mouvements (libelle, description) VALUES
    ('Entrée', 'Entrée de stock'),
    ('Sortie', 'Sortie de stock')
ON CONFLICT (libelle) DO NOTHING;

DO $$
DECLARE
    v_manager_id INTEGER;
    v_supplier_id INTEGER;
    v_state_approved_id INTEGER;
    v_demande_id INTEGER;
    v_paper_id INTEGER;
    v_pen_id INTEGER;
    v_paper_request_line_id INTEGER;
    v_pen_request_line_id INTEGER;
    v_proforma_id INTEGER;
    v_paper_proforma_line_id INTEGER;
    v_pen_proforma_line_id INTEGER;
    v_bon_commande_id INTEGER;
    v_paper_order_line_id INTEGER;
    v_pen_order_line_id INTEGER;
    v_livraison_id INTEGER;
BEGIN
    SELECT id INTO v_manager_id
    FROM utilisateurs
    WHERE email = 'manager1@gestionachats.mg'
    LIMIT 1;

    SELECT id INTO v_supplier_id
    FROM utilisateurs
    WHERE email = 'contact@madafournitures.mg'
    LIMIT 1;

    SELECT id INTO v_state_approved_id FROM etat_global WHERE libelle = 'Approuvé';
    SELECT id INTO v_paper_id FROM produits WHERE libelle = 'Papier A4' ORDER BY id LIMIT 1;
    SELECT id INTO v_pen_id FROM produits WHERE libelle = 'Stylo bleu' ORDER BY id LIMIT 1;

    IF v_manager_id IS NULL OR v_supplier_id IS NULL OR v_state_approved_id IS NULL
       OR v_paper_id IS NULL OR v_pen_id IS NULL THEN
        RAISE EXCEPTION 'Données prérequises manquantes : exécutez d’abord les données de référence, comptes et produits.';
    END IF;

    SELECT id INTO v_demande_id
    FROM demandes
    WHERE libelle = 'TEST-RECEPTION-2026-001'
    LIMIT 1;

    IF v_demande_id IS NULL THEN
        INSERT INTO demandes (id_demandeur, libelle, description, id_etat, date_livraison)
        VALUES (v_manager_id, 'TEST-RECEPTION-2026-001', 'Données de démonstration du flux de réception.', v_state_approved_id, CURRENT_DATE)
        RETURNING id INTO v_demande_id;
    END IF;

    SELECT id INTO v_paper_request_line_id
    FROM demandes_filles WHERE id_demande = v_demande_id AND id_produit = v_paper_id ORDER BY id LIMIT 1;
    IF v_paper_request_line_id IS NULL THEN
        INSERT INTO demandes_filles (id_demande, id_produit, qte)
        VALUES (v_demande_id, v_paper_id, 10.000)
        RETURNING id INTO v_paper_request_line_id;
    END IF;

    SELECT id INTO v_pen_request_line_id
    FROM demandes_filles WHERE id_demande = v_demande_id AND id_produit = v_pen_id ORDER BY id LIMIT 1;
    IF v_pen_request_line_id IS NULL THEN
        INSERT INTO demandes_filles (id_demande, id_produit, qte)
        VALUES (v_demande_id, v_pen_id, 5.000)
        RETURNING id INTO v_pen_request_line_id;
    END IF;

    SELECT id INTO v_proforma_id
    FROM proformas WHERE libelle = 'TEST-RECEPTION-PROFORMA-001' LIMIT 1;
    IF v_proforma_id IS NULL THEN
        INSERT INTO proformas (libelle, id_fournisseur, id_demande, date_livraison, montant_total, prix_livraison, id_etat)
        VALUES ('TEST-RECEPTION-PROFORMA-001', v_supplier_id, v_demande_id, CURRENT_DATE, 29.00, 0.00, v_state_approved_id)
        RETURNING id INTO v_proforma_id;
    END IF;

    SELECT id INTO v_paper_proforma_line_id
    FROM proformas_filles WHERE id_proforma = v_proforma_id AND id_demande_fille = v_paper_request_line_id ORDER BY id LIMIT 1;
    IF v_paper_proforma_line_id IS NULL THEN
        INSERT INTO proformas_filles (id_proforma, id_demande_fille, prix_unitaire, montant_fille)
        VALUES (v_proforma_id, v_paper_request_line_id, 2.50, 25.00)
        RETURNING id INTO v_paper_proforma_line_id;
    END IF;

    SELECT id INTO v_pen_proforma_line_id
    FROM proformas_filles WHERE id_proforma = v_proforma_id AND id_demande_fille = v_pen_request_line_id ORDER BY id LIMIT 1;
    IF v_pen_proforma_line_id IS NULL THEN
        INSERT INTO proformas_filles (id_proforma, id_demande_fille, prix_unitaire, montant_fille)
        VALUES (v_proforma_id, v_pen_request_line_id, 0.80, 4.00)
        RETURNING id INTO v_pen_proforma_line_id;
    END IF;

    SELECT id INTO v_bon_commande_id FROM bons_commandes WHERE id_proforma = v_proforma_id;
    IF v_bon_commande_id IS NULL THEN
        INSERT INTO bons_commandes (libelle, id_proforma, id_etat)
        VALUES ('TEST-RECEPTION-BC-001', v_proforma_id, v_state_approved_id)
        RETURNING id INTO v_bon_commande_id;
    END IF;

    SELECT id INTO v_paper_order_line_id
    FROM bons_commandes_filles WHERE id_bon_commande = v_bon_commande_id AND id_proforma_fille = v_paper_proforma_line_id ORDER BY id LIMIT 1;
    IF v_paper_order_line_id IS NULL THEN
        INSERT INTO bons_commandes_filles (id_bon_commande, id_proforma_fille, qte, prix_unitaire, montant_fille)
        VALUES (v_bon_commande_id, v_paper_proforma_line_id, 10.000, 2.50, 25.00)
        RETURNING id INTO v_paper_order_line_id;
    END IF;

    SELECT id INTO v_pen_order_line_id
    FROM bons_commandes_filles WHERE id_bon_commande = v_bon_commande_id AND id_proforma_fille = v_pen_proforma_line_id ORDER BY id LIMIT 1;
    IF v_pen_order_line_id IS NULL THEN
        INSERT INTO bons_commandes_filles (id_bon_commande, id_proforma_fille, qte, prix_unitaire, montant_fille)
        VALUES (v_bon_commande_id, v_pen_proforma_line_id, 5.000, 0.80, 4.00)
        RETURNING id INTO v_pen_order_line_id;
    END IF;

    SELECT id INTO v_livraison_id
    FROM livraisons WHERE libelle = 'TEST-RECEPTION-BL-001' LIMIT 1;
    IF v_livraison_id IS NULL THEN
        INSERT INTO livraisons (libelle, id_bon_commande, date_livraison, id_etat)
        VALUES ('TEST-RECEPTION-BL-001', v_bon_commande_id, CURRENT_DATE, v_state_approved_id)
        RETURNING id INTO v_livraison_id;
    END IF;

    IF NOT EXISTS (SELECT 1 FROM livraisons_filles WHERE id_livraison = v_livraison_id AND id_bon_commande_fille = v_paper_order_line_id) THEN
        INSERT INTO livraisons_filles (id_livraison, id_bon_commande_fille, qte)
        VALUES (v_livraison_id, v_paper_order_line_id, 10.000);
    END IF;

    IF NOT EXISTS (SELECT 1 FROM livraisons_filles WHERE id_livraison = v_livraison_id AND id_bon_commande_fille = v_pen_order_line_id) THEN
        INSERT INTO livraisons_filles (id_livraison, id_bon_commande_fille, qte)
        VALUES (v_livraison_id, v_pen_order_line_id, 5.000);
    END IF;
END $$;

-- La réception n'est pas créée ici : elle doit être faite depuis /receptions.

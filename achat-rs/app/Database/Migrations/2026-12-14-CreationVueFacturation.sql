-- Vue de rapprochement entre les détails de réception, le produit, le prix
-- unitaire du proforma et les frais de livraison du proforma associé au bon
-- de commande.
--
-- Une ligne de cette vue représente un détail de réception
-- (receptions_filles_details). Les détails sans anomalie (id_anomalie IS NULL)
-- sont ceux qui peuvent être facturés. Le script est rejouable.

CREATE OR REPLACE VIEW vue_facturation_lignes AS
SELECT
    rfd.id                       AS id_reception_detail,
    rfd.id_reception_fille,
    r.id                         AS id_reception,
    r.date_reception,
    rf.id_livraison_fille,
    lf.id                        AS id_livraison,
    l.libelle                    AS livraison,
    bcf.id                       AS id_bon_commande_fille,
    bc.id                        AS id_bon_commande,
    bc.libelle                   AS bon_commande,
    pf.id                        AS id_proforma_fille,
    p.id                         AS id_proforma,
    p.libelle                    AS proforma,
    COALESCE(p.prix_livraison, 0) AS prix_livraison,
    df.id                        AS id_demande_fille,
    d.id                         AS id_demande,
    d.libelle                    AS demande,
    pr.id                        AS id_produit,
    pr.libelle                   AS produit,
    rfd.quantite                 AS quantite,
    pf.prix_unitaire             AS prix_unitaire,
    ROUND(rfd.quantite * pf.prix_unitaire, 2) AS montant_ligne,
    rfd.id_etat,
    eg.libelle                   AS etat_detail,
    rfd.id_anomalie,
    a.libelle                    AS anomalie,
    u.id                         AS id_fournisseur,
    u.nom                        AS fournisseur
FROM receptions_filles_details rfd
JOIN receptions_filles       rf  ON rf.id  = rfd.id_reception_fille
JOIN receptions              r   ON r.id   = rf.id_reception
JOIN livraisons_filles       lf  ON lf.id  = rf.id_livraison_fille
JOIN livraisons              l   ON l.id   = lf.id_livraison
JOIN bons_commandes_filles   bcf ON bcf.id = lf.id_bon_commande_fille
JOIN bons_commandes          bc  ON bc.id  = bcf.id_bon_commande
JOIN proformas               p   ON p.id   = bc.id_proforma
JOIN proformas_filles        pf  ON pf.id  = bcf.id_proforma_fille
JOIN demandes_filles         df  ON df.id  = pf.id_demande_fille
JOIN demandes                d   ON d.id   = df.id_demande
JOIN produits                pr  ON pr.id  = df.id_produit
JOIN etat_global             eg  ON eg.id  = rfd.id_etat
LEFT JOIN anomalies          a   ON a.id   = rfd.id_anomalie
JOIN utilisateurs            u   ON u.id   = p.id_fournisseur;

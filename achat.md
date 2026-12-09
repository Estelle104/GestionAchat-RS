

--------------------


# Table
(ny id_fournisseur = id_utilisateur ihany fa de type fournisseur fotsiny )

- **Type_utilisateur** : id, libelle, desc (entreprise, fournisseur) 
- **Role_utilisateur** : id, libelle, desc (dg, finance, stock, manager )
- **Utilisateur** : id, nom, email, mdp, id_type_utilisateur , id_role

- **Categorie** : id, libelle, desc
- **Produit** : id, libelle, id_categorie

- **Etat_global** : id, libelle, desc (cree, approuve, refuse, annule, cloture(/envoye), (poour les produits ) disponible, quarantaine)

- **Type_validation** : id, libelle, desc (finance, stock)

(ity ilay a valider par l'entreprise, creer-n'ny entreprise)
- **demande** : id, id_demandeur, libelle, date_creation, desc, id_etat, date_envoye, date_livraison (ex : type_validation = finance, etat = approuve)
- **demande_fille** : id, id_demande, id_produit, qte

- **Validation_demande** : id, id_demande ,id_utilisateur ,id_type_validation ,id_etat, date_validation ,commentaire

( ity ilay alefa any amin'ny fournisseur )
- **Proforma** : id, libelle, date_creation, id_fournisseur, id_demande, date_livraison, date_echeance_paiement, montant_total, prix_livraison, id_etat 

*(au debut, seule : "id, libelle, date_creation, id_fournisseur, id_demande" ont de valeur, puis ensuite, les fournisseurs remplissent le reste)*

- **Proforma_fille** : id, id_proforma, id_demande_fille, prix_unitaire, montant_fille

- **Bon_commande** :id, libelle, id_proforma, date_creation, id_etat

- **Bon_commande_fille** : id, id_bon_commande, id_proforma_fille, qte, prix_unitaire, montant_fille


(creer-n'ny fournisseur)
- **Livraison** : id, libelle, id_bon_commande, date_creation, date_livraison, id_etat
- **Livraison_fille** : id, id_livraison, id_bon_commande_fille, qte


- **Anomalie** : id, libelle, desc

(creer-n'ny enteprise)
- **Reception** : id, id_livraison, date_reception, id_etat
- **Reception_fille** : id, id_reception, id_livraison_fille, quantite_recu
- **Reception_fille_details** : id, id_reception_fille, quantite, id_etat, id_anomalie

(produit averina raha misy anomalie na tsy mifanaraka)
- **Retour** : id, id_reception, id_etat, date_retour
- **Retour_fille** : id, id_retour, id_reception_fille_details, qte_retour

(automatique apres validatoin de la reception)
- **Facture** : id , id_reception , date , somme_total , id_etat
- **Facture_fille** : id , id_facture , id_reception_fille_details , qte , montant_fille 

<!-- (miova au niveua fournisseur au moment de livraison) -->
(on ne gere pas le cote fournisseur )
(miova au niveua entreprise au moment de reception)
(avy amty no i-valider-na anle place de stock)
- **Stock** : id , id_produit , qte , id_etat 
- **Mouvement_stock** : id , id_stock , date , qte

- **Type_mouvement** : id, libelle, desc

(avy amty no i-valider-na ny budget)
- **Caisse** : id , libelle , desc , montant (cumul d'argent entrant)
- **Mouvement_caisse** : id, id_caisse,  id_type_mouvement, montant, date_mouvement, commentaire

- **Type_Paiement** : id, libelle,  desc
- **Payement** : id , id_caisse , id_facture , montant , date, id_type_paiement

- **Budget**: id, libelle, montant_initial, montant_engage, montant_depense
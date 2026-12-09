

--------------------


# Table
(ny id_fournisseur = id_utilisateur ihany fa de type fournisseur fotsiny )

- **Type_utilisateur** : id, libelle, desc (entreprise, fournisseur) 
- **Role_utilisateur** : id, libelle, desc (simple, dg, )
- **Utilisateur** : id, nom, email, mdp, id_type_utilisateur , id_role
- **Categorie** : id, libelle, desc
- **Produit** : id, libelle, id_categorie
- **Etat_global** : id, libelle, desc (cree, approuve, refuse, annule, cloture(/envoye) , quarantaine , disponible)

- **Type_validation** : id, libelle, desc (finance, stock )

(ity ilay a valider par l'entreprise, creer-n'ny entreprise)
- **Commande** : id, id_demandeur, libelle, desc, id_type_validation, id_etat, date_envoye, date_livraison (ex : type_validation = finance, etat = approuve)
- **Commande_fille** : id, id_commande, id_produit, qte

- **Histo_commande** : id, id_commande, id_etat_commande, date_modif, commentaire

( ity ilay alefa any amin'ny fournisseur )
- **Proforma** : id, libelle, date_creation, id_fournisseur, demandeur, id_commande, date_livraison, date_echeance_paiement, montant_total, prix_livraison, id_etat (au debut, seule : "id, libelle, date_creation, id_fournisseur, demandeur, id_commande" ont de valeur, puis ensuite, les fournisseurs remplissent le reste)
- **Proforma_fille** : id, id_proforma, id_commande_fille, prix_unitaire, montant_fille

(creer-n'ny fournisseur)
- **Livraison** : id, libelle, id_proforma, date_creation, date_livraison, id_etat
- **Livraison_fille** : id, id_livraison, id_commande_fille, qte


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
- **Facture_fille** : id , id_facture , id_reception_fille , qte , montant_fille 

(miova au niveua fournisseur au moment de livraison)
(miova au niveua entreprise au moment de reception)
(avy amty no i-valider-na anle place de stock)
- **Stock** : id , id_produit , qte , id_etat, id_fournisseur, id_entreprise
- **Mouvement_stock** : id , id_stock , date , qte

(avy amty no i-valider-na ny budget)
- **Caisse** : id , libelle , desc , montant (cumul d'argent entrant)
- **Type_Paiement** : id, libelle,  desc
- **Payement** : id , id_caisse , id_facture , montant , date, id_type_paiement
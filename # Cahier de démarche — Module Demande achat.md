# Cahier de démarche — Module Demande d'achat

**Projet :** Application de gestion des achats  
**Module :** Demande d'achat  
**Version :** 1.0

---

## 1. Objectif

Développer un module permettant à un chef de département de créer, consulter, modifier et supprimer une demande d'achat contenant un ou plusieurs produits et leurs quantités.

L'objectif est de permettre aux départements de l'entreprise d'exprimer leurs besoins en matériel ou en produits à travers des demandes structurées.

**Périmètre :** ce module concerne uniquement la gestion des demandes d'achat. Le processus de validation et les étapes suivantes du processus d'achat ne sont pas inclus.

## 2. Tables utilisées

Les tables nécessaires au développement sont :

| Table | Rôle |
|---|---|
| `etat_global` | Définir l'état d'une demande. |
| `utilisateurs` | Identifier le créateur de la demande. |
| `produits` | Fournir la liste des produits disponibles. |
| `demandes` | Enregistrer les informations principales de la demande. |
| `demandes_filles` | Enregistrer les produits et leurs quantités demandées. |

### Relations entre les tables

- Un utilisateur peut créer plusieurs demandes d'achat.
- Une demande appartient à un seul utilisateur.
- Une demande contient une ou plusieurs lignes de produits.
- Chaque ligne de demande concerne un seul produit.

## 3. Organisation du formulaire

La page de création doit être composée de deux parties.

### A. Informations principales (demande mère)

Les champs à renseigner sont :

- Libellé de la demande.
- Description.
- Date de livraison souhaitée.

L'identifiant du demandeur est récupéré automatiquement depuis la session de l'utilisateur connecté.

L'état initial est attribué automatiquement par le système : `Cree`.

### B. Produits demandés (demandes filles)

Créer un formulaire dynamique permettant d'ajouter plusieurs lignes de produits.

Chaque ligne contient :

- Produit.
- Quantité demandée.

Fonctionnalités attendues :

- Ajouter une nouvelle ligne.
- Supprimer une ligne.
- Modifier une quantité.
- Sélectionner un produit disponible.

Une demande doit obligatoirement contenir au moins une ligne avant son enregistrement.

## 4. Organisation des fonctions

### A. `validateDataDemande($data)`

**Responsabilité :** contrôler les données de la demande principale.

Vérifications :

- Le libellé est obligatoire.
- Le libellé respecte la longueur autorisée.
- La description respecte les contraintes définies.
- La date de livraison est valide.

Cette fonction ne réalise aucune insertion en base de données.

### B. `validateDataDemandeFille($data)`

**Responsabilité :** contrôler les lignes de produits demandés.

Vérifications :

- Au moins une ligne de produit doit être présente.
- Chaque ligne doit contenir un produit.
- Le produit doit exister dans la base de données.
- La quantité doit être strictement supérieure à zéro.
- Les lignes doivent respecter les contraintes définies.

Cette fonction ne réalise aucune insertion en base de données.

### C. `insertDemandes($data)`

**Responsabilité :** enregistrer la demande principale.

Fonctionnement :

1. Appeler `validateDataDemande($data)`.
2. Vérifier les résultats de validation.
3. Insérer la demande dans la table `demandes`.
4. Définir automatiquement son état initial à `Cree`.
5. Récupérer et retourner l'identifiant de la demande créée.

### D. `insertDemandeFille($data, $id_demande)`

**Responsabilité :** enregistrer les produits de la demande.

Fonctionnement :

1. Appeler `validateDataDemandeFille($data)`.
2. Vérifier les résultats de validation.
3. Insérer toutes les lignes dans `demandes_filles`.
4. Associer chaque ligne à l'identifiant de la demande mère.

### E. `createDemande($dataMere, $dataFilles)`

**Responsabilité :** coordonner toute la création de la demande.

C'est la fonction principale qui orchestre les différentes opérations.

Fonctionnement :

1. Commencer une transaction SQL.
2. Appeler `insertDemandes($dataMere)`.
3. Récupérer l'identifiant de la demande créée.
4. Appeler `insertDemandeFille($dataFilles, $id_demande)`.
5. Vérifier le résultat de toutes les insertions.
6. Effectuer `COMMIT` si toutes les opérations réussissent.
7. Effectuer `ROLLBACK` en cas d'erreur.

**Important :** seule la fonction `createDemande()` gère la transaction. Les fonctions d'insertion ne doivent pas démarrer ou valider leurs propres transactions.

## 5. Parcours utilisateur (UserFlow)

### Étape 1 : Accéder au formulaire

Le chef de département accède à la page de création d'une demande d'achat.

Il renseigne :

- Les informations principales de la demande.
- Les produits souhaités.
- Les quantités demandées.

### Étape 2 : Contrôler les données

Lorsque l'utilisateur clique sur le bouton « Enregistrer » :

- Contrôler les informations principales.
- Contrôler les produits sélectionnés.
- Vérifier les quantités.
- Vérifier qu'au moins une ligne de produit existe.

À cette étape, aucune donnée n'est enregistrée dans la base de données.

Si les données sont invalides, afficher les erreurs correspondantes sur le formulaire.

### Étape 3 : Afficher la fiche de confirmation

Si toutes les données sont valides, afficher une page récapitulative de la demande.

Cette page présente :

- Les informations principales.
- Le demandeur.
- La date de livraison souhaitée.
- La liste des produits.
- Les quantités demandées.

L'utilisateur peut :

- Vérifier les informations.
- Revenir au formulaire pour effectuer des modifications.
- Confirmer définitivement la création.

### Étape 4 : Confirmer la création

Lorsque l'utilisateur clique sur « Valider » :

1. Appeler `createDemande($dataMere, $dataFilles)`.
2. Effectuer une nouvelle validation côté serveur.
3. Insérer la demande mère.
4. Insérer toutes les demandes filles.
5. Valider la transaction SQL si tout est correct.

En cas d'erreur, annuler toute la transaction.

### Étape 5 : Afficher le résultat

Si la création réussit :

- Afficher un message de confirmation.
- Afficher la fiche de la demande enregistrée.
- Afficher son identifiant.
- Afficher son état actuel.

## 6. Règles de gestion

1. Une demande d'achat possède initialement l'état `Cree`.
2. Une demande d'achat contient une ou plusieurs lignes de demande.
3. Chaque ligne doit obligatoirement préciser un produit et une quantité demandée.
4. La quantité demandée doit être strictement positive.
5. Une demande doit contenir au moins une ligne avant de pouvoir être enregistrée.
6. Chaque demande conserve l'identité de son créateur.
7. Un utilisateur ne peut consulter ou modifier que les demandes autorisées par son rôle.
8. Le créateur peut modifier ou supprimer sa demande, sous réserve des autorisations définies.
9. L'état initial est attribué automatiquement par le système.
10. Toutes les lignes d'une demande doivent être enregistrées avec leur demande mère dans une seule transaction SQL.

## 7. Sécurité et contrôles

Les contrôles doivent être effectués côté serveur.

Points importants :

- Ne jamais récupérer librement l'identifiant du demandeur depuis le formulaire.
- Utiliser l'identifiant de l'utilisateur connecté.
- Vérifier l'existence des produits dans la base de données.
- Vérifier les quantités avant insertion.
- Vérifier les autorisations avant toute consultation, modification ou suppression.
- Ne pas faire confiance uniquement aux contrôles effectués dans l'interface utilisateur.
- Utiliser des requêtes préparées pour éviter les injections SQL.

## 8. Résumé de l'architecture

```text
createDemande($dataMere, $dataFilles)
    |
    |-- BEGIN TRANSACTION
    |
    |-- insertDemandes($dataMere)
    |       |
    |       |-- validateDataDemande($data)
    |       |
    |       |-- INSERT demandes
    |       |
    |       |-- Retourner id_demande
    |
    |-- insertDemandeFille($dataFilles, $id_demande)
    |       |
    |       |-- validateDataDemandeFille($data)
    |       |
    |       |-- INSERT demandes_filles
    |
    |-- Si tout est correct :
    |       |
    |       |-- COMMIT
    |
    |-- En cas d'erreur :
            |
            |-- ROLLBACK
```

## 9. Résultat attendu

À la fin du développement, le chef de département doit pouvoir :

- Créer une nouvelle demande d'achat.
- Ajouter plusieurs produits à une même demande.
- Définir les quantités souhaitées.
- Vérifier les informations avant confirmation.
- Enregistrer définitivement sa demande.
- Consulter les demandes auxquelles il est autorisé à accéder.
- Modifier ses demandes selon les règles d'accès.
- Supprimer ses demandes selon les règles d'accès.

## 10. Limites du module

Les fonctionnalités suivantes ne font pas partie de cette première version :

- Validation par le responsable du stock.
- Validation par le responsable financier.
- Validation par le Directeur Général.
- Refus et clôture des demandes.
- Gestion des fournisseurs.
- Gestion des devis.
- Gestion des bons de commande.
- Gestion des réceptions.
- Gestion des factures.

**Conclusion :** ce module constitue la première étape du processus de gestion des achats de l'entreprise. Il permet de centraliser les besoins des différents départements et de conserver des demandes structurées, cohérentes et traçables.
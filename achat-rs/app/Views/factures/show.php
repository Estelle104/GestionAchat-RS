<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<div class="demandes-heading">
    <div>
        <h2>Facture n°<?= esc($facture['id']) ?></h2>
        <p>Émise le <?= esc(date('d/m/Y', strtotime($facture['date']))) ?> pour la réception R-<?= esc($facture['id_reception']) ?>.</p>
    </div>
    <a class="button button-secondary" href="<?= site_url('factures') ?>">Retour</a>
    <?php if (strtolower((string) ($roleUtilisateur ?? '')) === 'finance' && $facture['etat'] === 'Créé'): ?>
        <a class="button button-primary" href="<?= site_url('factures/' . $facture['id'] . '/payer') ?>">Payer</a>
    <?php endif; ?>
</div>

<?php if (! empty($success)): ?>
    <div class="notice notice-success" role="status"><?= esc($success) ?></div>
<?php endif; ?>
<?php foreach (($errors ?? []) as $error): ?>
    <div class="notice notice-error" role="alert"><?= esc($error) ?></div>
<?php endforeach; ?>

<section class="content-card">
    <div class="card-header">
        <h3>Informations</h3>
    </div>
    <div class="card-body">
        <p><strong>Fournisseur :</strong> <?= esc($facture['fournisseur']) ?></p>
        <p><strong>Demande :</strong> <?= esc($facture['demande']) ?></p>
        <p><strong>Proforma :</strong> <?= esc($facture['proforma']) ?></p>
        <p><strong>Bon de commande :</strong> <?= esc($facture['bon_commande']) ?></p>
        <p><strong>Bon de livraison :</strong> <?= esc($facture['livraison']) ?></p>
        <p><strong>Réception :</strong> R-<?= esc($facture['id_reception']) ?> du <?= esc(date('d/m/Y', strtotime($facture['date_reception']))) ?></p>
        <p><strong>État :</strong> <?= esc($facture['etat']) ?></p>
    </div>

    <div class="card-header">
        <h3>Produits facturés</h3>
    </div>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Produit</th>
                    <th>Quantité</th>
                    <th>Prix unitaire</th>
                    <th>Montant</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($facture['lignes'] as $ligne): ?>
                    <tr>
                        <td><?= esc($ligne['produit']) ?></td>
                        <td><?= esc(number_format((float) $ligne['qte'], 3, ',', ' ')) ?></td>
                        <td><?= esc(number_format((float) $ligne['prix_unitaire'], 2, ',', ' ')) ?></td>
                        <td><?= esc(number_format((float) $ligne['montant_fille'], 2, ',', ' ')) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="card-body">
        <p><strong>Montant des produits :</strong> <?= esc(number_format((float) $facture['total_produits'], 2, ',', ' ')) ?></p>
        <p><strong>Frais de livraison :</strong> <?= esc(number_format((float) $facture['frais_livraison'], 2, ',', ' ')) ?></p>
        <p><strong>Total général :</strong> <?= esc(number_format((float) $facture['somme_total'], 2, ',', ' ')) ?></p>
    </div>
</section>

<?= $this->endSection() ?>

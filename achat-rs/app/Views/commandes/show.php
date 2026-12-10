<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="demandes-heading">
    <div>
        <h2>
            <?= esc($commande['libelle']) ?>
        </h2>
        <p>Bon de commande n°
            <?= esc($commande['id']) ?>
        </p>
    </div><a class="button button-secondary" href="<?= site_url('commandes') ?>">Retour</a>
</div>
<?php if ($success): ?>
<div class="notice notice-success">
    <?= esc($success) ?>
</div>
<?php endif; ?>
<section class="content-card">
    <div class="card-body">
        <p><strong>Fournisseur :</strong>
            <?= esc($commande['fournisseur']) ?>
        </p>
        <p><strong>Demande :</strong>
            <?= esc($commande['demande']) ?>
        </p>
        <p><strong>Proforma :</strong>
            <?= esc($commande['proforma']) ?>
        </p>
        <p><strong>État :</strong>
            <?= esc($commande['etat']) ?>
        </p>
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
                <?php foreach ($commande['lignes'] as $ligne): ?>
                <tr>
                    <td>
                        <?= esc($ligne['produit']) ?>
                    </td>
                    <td>
                        <?= esc($ligne['qte']) ?>
                    </td>
                    <td>
                        <?= esc($ligne['prix_unitaire']) ?>
                    </td>
                    <td>
                        <?= esc($ligne['montant_fille']) ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="card-body">
        <p><strong>Montant des produits :</strong>
            <?= esc(number_format((float) $commande['montant_total'], 2, ',', ' ')) ?>
        </p>
        <p><strong>Frais de livraison :</strong>
            <?= esc(number_format((float) ($commande['prix_livraison'] ?? 0), 2, ',', ' ')) ?>
        </p>
        <p><strong>Total général :</strong>
            <?= esc(number_format((float) $commande['montant_total'] + (float) ($commande['prix_livraison'] ?? 0), 2, ',', ' ')) ?>
        </p>
    </div>
</section>
<?= $this->endSection() ?>
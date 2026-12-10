<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<div class="demandes-heading">
    <div>
        <h2>Stock</h2>
        <p>Consultez les quantités disponibles et les produits placés en quarantaine.</p>
    </div>
</div>

<section class="content-card">
    <?php if (empty($stocks)): ?>
        <div class="empty-state">
            <h3>Aucun stock enregistré</h3>
            <p>Les produits réceptionnés apparaîtront ici.</p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Produit</th>
                        <th>Quantité</th>
                        <th>État</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($stocks as $stock): ?>
                        <tr>
                            <td><strong><?= esc($stock['produit']) ?></strong></td>
                            <td><?= esc(number_format((float) $stock['qte'], 0, '.', ' ')) ?></td>
                            <td><span class="status-badge"><?= esc($stock['etat']) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?= $this->endSection() ?>

<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<div class="demandes-heading">
    <div>
        <h2>Factures</h2>
        <p>Les factures sont générées automatiquement à la clôture d’une réception.</p>
    </div>
</div>

<?php if (! empty($success)): ?>
    <div class="notice notice-success" role="status"><?= esc($success) ?></div>
<?php endif; ?>
<?php foreach (($errors ?? []) as $error): ?>
    <div class="notice notice-error" role="alert"><?= esc($error) ?></div>
<?php endforeach; ?>

<section class="content-card">
    <?php if (empty($factures)): ?>
        <div class="empty-state">
            <h3>Aucune facture</h3>
            <p>Les factures créées lors de la clôture des réceptions apparaîtront ici.</p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Facture</th>
                        <th>Date</th>
                        <th>Réception</th>
                        <th>Bon de livraison</th>
                        <th>Fournisseur</th>
                        <th>Montant</th>
                        <th>État</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($factures as $facture): ?>
                        <tr>
                            <td>F-<?= esc($facture['id']) ?></td>
                            <td><?= esc(date('d/m/Y', strtotime($facture['date']))) ?></td>
                            <td>R-<?= esc($facture['id_reception']) ?></td>
                            <td><?= esc($facture['livraison']) ?></td>
                            <td><?= esc($facture['fournisseur']) ?></td>
                            <td><?= esc(number_format((float) $facture['somme_total'], 2, ',', ' ')) ?></td>
                            <td><?= esc($facture['etat']) ?></td>
                            <td>
                                <a class="table-link" href="<?= site_url('factures/' . $facture['id']) ?>">Voir</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?= $this->endSection() ?>

<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<div class="demandes-heading">
    <div>
        <h2>Réceptions</h2>
        <p>Sélectionnez un bon de livraison pour contrôler les produits et les quantités reçus.</p>
    </div>
</div>

<?php if (! empty($success)): ?>
    <div class="notice notice-success" role="status"><?= esc($success) ?></div>
<?php endif; ?>
<?php foreach (($errors ?? []) as $error): ?>
    <div class="notice notice-error" role="alert"><?= esc($error) ?></div>
<?php endforeach; ?>

<section class="content-card">
    <?php if (empty($livraisons)): ?>
        <div class="empty-state">
            <h3>Aucun bon de livraison disponible</h3>
            <p>Les bons de livraison transmis par les fournisseurs apparaîtront ici.</p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Bon de livraison</th>
                        <th>Bon de commande</th>
                        <th>Date de livraison</th>
                        <th>État</th>
                        <th>Lignes restantes</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($livraisons as $livraison): ?>
                        <tr>
                            <td><strong><?= esc($livraison['libelle']) ?></strong></td>
                            <td><?= esc($livraison['bon_commande'] ?? '—') ?></td>
                            <td><?= empty($livraison['date_livraison']) ? '—' : esc(date('d/m/Y', strtotime($livraison['date_livraison']))) ?></td>
                            <td><span class="status-badge"><?= esc($livraison['etat'] ?? 'À réceptionner') ?></span></td>
                            <td><?= esc($livraison['nombre_lignes_restantes'] ?? 0) ?></td>
                            <td class="table-actions">
                                <?php if (! empty($livraison['a_reception'])): ?>
                                    <a class="button button-secondary" href="<?= site_url('receptions/fiche/' . $livraison['id']) ?>">Voir la fiche</a>
                                <?php endif; ?>
                                <?php if ((int) ($livraison['nombre_lignes_restantes'] ?? 0) > 0): ?>
                                    <a class="button button-primary" href="<?= site_url('receptions/nouvelle/' . $livraison['id']) ?>">Réceptionner</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?= $this->endSection() ?>

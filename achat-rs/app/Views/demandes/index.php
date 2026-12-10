<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<div class="demandes-heading">
    <div>
        <h2>Mes demandes d’achat</h2>
        <p>Consultez et gérez les demandes que vous avez créées.</p>
    </div>
    <a class="button button-primary" href="<?= site_url('demandes/nouvelle') ?>">+ Nouvelle demande</a>
</div>

<?php if (! empty($success)): ?>
    <div class="notice notice-success" role="status"><?= esc($success) ?></div>
<?php endif; ?>

<?php foreach ($errors as $error): ?>
    <div class="notice notice-error" role="alert"><?= esc($error) ?></div>
<?php endforeach; ?>

<section class="content-card">
    <?php if ($demandes === []): ?>
        <div class="empty-state">
            <h3>Aucune demande pour le moment</h3>
            <p>Créez une demande pour enregistrer les besoins de votre département.</p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Libellé</th>
                        <th>Créée le</th>
                        <th>Livraison souhaitée</th>
                        <th>Produits</th>
                        <th>État</th>
                        <th><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($demandes as $demande): ?>
                        <tr>
                            <td><strong><?= esc($demande['libelle']) ?></strong></td>
                            <td><?= esc(date('d/m/Y', strtotime($demande['date_creation']))) ?></td>
                            <td><?= empty($demande['date_livraison']) ? '—' : esc(date('d/m/Y', strtotime($demande['date_livraison']))) ?></td>
                            <td><?= esc($demande['nombre_lignes']) ?></td>
                            <td><span class="status-badge"><?= esc($demande['etat']) ?></span></td>
                            <td><a class="table-link" href="<?= site_url('demandes/' . $demande['id']) ?>">Voir</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?= $this->endSection() ?>

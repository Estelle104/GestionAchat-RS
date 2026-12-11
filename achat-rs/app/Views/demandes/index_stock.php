<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<div class="demandes-heading">
    <div>
        <h2>Demandes d’achat à traiter</h2>
        <p>Liste des demandes au statut « Créé ».</p>
    </div>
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
            <h3>Aucune demande à traiter</h3>
            <p>Il n’existe actuellement aucune demande au statut « Créé ».</p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Demandeur</th>
                        <th>Libellé</th>
                        <th>Créée le</th>
                        <th>Livraison souhaitée</th>
                        <th>Produits</th>
                        <th>État</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($demandes as $demande): ?>
                        <tr>
                            <td><?= esc($demande['demandeur']) ?></td>
                            <td><strong><?= esc($demande['libelle']) ?></strong></td>
                            <td><?= esc(date('d/m/Y', strtotime($demande['date_creation']))) ?></td>
                            <td><?= empty($demande['date_livraison']) ? '—' : esc(date('d/m/Y', strtotime($demande['date_livraison']))) ?></td>
                            <td><?= esc($demande['nombre_lignes']) ?></td>
                            <td><span class="status-badge"><?= esc($demande['etat']) ?></span></td>
                            <td>
                                <div class="table-actions">
                                    <a class="table-link" href="<?= site_url('demandes/' . $demande['id']) ?>">Voir</a>
                                    <button
                                        class="button button-icon button-approve"
                                        type="button"
                                        data-validation-trigger
                                        data-validation-url="<?= esc(site_url('demandes/' . $demande['id'] . '/approuver'), 'attr') ?>"
                                        data-validation-decision="approve"
                                        aria-label="Approuver la demande"
                                    >✓</button>
                                    <button
                                        class="button button-icon button-refuse"
                                        type="button"
                                        data-validation-trigger
                                        data-validation-url="<?= esc(site_url('demandes/' . $demande['id'] . '/refuser'), 'attr') ?>"
                                        data-validation-decision="refuse"
                                        aria-label="Refuser la demande"
                                    >✕</button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?= $this->include('demandes/partials/validation_dialog') ?>

<?= $this->endSection() ?>

<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<div class="demandes-heading">
    <div>
        <h2><?= esc($demande['libelle']) ?></h2>
        <p>Détail de la demande n°<?= esc($demande['id']) ?></p>
    </div>
    <a class="button button-secondary" href="<?= site_url('demandes') ?>">
        <?= ($estResponsableValidation ?? false) ? 'Retour aux demandes à traiter' : 'Retour à mes demandes' ?>
    </a>
</div>

<?php if (! empty($success)): ?>
    <div class="notice notice-success" role="status"><?= esc($success) ?></div>
<?php endif; ?>
<?php foreach ($errors as $error): ?>
    <div class="notice notice-error" role="alert"><?= esc($error) ?></div>
<?php endforeach; ?>

<section class="content-card">
    <div class="card-header"><h3>Informations principales</h3></div>
    <div class="card-body detail-grid">
        <div><span class="detail-label">Demandeur</span><strong><?= esc($demande['demandeur'] ?? session()->get('user_name')) ?></strong></div>
        <div><span class="detail-label">État</span><strong><span class="status-badge"><?= esc($demande['etat']) ?></span></strong></div>
        <div><span class="detail-label">Date de création</span><strong><?= esc(date('d/m/Y H:i', strtotime($demande['date_creation']))) ?></strong></div>
        <div><span class="detail-label">Livraison souhaitée</span><strong><?= empty($demande['date_livraison']) ? 'Non précisée' : esc(date('d/m/Y', strtotime($demande['date_livraison']))) ?></strong></div>
        <div class="form-field-wide"><span class="detail-label">Description</span><p><?= nl2br(esc($demande['description'] ?? '—')) ?></p></div>
    </div>

    <?php if ($peutValider ?? false): ?>
        <div class="form-actions">
            <button
                class="button button-primary"
                type="button"
                data-validation-trigger
                data-validation-url="<?= esc(site_url('demandes/' . $demande['id'] . '/approuver'), 'attr') ?>"
                data-validation-decision="approve"
            >✓ Accepter</button>
            <button
                class="button button-danger"
                type="button"
                data-validation-trigger
                data-validation-url="<?= esc(site_url('demandes/' . $demande['id'] . '/refuser'), 'attr') ?>"
                data-validation-decision="refuse"
            >✕ Refuser</button>
        </div>
    <?php endif; ?>

    <div class="card-header"><h3>Produits demandés</h3></div>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>Produit</th><th>Catégorie</th><th>Quantité</th></tr></thead>
            <tbody>
                <?php foreach ($lignes as $ligne): ?>
                    <tr>
                        <td><?= esc($ligne['produit']) ?></td>
                        <td><?= esc($ligne['categorie']) ?></td>
                        <td><?= esc($ligne['qte']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php if (! empty($peutGenererProforma)): ?>
        <div class="form-actions">
            <a class="button button-primary" href="<?= site_url('proformas/generer/' . $demande['id']) ?>">
                Générer les proformas
            </a>
        </div>
    <?php elseif (! empty($proformaSelection)): ?>
        <div class="card-body form-note">
            Une offre a été sélectionnée par le DG pour cette demande
            (<a class="table-link" href="<?= site_url('proformas') ?>">consulter les proformas</a>).
        </div>
    <?php elseif (! empty($proformaCount)): ?>
        <div class="card-body form-note">
            Les proformas de cette demande ont déjà été générés
            (<a class="table-link" href="<?= site_url('proformas') ?>">consulter les proformas</a>).
        </div>
    <?php endif; ?>

    <?php if ($peutModifier): ?>
        <div class="form-actions">
            <a class="button button-secondary" href="<?= site_url('demandes/' . $demande['id'] . '/modifier') ?>">Modifier</a>
            <form action="<?= site_url('demandes/' . $demande['id'] . '/annuler') ?>" method="post"
                onsubmit="return confirm('Annuler cette demande ? Elle ne sera pas supprimée.');">
                <?= csrf_field() ?>
                <button type="submit" class="button button-danger">Annuler la demande</button>
            </form>
        </div>
    <?php endif; ?>

</section>

<?php if ($peutValider ?? false): ?>
    <?= $this->include('demandes/partials/validation_dialog') ?>
<?php endif; ?>

<?= $this->endSection() ?>

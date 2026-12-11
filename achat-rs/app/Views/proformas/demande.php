<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<?php
$hasFilters = ($filters['q'] ?? '') !== ''
    || ! empty($filters['date_debut'])
    || ! empty($filters['date_fin']);
$formatDate = static function ($date): string {
    return empty($date) ? '—' : date('d/m/Y', strtotime((string) $date));
};
$peutGenerer = $canGenerate
    && $demande['etat'] === 'Clôturé'
    && $proformaActiveCount === 0
    && ! $proformaSelection;
$peutComparer = $canDecide && ($proformaActiveCount > 0 || $proformaSelection);
?>

<div class="demandes-heading">
    <div>
        <h2>Proformas de la demande</h2>
        <p><?= esc($demande['libelle']) ?> — demande n°<?= esc($demande['id']) ?></p>
    </div>
    <div class="heading-actions">
        <?php if ($peutComparer): ?>
            <a class="button button-secondary"
                href="<?= site_url('proformas/comparer/' . $demande['id']) ?>">
                <?= $proformaSelection ? 'Voir la décision' : 'Comparer les offres' ?>
            </a>
        <?php endif; ?>
        <?php if ($peutGenerer): ?>
            <a class="button button-primary"
                href="<?= site_url('proformas/generer/' . $demande['id']) ?>">Générer les proformas</a>
        <?php endif; ?>
        <a class="button button-secondary" href="<?= site_url('proformas') ?>">Retour aux demandes</a>
    </div>
</div>

<?php if (! empty($success)): ?>
    <div class="notice notice-success" role="status"><?= esc($success) ?></div>
<?php endif; ?>
<?php foreach (($errors ?? []) as $error): ?>
    <div class="notice notice-error" role="alert"><?= esc($error) ?></div>
<?php endforeach; ?>

<section class="content-card proforma-section">
    <div class="card-header"><h3>Contexte de la demande</h3></div>
    <div class="card-body detail-grid">
        <div><span class="detail-label">Demandeur</span><strong><?= esc($demande['demandeur'] ?? '—') ?></strong></div>
        <div><span class="detail-label">État</span><strong><span class="status-badge"><?= esc($demande['etat']) ?></span></strong></div>
        <div><span class="detail-label">Créée le</span><strong><?= esc($formatDate($demande['date_creation'])) ?></strong></div>
        <div><span class="detail-label">Livraison souhaitée</span><strong><?= esc($formatDate($demande['date_livraison'])) ?></strong></div>
        <div><span class="detail-label">Lignes</span><strong><?= esc(count($lignes ?? [])) ?></strong></div>
        <div>
            <span class="detail-label">Proformas</span>
            <strong>
                <?= esc($proformaCount) ?>
                <?php if ($proformaActiveCount > 0): ?>
                    — <?= esc($proformaActiveCount) ?> en cours
                <?php endif; ?>
            </strong>
        </div>
        <?php if (! empty($demande['description'])): ?>
            <div class="form-field-wide">
                <span class="detail-label">Description</span>
                <p><?= nl2br(esc($demande['description'])) ?></p>
            </div>
        <?php endif; ?>
    </div>
</section>

<section class="content-card proforma-section">
    <div class="card-header">
        <h3>Proformas liés à cette demande</h3>
        <p class="form-note">Recherche par fournisseur ou proforma, filtre sur la date de rendu.</p>
    </div>

    <?= $this->include('proformas/_filters', [
        'filters' => $filters,
        'action' => site_url('proformas/demande/' . $demande['id']),
        'searchPlaceholder' => 'Fournisseur ou proforma…',
    ]) ?>

    <?php if ($proformas === []): ?>
        <div class="empty-state">
            <?php if ($hasFilters): ?>
                <h3>Aucun proforma ne correspond aux filtres</h3>
                <p>Modifiez la recherche ou la période sélectionnée.</p>
            <?php else: ?>
                <h3>Aucun proforma pour cette demande</h3>
                <p>Générez un lot de proformas pour consulter les fournisseurs.</p>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Proforma</th>
                        <th>Fournisseur</th>
                        <th>Date de rendu</th>
                        <th>Échéance de paiement</th>
                        <th>Montant total</th>
                        <th>État</th>
                        <th><span class="sr-only">Action</span></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($proformas as $proforma): ?>
                        <tr>
                            <td><strong><?= esc($proforma['libelle']) ?></strong></td>
                            <td><?= esc($proforma['fournisseur']) ?></td>
                            <td><?= empty($proforma['date_livraison'])
                                ? 'Non rendu'
                                : esc($formatDate($proforma['date_livraison'])) ?></td>
                            <td><?= esc($formatDate($proforma['date_echeance_paiement'])) ?></td>
                            <td><?= esc(number_format((float) ($proforma['montant_total'] ?? 0), 2, ',', ' ')) ?> Ar</td>
                            <td><span class="status-badge"><?= esc($proforma['etat']) ?></span></td>
                            <td><a class="table-link" href="<?= site_url('proformas/' . $proforma['id']) ?>">Voir</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?= $this->endSection() ?>

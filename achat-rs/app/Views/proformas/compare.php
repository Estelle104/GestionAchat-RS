<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<?php
$formatDate = static function ($date): string {
    return empty($date) ? '—' : date('d/m/Y', strtotime((string) $date));
};
$formatMoney = static function ($amount): string {
    return number_format((float) $amount, 2, ',', ' ') . ' Ar';
};
$scoreBar = static function (float $score): string {
    $percent = max(0, min(100, $score * 100));

    return '<div class="score-cell"><span>' . number_format($percent, 1, ',', ' ') . ' %</span>'
        . '<div class="score-bar"><span style="width:' . number_format($percent, 1, '.', '') . '%"></span></div></div>';
};
?>

<div class="demandes-heading">
    <div>
        <h2>Comparaison des offres</h2>
        <p><?= esc($comparison['demande']['libelle']) ?> — demande n°<?= esc($comparison['demande']['id']) ?></p>
    </div>
    <div class="table-actions">
        <a class="button button-secondary" href="<?= site_url('proformas/configuration') ?>">Configuration</a>
        <a class="button button-secondary" href="<?= site_url('proformas') ?>">Retour aux proformas</a>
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
        <div><span class="detail-label">Demandeur</span><strong><?= esc($comparison['demande']['demandeur'] ?? '—') ?></strong></div>
        <div><span class="detail-label">État de la demande</span><strong><span class="status-badge"><?= esc($comparison['demande']['etat']) ?></span></strong></div>
        <div><span class="detail-label">Date de besoin</span><strong><?= esc($formatDate($comparison['date_besoin'])) ?></strong></div>
        <div><span class="detail-label">Créée le</span><strong><?= esc($formatDate($comparison['demande']['date_creation'])) ?></strong></div>
        <div class="form-field-wide">
            <span class="detail-label">Description</span>
            <p><?= nl2br(esc($comparison['demande']['description'] ?? '—')) ?></p>
        </div>
    </div>
</section>

<?php if ($comparison['deja_decide']): ?>

    <?php $selection = $comparison['selection']; ?>

    <?php if ($selection['etat'] === 'Clôturé'): ?>
        <section class="content-card proforma-section compare-decision compare-decision-approved">
            <div class="card-header"><h3>Offre retenue</h3></div>
            <div class="card-body">
                <p>
                    Le DG a approuvé l’offre de <strong><?= esc($selection['fournisseur']) ?></strong>
                    pour un montant de <strong><?= esc($formatMoney($selection['montant_total'])) ?></strong>.
                    Le proforma est désormais <strong>clôturé</strong> et les autres offres ont été annulées.
                </p>
                <div class="detail-grid">
                    <div><span class="detail-label">Livraison prévue</span><strong><?= esc($formatDate($selection['date_livraison'])) ?></strong></div>
                    <div><span class="detail-label">Échéance de paiement</span><strong><?= esc($formatDate($selection['date_echeance_paiement'])) ?></strong></div>
                    <div><span class="detail-label">État</span><strong><span class="status-badge"><?= esc($selection['etat']) ?></span></strong></div>
                </div>
                <div class="form-actions">
                    <a class="button button-primary" href="<?= site_url('proformas/' . $selection['id']) ?>">Voir le proforma retenu</a>
                </div>
            </div>
        </section>
    <?php else: ?>
        <section class="content-card proforma-section compare-decision compare-decision-refused">
            <div class="card-header"><h3>Décision rendue</h3></div>
            <div class="card-body">
                <p>
                    Le DG a refusé l’offre de <strong><?= esc($selection['fournisseur']) ?></strong>.
                    Le proforma est passé à l’état <strong><?= esc($selection['etat']) ?></strong>
                    et la demande d’achat a été annulée.
                </p>
                <div class="form-actions">
                    <a class="button button-secondary" href="<?= site_url('proformas/' . $selection['id']) ?>">Voir le proforma</a>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <section class="content-card proforma-section">
        <div class="card-header"><h3>Historique de la consultation</h3></div>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Fournisseur</th>
                        <th>Montant total</th>
                        <th>Livraison</th>
                        <th>Échéance de paiement</th>
                        <th>État</th>
                        <th><span class="sr-only">Action</span></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($comparison['historique'] as $offre): ?>
                        <tr class="<?= $offre['id'] === $selection['id'] ? 'compare-best' : '' ?>">
                            <td><strong><?= esc($offre['fournisseur']) ?></strong></td>
                            <td><?= $offre['montant_total'] === null ? '—' : esc($formatMoney($offre['montant_total'])) ?></td>
                            <td><?= esc($formatDate($offre['date_livraison'])) ?></td>
                            <td><?= esc($formatDate($offre['date_echeance_paiement'])) ?></td>
                            <td><span class="status-badge"><?= esc($offre['etat']) ?></span></td>
                            <td><a class="table-link" href="<?= site_url('proformas/' . $offre['id']) ?>">Voir</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

<?php else: ?>

    <section class="content-card proforma-section">
        <div class="card-header">
            <h3>Offres comparées</h3>
            <p class="form-note">
                Pondération : prix <?= esc(number_format($comparison['poids']['prix'] * 100, 0, ',', ' ')) ?> %,
                délai de livraison <?= esc(number_format($comparison['poids']['delai'] * 100, 0, ',', ' ')) ?> %,
                échéance de paiement <?= esc(number_format($comparison['poids']['paiement'] * 100, 0, ',', ' ')) ?> %.
                Tous les proformas de la demande sont affichés dans un seul tableau. La recommandation du système est indiquée à titre informatif : vous êtes libre de sélectionner le proforma de votre choix.
            </p>
        </div>

        <?php if ($comparison['offres'] === []): ?>
            <div class="card-body">
                <p>
                    Aucun proforma actif n’est disponible pour cette demande.
                    <a class="table-link" href="<?= site_url('proformas/generer/' . $comparison['demande']['id']) ?>">
                        Générer un nouveau lot de proformas
                    </a>.
                </p>
            </div>
        <?php else: ?>
            <form id="proforma-decision-form" method="post"
                action="<?= site_url('proformas/comparer/' . $comparison['demande']['id'] . '/approuver') ?>">
                <?= csrf_field() ?>
                <div class="table-wrap">
                <table class="data-table compare-table">
                    <thead>
                        <tr>
                            <th>Sélection</th>
                            <th>Rang</th>
                            <th>Fournisseur</th>
                            <th>Prix total</th>
                            <th>Livraison</th>
                            <th>Échéance de paiement</th>
                            <th>Score prix</th>
                            <th>Score délai</th>
                            <th>Score paiement</th>
                            <th>Score global</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($comparison['offres'] as $offre): ?>
                            <tr class="<?= ! empty($offre['recommande']) ? 'compare-best' : '' ?>">
                                <td class="compare-select">
                                    <input type="radio" name="id_proforma" value="<?= esc($offre['id']) ?>"
                                        id="proforma-<?= esc($offre['id']) ?>" required
                                        <?= ! empty($offre['recommande']) ? 'checked' : '' ?>>
                                    <label class="sr-only" for="proforma-<?= esc($offre['id']) ?>">
                                        Sélectionner le proforma de <?= esc($offre['fournisseur']) ?>
                                    </label>
                                </td>
                                <td><span class="compare-rank"><?= esc($offre['rang'] ?? '—') ?></span></td>
                                <td>
                                    <strong><?= esc($offre['fournisseur']) ?></strong>
                                    <?php if (! empty($offre['recommande'])): ?>
                                        <span class="compare-badge">Recommandé</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?= $offre['montant_total'] === null
                                        ? '—'
                                        : esc($formatMoney($offre['montant_total'])) ?>
                                </td>
                                <td><?= esc($formatDate($offre['date_livraison'])) ?></td>
                                <td><?= esc($formatDate($offre['date_echeance_paiement'])) ?></td>
                                <td><?= $offre['score_prix'] !== null ? $scoreBar((float) $offre['score_prix']) : '<span class="form-note">—</span>' ?></td>
                                <td><?= $offre['score_delai'] !== null ? $scoreBar((float) $offre['score_delai']) : '<span class="form-note">—</span>' ?></td>
                                <td><?= $offre['score_paiement'] !== null ? $scoreBar((float) $offre['score_paiement']) : '<span class="form-note">—</span>' ?></td>
                                <td>
                                    <?php if ($offre['score_global'] !== null): ?>
                                        <strong class="compare-total"><?= esc(number_format((float) $offre['score_global'], 2, ',', ' ')) ?>/100</strong>
                                    <?php else: ?>
                                        <span class="form-note">—</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                </div>

                <div class="card-body compare-actions">
                    <div>
                        <span class="detail-label">Recommandation du système</span>
                        <?php if ($comparison['recommande'] !== null): ?>
                            <strong>
                                <?= esc($comparison['recommande']['fournisseur']) ?>
                                — <?= esc($formatMoney($comparison['recommande']['montant_total'])) ?>
                            </strong>
                            <p class="form-note">Le proforma recommandé est présélectionné. Vous pouvez sélectionner un autre proforma pour rendre votre décision.</p>
                        <?php else: ?>
                            <strong>Aucune recommandation automatique</strong>
                            <p class="form-note">Aucun proforma n’est rendu : sélectionnez le proforma à retenir.</p>
                        <?php endif; ?>
                    </div>
                    <div class="compare-action-buttons">
                            <button type="submit"
                                formaction="<?= site_url('proformas/comparer/' . $comparison['demande']['id'] . '/approuver') ?>"
                                class="button button-primary"
                                onclick="return confirm('Approuver le proforma sélectionné et clôturer le proforma ? Les autres offres seront annulées.');">
                                Approuver le proforma sélectionné
                            </button>
                            <button type="submit"
                                formaction="<?= site_url('proformas/comparer/' . $comparison['demande']['id'] . '/refuser') ?>"
                                class="button button-danger"
                                onclick="return confirm('Refuser le proforma sélectionné ? Le proforma sera refusé et la demande annulée.');">
                                Refuser le proforma sélectionné
                            </button>
                    </div>
                </div>
            </form>
        <?php endif; ?>
    </section>

<?php endif; ?>

<?= $this->endSection() ?>

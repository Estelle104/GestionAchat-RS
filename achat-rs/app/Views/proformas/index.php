<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<?php
$hasFilters = ($filters['q'] ?? '') !== ''
    || ! empty($filters['date_debut'])
    || ! empty($filters['date_fin']);
?>

<div class="demandes-heading">
    <div>
        <h2><?= $isFournisseur ? 'Mes proformas' : 'Demandes d’achat' ?></h2>
        <p><?= $isFournisseur
            ? 'Consultez les proformas qui vous ont été envoyés.'
            : 'Sélectionnez une demande pour consulter les proformas qui y sont rattachés.' ?></p>
    </div>
    <?php if (! empty($canDecide)): ?>
        <a class="button button-secondary" href="<?= site_url('proformas/configuration') ?>">Configuration</a>
    <?php endif; ?>
</div>

<?php if (! empty($success)): ?>
    <div class="notice notice-success" role="status"><?= esc($success) ?></div>
<?php endif; ?>
<?php foreach (($errors ?? []) as $error): ?>
    <div class="notice notice-error" role="alert"><?= esc($error) ?></div>
<?php endforeach; ?>

<?php if ($isFournisseur): ?>

    <section class="content-card">
        <div class="card-header">
            <h3>Proformas reçus</h3>
            <p class="form-note">Recherche par proforma ou demande, filtre sur la date de rendu.</p>
        </div>

        <?= $this->include('proformas/_filters', [
            'filters' => $filters,
            'action' => site_url('proformas'),
            'searchPlaceholder' => 'Proforma ou demande…',
        ]) ?>

        <?php if ($proformas === []): ?>
            <div class="empty-state">
                <?php if ($hasFilters): ?>
                    <h3>Aucun proforma ne correspond aux filtres</h3>
                    <p>Modifiez la recherche ou la période sélectionnée.</p>
                <?php else: ?>
                    <h3>Aucun proforma reçu</h3>
                    <p>Les proformas qui vous sont destinés apparaîtront ici.</p>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Proforma</th>
                            <th>Demande</th>
                            <th>Date de rendu</th>
                            <th>Montant total</th>
                            <th>État</th>
                            <th><span class="sr-only">Action</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($proformas as $proforma): ?>
                            <tr>
                                <td><strong><?= esc($proforma['libelle']) ?></strong></td>
                                <td><?= esc($proforma['demande']) ?></td>
                                <td><?= empty($proforma['date_livraison'])
                                    ? 'Non rendu'
                                    : esc(date('d/m/Y', strtotime($proforma['date_livraison']))) ?></td>
                                <td><?= esc(number_format((float) ($proforma['montant_total'] ?? 0), 2, ',', ' ')) ?> Ar</td>
                                <td><span class="status-badge"><?= esc($proforma['etat']) ?></span></td>
                                <td>
                                    <?php if (empty($proforma['date_livraison']) && $proforma['etat'] === ($etatCree ?? 'Créé')): ?>
                                        <a class="button button-primary"
                                            href="<?= site_url('proformas/' . $proforma['id'] . '/remplir') ?>">Remplir</a>
                                    <?php else: ?>
                                        <a class="table-link" href="<?= site_url('proformas/' . $proforma['id']) ?>">Voir</a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

<?php else: ?>

    <section class="content-card">
        <div class="card-header">
            <h3>Demandes d’achat</h3>
            <p class="form-note">Recherche par libellé ou demandeur, filtre sur la date de création.</p>
        </div>

        <?= $this->include('proformas/_filters', [
            'filters' => $filters,
            'action' => site_url('proformas'),
            'searchPlaceholder' => 'Libellé ou demandeur…',
        ]) ?>

        <?php if (($demandes ?? []) === []): ?>
            <div class="empty-state">
                <?php if ($hasFilters): ?>
                    <h3>Aucune demande ne correspond aux filtres</h3>
                    <p>Modifiez la recherche ou la période sélectionnée.</p>
                <?php else: ?>
                    <h3>Aucune demande d’achat</h3>
                    <p>Les demandes clôturées ou déjà consultées apparaîtront ici.</p>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Demande</th>
                            <th>Demandeur</th>
                            <th>Créée le</th>
                            <th>Livraison souhaitée</th>
                            <th>Lignes</th>
                            <th>Proformas</th>
                            <th>État</th>
                            <th><span class="sr-only">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($demandes as $demande): ?>
                            <?php
                            $nombreProformas = (int) ($demande['nombre_proformas'] ?? 0);
                            $nombreRendus = (int) ($demande['nombre_rendus'] ?? 0);
                            $nombreTotal = (int) ($demande['nombre_total'] ?? 0);
                            $aSelection = (int) ($demande['a_selection'] ?? 0) > 0;
                            $peutGenerer = $canGenerate
                                && $demande['etat'] === 'Clôturé'
                                && $nombreProformas === 0
                                && ! $aSelection;
                            $peutComparer = $canDecide && ($nombreProformas > 0 || $aSelection);
                            ?>
                            <tr>
                                <td>
                                    <a class="table-link"
                                        href="<?= site_url('proformas/demande/' . $demande['id']) ?>">
                                        <strong><?= esc($demande['libelle']) ?></strong>
                                    </a>
                                </td>
                                <td><?= esc($demande['demandeur'] ?? '—') ?></td>
                                <td><?= esc(date('d/m/Y', strtotime($demande['date_creation']))) ?></td>
                                <td><?= empty($demande['date_livraison'])
                                    ? '—'
                                    : esc(date('d/m/Y', strtotime($demande['date_livraison']))) ?></td>
                                <td><?= esc($demande['nombre_lignes']) ?></td>
                                <td>
                                    <?php if ($aSelection): ?>
                                        <span class="status-badge">Sélection effectuée</span>
                                    <?php elseif ($nombreProformas > 0): ?>
                                        <span class="status-badge">
                                            Générés (<?= esc($nombreProformas) ?>)
                                            <?php if ($nombreRendus > 0): ?>
                                                — <?= esc($nombreRendus) ?> rendu(s)
                                            <?php endif; ?>
                                        </span>
                                    <?php elseif ($nombreTotal > 0): ?>
                                        <span class="status-badge">Consultation clôturée</span>
                                    <?php else: ?>
                                        <span class="detail-label">Aucun</span>
                                    <?php endif; ?>
                                </td>
                                <td><span class="status-badge"><?= esc($demande['etat']) ?></span></td>
                                <td class="table-actions">
                                    <?php if ($nombreTotal > 0): ?>
                                        <a class="table-link"
                                            href="<?= site_url('proformas/demande/' . $demande['id']) ?>">Voir les proformas</a>
                                    <?php endif; ?>
                                    <?php if ($peutComparer): ?>
                                        <a class="table-link"
                                            href="<?= site_url('proformas/comparer/' . $demande['id']) ?>">
                                            <?= $aSelection ? 'Décision' : 'Comparer' ?>
                                        </a>
                                    <?php endif; ?>
                                    <?php if ($peutGenerer): ?>
                                        <a class="button button-primary"
                                            href="<?= site_url('proformas/generer/' . $demande['id']) ?>">Générer</a>
                                    <?php endif; ?>
                                    <?php if ($nombreTotal === 0 && ! $peutGenerer && ! $peutComparer): ?>
                                        <span class="detail-label">—</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

<?php endif; ?>

<?= $this->endSection() ?>

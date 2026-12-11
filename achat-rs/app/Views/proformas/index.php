<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<div class="demandes-heading">
    <div>
        <h2><?= $isFournisseur ? 'Mes proformas' : 'Proformas' ?></h2>
        <p><?= $isFournisseur
            ? 'Consultez les proformas qui vous ont été envoyés.'
            : 'Générez les proformas des demandes clôturées, suivez les rendus et comparez les offres.' ?></p>
    </div>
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
        </div>
        <?php if ($proformas === []): ?>
            <div class="empty-state">
                <h3>Aucun proforma reçu</h3>
                <p>Les proformas qui vous sont destinés apparaîtront ici.</p>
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

    <section class="content-card proforma-section">
        <div class="card-header">
            <h3>Demandes clôturées à traiter</h3>
        </div>
        <?php if (($demandes ?? []) === []): ?>
            <div class="empty-state">
                <h3>Aucune demande clôturée</h3>
                <p>Les demandes dont toutes les validations sont approuvées apparaîtront ici.</p>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Demande</th>
                            <th>Créée le</th>
                            <th>Livraison souhaitée</th>
                            <th>Lignes</th>
                            <th>Proformas</th>
                            <th><span class="sr-only">Action</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($demandes as $demande): ?>
                            <?php
                            $nombreProformas = (int) ($demande['nombre_proformas'] ?? 0);
                            $nombreRendus = (int) ($demande['nombre_rendus'] ?? 0);
                            $aSelection = (int) ($demande['a_selection'] ?? 0) > 0;
                            ?>
                            <tr>
                                <td><strong><?= esc($demande['libelle']) ?></strong></td>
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
                                    <?php else: ?>
                                        <span class="detail-label">Aucun</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($aSelection): ?>
                                        <?php if (! empty($canDecide)): ?>
                                            <a class="table-link"
                                                href="<?= site_url('proformas/comparer/' . $demande['id']) ?>">Voir la décision</a>
                                        <?php else: ?>
                                            <span class="detail-label">Décision rendue</span>
                                        <?php endif; ?>
                                    <?php elseif ($nombreProformas > 0): ?>
                                        <?php if (! empty($canDecide)): ?>
                                            <a class="button button-secondary"
                                                href="<?= site_url('proformas/comparer/' . $demande['id']) ?>">
                                                <?= $nombreRendus > 0 ? 'Comparer les offres' : 'Suivre la consultation' ?>
                                            </a>
                                        <?php else: ?>
                                            <span class="detail-label">Déjà envoyés</span>
                                        <?php endif; ?>
                                    <?php elseif (! empty($canGenerate)): ?>
                                        <a class="button button-primary"
                                            href="<?= site_url('proformas/generer/' . $demande['id']) ?>">Générer</a>
                                    <?php else: ?>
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

    <section class="content-card proforma-section">
        <div class="card-header">
            <h3>Proformas générés</h3>
        </div>
        <?php if (($proformas ?? []) === []): ?>
            <div class="empty-state">
                <h3>Aucun proforma généré</h3>
                <p>Générez les proformas d’une demande clôturée pour les envoyer aux fournisseurs.</p>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Proforma</th>
                            <th>Fournisseur</th>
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
                                <td><?= esc($proforma['fournisseur']) ?></td>
                                <td><?= esc($proforma['demande']) ?></td>
                                <td><?= empty($proforma['date_livraison'])
                                    ? 'Non rendu'
                                    : esc(date('d/m/Y', strtotime($proforma['date_livraison']))) ?></td>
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

<?php endif; ?>

<?= $this->endSection() ?>

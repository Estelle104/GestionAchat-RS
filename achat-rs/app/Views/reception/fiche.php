<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<div class="demandes-heading">
    <div>
        <h2>Fiche des réceptions de la livraison</h2>
        <p>Vérifiez les quantités reçues et les anomalies enregistrées pour ce bon de livraison.</p>
    </div>
    <a class="button button-secondary" href="<?= site_url('receptions') ?>">Retour aux réceptions</a>
</div>

<?php if ($success = session()->getFlashdata('success')): ?><div class="notice notice-success" role="status"><?= esc($success) ?></div><?php endif; ?>
<?php foreach ((session()->getFlashdata('errors') ?? []) as $error): ?><div class="notice notice-error" role="alert"><?= esc($error) ?></div><?php endforeach; ?>

<section class="content-card reception-summary">
    <div class="card-body detail-grid">
        <div><span class="detail-label">Bon de livraison</span><strong><?= esc($reception['livraison']) ?></strong></div>
        <div><span class="detail-label">Bon de commande</span><strong><?= esc($reception['bon_commande']) ?></strong></div>
        <div><span class="detail-label">Date de livraison</span><strong><?= empty($reception['date_livraison']) ? '—' : esc(date('d/m/Y', strtotime($reception['date_livraison']))) ?></strong></div>
    </div>
</section>

<?php if (! empty($retours)): ?>
<section class="content-card"><div class="card-body"><h3>Retours enregistrés</h3>
    <?php foreach ($retours as $retour): ?>
        <div class="reception-return-row">
            <strong>Retour n°<?= esc($retour['id']) ?></strong> — <?= esc($retour['date_retour']) ?>
            <?php $returnSheet = $retour['fiche'] ?? null; ?>
            <?php if ($returnSheet): ?><span class="status-badge"><?= esc($returnSheet['retour']['etat']) ?></span><?php endif; ?>
            <?php if ($returnSheet && in_array(mb_strtolower($returnSheet['retour']['etat']), ['créé', 'créée'], true)): ?>
                <form action="<?= site_url('receptions/retours/' . $retour['id'] . '/valider') ?>" method="post" style="display:inline"><?= csrf_field() ?><button class="button button-primary" type="submit">Valider le retour</button></form>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</div></section>
<?php endif; ?>

<?php if (empty($receptions)): ?>
<section class="content-card">
        <div class="empty-state"><h3>Aucune ligne de réception</h3></div>
</section>
<?php else: ?>
    <?php foreach ($receptions as $receptionItem): ?>
    <section class="content-card">
        <div class="card-body">
            <h3>Réception n°<?= esc($receptionItem['id']) ?> — <?= esc(date('d/m/Y H:i', strtotime($receptionItem['date_reception']))) ?></h3>
        </div>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr><th>Produit</th><th>Quantité sur le bon</th><th>Quantité reçue</th><th>Détails / état / anomalie</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($receptionItem['lignes'] as $ligne): ?>
                        <tr>
                            <td><strong><?= esc($ligne['produit']) ?></strong></td>
                            <td><?= esc(number_format((float) $ligne['qte_avant_reception'], 0, '.', ' ')) ?></td>
                            <td><?= esc(number_format((float) $ligne['quantite_recu'], 0, '.', ' ')) ?></td>
                            <td>
                                <?php if (empty($ligne['details'])): ?>
                                    —
                                <?php else: ?>
                                    <ul class="reception-sheet-details">
                                        <?php foreach ($ligne['details'] as $detail): ?>
                                            <li>
                                                <?= esc(number_format((float) $detail['quantite'], 0, '.', ' ')) ?> — <?= esc($detail['etat']) ?>
                                                <?php if (! empty($detail['anomalie'])): ?>
                                                    (<?= esc($detail['anomalie']) ?>)
                                                <?php endif; ?>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
    <?php endforeach; ?>
<?php endif; ?>

<?= $this->endSection() ?>


<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<div class="demandes-heading">
    <div>
        <h2>Fiche de réception n°<?= esc($reception['id']) ?></h2>
        <p>Vérifiez les quantités reçues et les anomalies enregistrées pour ce bon de livraison.</p>
    </div>
    <a class="button button-secondary" href="<?= site_url('receptions') ?>">Retour aux réceptions</a>
</div>

<section class="content-card reception-summary">
    <div class="card-body detail-grid">
        <div><span class="detail-label">Bon de livraison</span><strong><?= esc($reception['livraison']) ?></strong></div>
        <div><span class="detail-label">Bon de commande</span><strong><?= esc($reception['bon_commande']) ?></strong></div>
        <div><span class="detail-label">Date de livraison</span><strong><?= empty($reception['date_livraison']) ? '—' : esc(date('d/m/Y', strtotime($reception['date_livraison']))) ?></strong></div>
        <div><span class="detail-label">Date de réception</span><strong><?= esc(date('d/m/Y H:i', strtotime($reception['date_reception']))) ?></strong></div>
        <div><span class="detail-label">État</span><strong><span class="status-badge"><?= esc($reception['etat']) ?></span></strong></div>
    </div>
</section>

<section class="content-card">
    <?php if (empty($lignes)): ?>
        <div class="empty-state"><h3>Aucune ligne de réception</h3></div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr><th>Produit</th><th>Quantité sur le bon</th><th>Quantité reçue</th><th>Détails / état / anomalie</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($lignes as $ligne): ?>
                        <tr>
                            <td><strong><?= esc($ligne['produit']) ?></strong></td>
                            <td><?= esc($ligne['qte_livree']) ?></td>
                            <td><?= esc($ligne['quantite_recu']) ?></td>
                            <td>
                                <?php if (empty($ligne['details'])): ?>
                                    —
                                <?php else: ?>
                                    <ul class="reception-sheet-details">
                                        <?php foreach ($ligne['details'] as $detail): ?>
                                            <li>
                                                <?= esc($detail['quantite']) ?> — <?= esc($detail['etat']) ?>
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
    <?php endif; ?>
</section>

<?= $this->endSection() ?>

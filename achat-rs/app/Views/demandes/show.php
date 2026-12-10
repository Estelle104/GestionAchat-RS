<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<div class="demandes-heading">
    <div>
        <h2><?= esc($demande['libelle']) ?></h2>
        <p>Détail de la demande n°<?= esc($demande['id']) ?></p>
    </div>
    <a class="button button-secondary" href="<?= site_url('demandes') ?>">Retour à mes demandes</a>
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
        <div><span class="detail-label">Demandeur</span><strong><?= esc(session()->get('user_name')) ?></strong></div>
        <div><span class="detail-label">État</span><strong><span class="status-badge"><?= esc($demande['etat']) ?></span></strong></div>
        <div><span class="detail-label">Date de création</span><strong><?= esc(date('d/m/Y H:i', strtotime($demande['date_creation']))) ?></strong></div>
        <div><span class="detail-label">Livraison souhaitée</span><strong><?= empty($demande['date_livraison']) ? 'Non précisée' : esc(date('d/m/Y', strtotime($demande['date_livraison']))) ?></strong></div>
        <div class="form-field-wide"><span class="detail-label">Description</span><p><?= nl2br(esc($demande['description'] ?? '—')) ?></p></div>
    </div>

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

    <?php if ($peutModifier): ?>
        <div class="form-actions">
            <a class="button button-secondary" href="<?= site_url('demandes/' . $demande['id'] . '/modifier') ?>">Modifier</a>
            <form action="<?= site_url('demandes/' . $demande['id'] . '/annuler') ?>" method="post"
                onsubmit="return confirm('Annuler cette demande ? Elle sera conservée dans l’historique.');">
                <?= csrf_field() ?>
                <button type="submit" class="button button-danger">Annuler la demande</button>
            </form>
        </div>
    <?php endif; ?>
</section>

<section class="content-card history-card">
    <div class="card-header"><h3>Historique de la demande</h3></div>
    <?php if ($historique === []): ?>
        <div class="card-body">Aucun historique disponible.</div>
    <?php else: ?>
        <div class="history-list">
            <?php foreach ($historique as $entry): ?>
                <details class="history-entry">
                    <summary>
                        <span class="status-badge"><?= esc($entry['action']) ?></span>
                        <span><?= esc(date('d/m/Y H:i', strtotime($entry['date_action']))) ?></span>
                        <span>par <?= esc($entry['utilisateur']) ?></span>
                    </summary>
                    <div class="history-snapshots">
                        <?php if ($entry['ancienne_valeur'] !== null): ?>
                            <div>
                                <h4>Avant</h4>
                                <pre><?= esc(json_encode($entry['ancienne_valeur'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) ?></pre>
                            </div>
                        <?php endif; ?>
                        <div>
                            <h4>Après</h4>
                            <pre><?= esc(json_encode($entry['nouvelle_valeur'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) ?></pre>
                        </div>
                    </div>
                </details>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<?= $this->endSection() ?>

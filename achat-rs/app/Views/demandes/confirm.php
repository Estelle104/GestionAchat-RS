<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<div class="demandes-heading">
    <div>
        <h2>Vérifier la demande</h2>
        <p>Aucune donnée ne sera enregistrée avant votre confirmation.</p>
    </div>
</div>

<section class="content-card">
    <div class="card-header"><h3>Informations principales</h3></div>
    <div class="card-body detail-grid">
        <div><span class="detail-label">Libellé</span><strong><?= esc($draft['main']['libelle']) ?></strong></div>
        <div><span class="detail-label">Demandeur</span><strong><?= esc(session()->get('user_name')) ?></strong></div>
        <div><span class="detail-label">Livraison souhaitée</span><strong><?= empty($draft['main']['date_livraison']) ? 'Non précisée' : esc(date('d/m/Y', strtotime($draft['main']['date_livraison']))) ?></strong></div>
        <div class="form-field-wide"><span class="detail-label">Description</span><p><?= nl2br(esc($draft['main']['description'] ?? '—')) ?></p></div>
    </div>

    <div class="card-header"><h3>Produits demandés</h3></div>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>Produit</th><th>Catégorie</th><th>Quantité</th></tr></thead>
            <tbody>
                <?php
                $productsById = [];
                foreach ($products as $product) {
                    $productsById[(int) $product['id']] = $product;
                }
                ?>
                <?php foreach ($draft['lines'] as $line): ?>
                    <?php $product = $productsById[(int) $line['id_produit']] ?? null; ?>
                    <?php if ($product !== null): ?>
                        <tr>
                            <td><?= esc($product['libelle']) ?></td>
                            <td><?= esc($product['categorie']) ?></td>
                            <td><?= esc($line['qte']) ?></td>
                        </tr>
                    <?php endif; ?>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="form-actions">
        <form action="<?= site_url('demandes/reviser') ?>" method="post">
            <?= csrf_field() ?>
            <?php if ($draft['id'] !== null): ?>
                <input type="hidden" name="id_demande" value="<?= esc($draft['id']) ?>">
            <?php endif; ?>
            <input type="hidden" name="libelle" value="<?= esc($draft['main']['libelle']) ?>">
            <input type="hidden" name="description" value="<?= esc($draft['main']['description'] ?? '') ?>">
            <input type="hidden" name="date_livraison" value="<?= esc($draft['main']['date_livraison'] ?? '') ?>">
            <?php foreach ($draft['lines'] as $line): ?>
                <input type="hidden" name="produits[]" value="<?= esc($line['id_produit']) ?>">
                <input type="hidden" name="quantites[]" value="<?= esc($line['qte']) ?>">
            <?php endforeach; ?>
            <button type="submit" class="button button-secondary">Modifier la demande</button>
        </form>
        <form action="<?= site_url('demandes/confirmer') ?>" method="post">
            <?= csrf_field() ?>
            <?php if ($draft['id'] !== null): ?>
                <input type="hidden" name="id_demande" value="<?= esc($draft['id']) ?>">
            <?php endif; ?>
            <input type="hidden" name="libelle" value="<?= esc($draft['main']['libelle']) ?>">
            <input type="hidden" name="description" value="<?= esc($draft['main']['description'] ?? '') ?>">
            <input type="hidden" name="date_livraison" value="<?= esc($draft['main']['date_livraison'] ?? '') ?>">
            <?php foreach ($draft['lines'] as $line): ?>
                <input type="hidden" name="produits[]" value="<?= esc($line['id_produit']) ?>">
                <input type="hidden" name="quantites[]" value="<?= esc($line['qte']) ?>">
            <?php endforeach; ?>
            <button type="submit" class="button button-primary">Confirmer la demande</button>
        </form>
    </div>
</section>

<?= $this->endSection() ?>

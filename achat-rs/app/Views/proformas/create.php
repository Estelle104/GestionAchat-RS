<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<div class="demandes-heading">
    <div>
        <h2>Générer les proformas</h2>
        <p>Demande n°<?= esc($demande['id']) ?> — <?= esc($demande['libelle']) ?></p>
    </div>
    <a class="button button-secondary" href="<?= site_url('proformas') ?>">Retour aux proformas</a>
</div>

<?php if (! empty($success)): ?>
    <div class="notice notice-success" role="status"><?= esc($success) ?></div>
<?php endif; ?>
<?php foreach (($errors ?? []) as $error): ?>
    <div class="notice notice-error" role="alert"><?= esc($error) ?></div>
<?php endforeach; ?>

<section class="content-card proforma-section">
    <div class="card-header"><h3>Informations de la demande</h3></div>
    <div class="card-body detail-grid">
        <div><span class="detail-label">Demandeur</span><strong><?= esc($demande['demandeur'] ?? '—') ?></strong></div>
        <div><span class="detail-label">État</span><strong><span class="status-badge"><?= esc($demande['etat']) ?></span></strong></div>
        <div><span class="detail-label">Date de création</span><strong><?= esc(date('d/m/Y H:i', strtotime($demande['date_creation']))) ?></strong></div>
        <div><span class="detail-label">Livraison souhaitée</span><strong><?= empty($demande['date_livraison'])
            ? 'Non précisée'
            : esc(date('d/m/Y', strtotime($demande['date_livraison']))) ?></strong></div>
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
</section>

<form action="<?= site_url('proformas/generer/' . $demande['id']) ?>" method="post" class="content-card proforma-section"
    data-proforma-form data-nombre="<?= esc($nombreFournisseurs) ?>">
    <?= csrf_field() ?>

    <div class="card-header">
        <h3>Fournisseurs à consulter</h3>
        <p class="form-note">
            Sélectionnez exactement <?= esc($nombreFournisseurs) ?> fournisseur(s).
            Un proforma identique sera généré pour chacun d’eux.
        </p>
    </div>
    <div class="card-body">
        <?php if ($fournisseurs === []): ?>
            <div class="notice notice-error">Aucun fournisseur n’est enregistré. Ajoutez d’abord des utilisateurs de type « Fournisseur ».</div>
        <?php else: ?>
            <?php if (count($fournisseurs) < $nombreFournisseurs): ?>
                <div class="notice notice-error">
                    Le nombre de fournisseurs disponibles (<?= esc(count($fournisseurs)) ?>) est inférieur au nombre demandé
                    (<?= esc($nombreFournisseurs) ?>).
                </div>
            <?php endif; ?>

            <?php $selection = old('fournisseurs'); ?>
            <?php $selection = is_array($selection) ? array_map('strval', $selection) : []; ?>

            <div class="proforma-suppliers">
                <?php foreach ($fournisseurs as $fournisseur): ?>
                    <label class="proforma-supplier">
                        <input type="checkbox" name="fournisseurs[]" value="<?= esc($fournisseur['id']) ?>"
                            <?= in_array((string) $fournisseur['id'], $selection, true) ? 'checked' : '' ?>>
                        <span>
                            <strong><?= esc($fournisseur['nom']) ?></strong>
                            <small><?= esc($fournisseur['email']) ?></small>
                        </span>
                    </label>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="form-actions">
        <a class="button button-secondary" href="<?= site_url('proformas') ?>">Annuler</a>
        <button type="submit" class="button button-primary" <?= ($fournisseurs === [] || count($fournisseurs) < $nombreFournisseurs) ? 'disabled' : '' ?>>
            Générer <?= esc($nombreFournisseurs) ?> proformas
        </button>
    </div>
</form>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.querySelector('[data-proforma-form]');
    if (!form) {
        return;
    }

    const maximum = Number(form.dataset.nombre || 0);
    const checkboxes = Array.from(form.querySelectorAll('input[name="fournisseurs[]"]'));

    checkboxes.forEach(function (checkbox) {
        checkbox.addEventListener('change', function () {
            if (checkboxes.filter(function (item) { return item.checked; }).length > maximum) {
                checkbox.checked = false;
            }
        });
    });
});
</script>

<?= $this->endSection() ?>

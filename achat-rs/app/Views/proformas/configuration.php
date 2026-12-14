<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<div class="demandes-heading">
    <div>
        <h2>Configuration de la comparaison</h2>
        <p>Définissez le poids de chaque critère utilisé pour comparer les proformas.</p>
    </div>
    <a class="button button-secondary" href="<?= site_url('proformas') ?>">Retour aux proformas</a>
</div>

<?php if (! empty($success)): ?>
    <div class="notice notice-success" role="status"><?= esc($success) ?></div>
<?php endif; ?>
<?php foreach (($errors ?? []) as $key => $error): ?>
    <?php if (in_array($key, ['prix', 'delai', 'paiement', 'total'], true)): ?>
        <?php continue; ?>
    <?php endif; ?>
    <div class="notice notice-error" role="alert"><?= esc($error) ?></div>
<?php endforeach; ?>

<section class="content-card proforma-section">
    <div class="card-header">
        <h3>Pondérations des critères</h3>
        <p class="form-note">Les trois pourcentages doivent totaliser 100 %. Le score global est calculé sur cette base.</p>
    </div>

    <form id="proforma-config-form" class="card-body config-form" method="post"
        action="<?= site_url('proformas/configuration/enregistrer') ?>">
        <?= csrf_field() ?>

        <div class="config-grid">
            <div class="form-field">
                <label for="poids_prix">Prix (%)</label>
                <input type="number" id="poids_prix" name="poids_prix" min="0" max="100" step="0.1"
                    inputmode="decimal" required
                    value="<?= esc(old('poids_prix', $poids['prix'])) ?>"
                    aria-describedby="aide-prix">
                <p class="form-note" id="aide-prix">Importances du montant total proposé par le fournisseur.</p>
                <?php if (isset($errors['prix'])): ?>
                    <p class="config-error" role="alert"><?= esc($errors['prix']) ?></p>
                <?php endif; ?>
            </div>

            <div class="form-field">
                <label for="poids_delai">Délai de livraison (%)</label>
                <input type="number" id="poids_delai" name="poids_delai" min="0" max="100" step="0.1"
                    inputmode="decimal" required
                    value="<?= esc(old('poids_delai', $poids['delai'])) ?>"
                    aria-describedby="aide-delai">
                <p class="form-note" id="aide-delai">Importances de la date de livraison annoncée.</p>
                <?php if (isset($errors['delai'])): ?>
                    <p class="config-error" role="alert"><?= esc($errors['delai']) ?></p>
                <?php endif; ?>
            </div>

            <div class="form-field">
                <label for="poids_paiement">Échéance de paiement (%)</label>
                <input type="number" id="poids_paiement" name="poids_paiement" min="0" max="100" step="0.1"
                    inputmode="decimal" required
                    value="<?= esc(old('poids_paiement', $poids['paiement'])) ?>"
                    aria-describedby="aide-paiement">
                <p class="form-note" id="aide-paiement">Importances du délai de paiement accordé.</p>
                <?php if (isset($errors['paiement'])): ?>
                    <p class="config-error" role="alert"><?= esc($errors['paiement']) ?></p>
                <?php endif; ?>
            </div>
        </div>

        <div class="config-total" data-config-total-block>
            <span>Total</span>
            <strong><span data-config-total>100</span> %</strong>
            <p class="config-error" data-config-total-error role="alert" hidden>
                La somme des pondérations doit être égale à 100 %.
            </p>
            <?php if (isset($errors['total'])): ?>
                <p class="config-error" role="alert"><?= esc($errors['total']) ?></p>
            <?php endif; ?>
        </div>

        <div class="form-actions">
            <a class="button button-secondary" href="<?= site_url('proformas') ?>">Annuler</a>
            <button type="submit" class="button button-primary" data-config-submit>
                Enregistrer la configuration
            </button>
        </div>
    </form>
</section>

<section class="content-card proforma-section">
    <div class="card-header"><h3>Effet sur la comparaison</h3></div>
    <div class="card-body">
        <p>
            Le score global de chaque proforma est calculé à partir de ces pondérations.
            Toute modification s’applique immédiatement aux comparaisons consultées ensuite.
            Les décisions déjà rendues restent inchangées.
        </p>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('proforma-config-form');
    if (!form) {
        return;
    }

    const fields = Array.from(form.querySelectorAll('input[type="number"]'));
    const totalDisplay = form.querySelector('[data-config-total]');
    const totalError = form.querySelector('[data-config-total-error]');
    const submit = form.querySelector('[data-config-submit]');

    function update() {
        const values = fields.map(function (field) {
            const value = Number(field.value);
            return Number.isFinite(value) ? value : 0;
        });
        const total = values.reduce(function (sum, value) { return sum + value; }, 0);
        const invalid = Math.abs(total - 100) > 0.001;

        totalDisplay.textContent = total.toLocaleString('fr-FR', { maximumFractionDigits: 1 });
        totalError.hidden = !invalid;
        submit.disabled = invalid;
    }

    fields.forEach(function (field) {
        field.addEventListener('input', update);
        field.addEventListener('blur', update);
    });
    update();
});
</script>

<?= $this->endSection() ?>

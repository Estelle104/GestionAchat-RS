<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<div class="demandes-heading">
    <div>
        <h2>Rendre le proforma</h2>
        <p><?= esc($proforma['libelle']) ?> — demande n°<?= esc($proforma['id_demande']) ?></p>
    </div>
    <a class="button button-secondary" href="<?= site_url('proformas/' . $proforma['id']) ?>">Retour au proforma</a>
</div>

<?php foreach (($errors ?? []) as $error): ?>
    <div class="notice notice-error" role="alert"><?= esc($error) ?></div>
<?php endforeach; ?>

<?php if (! empty($proforma['date_livraison'])): ?>

    <section class="content-card proforma-section">
        <div class="card-body">
            <p>
                Ce proforma a déjà été rendu le
                <strong><?= esc(date('d/m/Y', strtotime($proforma['date_livraison']))) ?></strong>
                et ne peut plus être modifié.
            </p>
            <div class="form-actions">
                <a class="button button-primary" href="<?= site_url('proformas/' . $proforma['id']) ?>">Voir le proforma</a>
            </div>
        </div>
    </section>

<?php else: ?>

    <form action="<?= site_url('proformas/' . $proforma['id'] . '/remplir') ?>" method="post" data-proforma-fill>
        <?= csrf_field() ?>

        <section class="content-card proforma-section">
            <div class="card-header">
                <h3>Informations commerciales</h3>
                <p class="form-note">
                    Renseignez vos prix unitaires, vos frais de livraison et les dates.
                    Les quantités sont fixées par la demande et ne peuvent pas être modifiées.
                </p>
            </div>
            <div class="card-body form-grid">
                <div class="form-field">
                    <label for="date_livraison">Date de rendu</label>
                    <input type="date" id="date_livraison" name="date_livraison" required
                        value="<?= esc(old('date_livraison', $proforma['date_livraison'] ?: date('Y-m-d'))) ?>">
                </div>
                <div class="form-field">
                    <label for="date_echeance_paiement">Échéance de paiement (optionnelle)</label>
                    <input type="date" id="date_echeance_paiement" name="date_echeance_paiement"
                        value="<?= esc(old('date_echeance_paiement', $proforma['date_echeance_paiement'] ?? '')) ?>">
                </div>
                <div class="form-field">
                    <label for="prix_livraison">Frais de livraison (Ar)</label>
                    <input type="number" id="prix_livraison" name="prix_livraison" min="0" step="0.01"
                        inputmode="decimal" data-frais-livraison
                        value="<?= esc(number_format((float) old('prix_livraison', $proforma['prix_livraison'] ?? 0), 2, '.', '')) ?>">
                </div>
            </div>
        </section>

        <section class="content-card proforma-section">
            <div class="card-header"><h3>Produits du proforma</h3></div>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Produit</th>
                            <th>Catégorie</th>
                            <th>Quantité</th>
                            <th>Prix unitaire (Ar)</th>
                            <th>Montant</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $oldPrices = old('prix_unitaire'); ?>
                        <?php $oldPrices = is_array($oldPrices) ? $oldPrices : []; ?>
                        <?php foreach ($lignes as $ligne): ?>
                            <?php
                            $lineId = (int) $ligne['id'];
                            $priceValue = $oldPrices[$lineId] ?? $oldPrices[(string) $lineId] ?? $ligne['prix_unitaire'];
                            ?>
                            <tr data-proforma-line data-qte="<?= esc($ligne['qte']) ?>">
                                <td><?= esc($ligne['produit']) ?></td>
                                <td><?= esc($ligne['categorie']) ?></td>
                                <td><?= esc($ligne['qte']) ?></td>
                                <td>
                                    <input type="number" name="prix_unitaire[<?= esc($lineId) ?>]" min="0" step="0.01"
                                        inputmode="decimal" required data-prix-unitaire
                                        value="<?= esc(number_format((float) $priceValue, 2, '.', '')) ?>">
                                </td>
                                <td data-montant>
                                    <?= esc(number_format((float) ($ligne['montant_fille'] ?? 0), 2, ',', ' ')) ?> Ar
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="content-card proforma-section">
            <div class="card-body proforma-total">
                <span class="detail-label">Montant total (produits + livraison)</span>
                <strong data-proforma-total>
                    <?= esc(number_format((float) ($proforma['montant_total'] ?? 0), 2, ',', ' ')) ?> Ar
                </strong>
            </div>
            <div class="form-actions">
                <a class="button button-secondary" href="<?= site_url('proformas/' . $proforma['id']) ?>">Annuler</a>
                <button type="submit" class="button button-primary"
                    onclick="return confirm('Rendre ce proforma à l’entreprise ? Il ne pourra plus être modifié.');">
                    Rendre le proforma
                </button>
            </div>
        </section>
    </form>

    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const form = document.querySelector('[data-proforma-fill]');
        if (!form) {
            return;
        }

        const rows = Array.from(form.querySelectorAll('[data-proforma-line]'));
        const fraisInput = form.querySelector('[data-frais-livraison]');
        const totalElement = form.querySelector('[data-proforma-total]');

        function format(value) {
            return value.toLocaleString('fr-FR', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2,
            }) + ' Ar';
        }

        function recompute() {
            let total = 0;

            rows.forEach(function (row) {
                const qte = Number(row.dataset.qte || 0);
                const priceInput = row.querySelector('[data-prix-unitaire]');
                const price = Number(priceInput.value || 0);
                const montant = qte * price;

                row.querySelector('[data-montant]').textContent = format(montant);
                total += montant;
            });

            total += Number(fraisInput.value || 0);
            totalElement.textContent = format(total);
        }

        rows.forEach(function (row) {
            row.querySelector('[data-prix-unitaire]').addEventListener('input', recompute);
        });
        fraisInput.addEventListener('input', recompute);
        recompute();
    });
    </script>

<?php endif; ?>

<?= $this->endSection() ?>

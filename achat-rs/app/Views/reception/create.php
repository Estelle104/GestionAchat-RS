<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<div class="demandes-heading">
    <div>
        <h2>Réceptionner <?= esc($livraison['libelle'] ?? 'le bon de livraison') ?></h2>
        <p>Comparez les quantités du bon avec les quantités réellement reçues. Les quantités détaillées doivent égaler la quantité reçue.</p>
    </div>
    <a class="button button-secondary" href="<?= site_url('receptions') ?>">Retour aux réceptions</a>
</div>

<?php foreach (($errors ?? []) as $error): ?>
    <div class="notice notice-error" role="alert"><?= esc($error) ?></div>
<?php endforeach; ?>

<section class="content-card reception-summary">
    <div class="card-body detail-grid">
        <div><span class="detail-label">Bon de livraison</span><strong><?= esc($livraison['libelle'] ?? '—') ?></strong></div>
        <div><span class="detail-label">Bon de commande</span><strong><?= esc($livraison['bon_commande'] ?? '—') ?></strong></div>
        <div><span class="detail-label">Date de livraison</span><strong><?= empty($livraison['date_livraison']) ? '—' : esc(date('d/m/Y', strtotime($livraison['date_livraison']))) ?></strong></div>
        <div><span class="detail-label">Validation</span><strong>La réception sera clôturée à l’enregistrement.</strong></div>
    </div>
</section>

<form action="<?= site_url('receptions/enregistrer') ?>" method="post" class="content-card reception-form" data-reception-form>
    <?= csrf_field() ?>
    <input type="hidden" name="id_livraison" value="<?= esc($livraison['id'] ?? '') ?>">
    <input type="hidden" name="id_anomalie_manquante" value="<?= esc($idAnomalieManquante ?? '') ?>">
    <input type="hidden" name="id_etat_cloture" value="<?= esc($idEtatCloture ?? '') ?>">

    <?php if (empty($lignes)): ?>
        <div class="empty-state">
            <h3>Aucun produit sur ce bon de livraison</h3>
            <p>La réception ne peut pas être enregistrée sans ligne de livraison.</p>
        </div>
    <?php else: ?>
        <?php foreach ($lignes as $ligne): ?>
            <?php $ligneId = (int) $ligne['id']; ?>
            <?php $oldLine = old('lignes')[$ligneId] ?? []; ?>
            <?php $oldDetailData = old('details')[$ligneId] ?? []; ?>
            <?php $oldDetailCount = max(1, count($oldDetailData['quantite'] ?? [])); ?>
            <section class="reception-line" data-reception-line data-delivered="<?= esc($ligne['qte_livree']) ?>">
                <div class="reception-line-heading">
                    <div>
                        <h3><?= esc($ligne['produit']) ?></h3>
                        <p>Quantité restante sur le bon : <strong><?= esc($ligne['qte_restante']) ?></strong></p>
                    </div>
                </div>

                <div class="reception-quantity form-field">
                    <label for="received-<?= $ligneId ?>">Quantité réellement reçue</label>
                    <input id="received-<?= $ligneId ?>" name="lignes[<?= $ligneId ?>][quantite_recue]"
                        type="number" min="0" max="<?= esc($ligne['qte_restante']) ?>" step="0.001" value="<?= esc($oldLine['quantite_recue'] ?? $ligne['qte_restante']) ?>"
                        data-received required>
                </div>

                <input type="hidden" name="lignes[<?= $ligneId ?>][id_livraison_fille]" value="<?= $ligneId ?>">
                <input type="hidden" name="lignes[<?= $ligneId ?>][quantite_manquante]" value="0" data-shortage>
                <p class="reception-shortage" data-shortage-label role="status">Aucune quantité manquante détectée.</p>

                <div class="reception-details-heading">
                    <div>
                        <h4>Détail des quantités reçues</h4>
                        <p>Ajoutez une ligne par état. Cochez « À retourner » pour créer le retour sans intégrer cette quantité au stock.</p>
                    </div>
                    <button class="button button-secondary" type="button" data-add-detail>+ Ajouter un détail</button>
                </div>

                <div class="reception-details" data-details>
                    <?php for ($detailIndex = 0; $detailIndex < $oldDetailCount; $detailIndex++): ?>
                        <?php $oldAnomaly = (string) ($oldDetailData['id_anomalie'][$detailIndex] ?? ''); ?>
                        <?php $oldState = (string) ($oldDetailData['id_etat'][$detailIndex] ?? ''); ?>
                        <div class="reception-detail-row" data-detail-row>
                            <div class="form-field">
                                <label>Quantité</label>
                                <input type="number" min="0.001" step="0.001" name="details[<?= $ligneId ?>][quantite][]"
                                    value="<?= esc($oldDetailData['quantite'][$detailIndex] ?? '') ?>" data-detail-quantity required>
                            </div>
                            <div class="form-field">
                                <label>État du produit</label>
                                <select name="details[<?= $ligneId ?>][id_etat][]" data-detail-state required>
                                    <option value="">Sélectionner un état</option>
                                    <?php foreach (($etatsReception ?? []) as $etat): ?>
                                        <option value="<?= esc($etat['id']) ?>" data-state-label="<?= esc(mb_strtolower($etat['libelle'])) ?>" <?= $oldState === (string) $etat['id'] ? 'selected' : '' ?>><?= esc($etat['libelle']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-field">
                                <label>Anomalie</label>
                                <select name="details[<?= $ligneId ?>][id_anomalie][]" data-detail-anomaly>
                                    <option value="">Aucune</option>
                                    <?php foreach (($anomalies ?? []) as $anomalie): ?>
                                        <option value="<?= esc($anomalie['id']) ?>" data-anomaly-label="<?= esc(mb_strtolower($anomalie['libelle'])) ?>" <?= $oldAnomaly === (string) $anomalie['id'] ? 'selected' : '' ?>><?= esc($anomalie['libelle']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-field">
                                <label><input type="checkbox" name="details[<?= $ligneId ?>][retour][<?= $detailIndex ?>]" value="1" <?= ! empty($oldDetailData['retour'][$detailIndex]) ? 'checked' : '' ?>> À retourner</label>
                            </div>
                            <button class="button-remove-line" type="button" data-remove-detail aria-label="Supprimer ce détail">Supprimer</button>
                        </div>
                    <?php endfor; ?>
                </div>
            </section>
        <?php endforeach; ?>

        <div class="notice notice-error reception-form-error" data-form-error role="alert" hidden></div>
        <div class="form-actions">
            <a class="button button-secondary" href="<?= site_url('receptions') ?>">Annuler</a>
            <button class="button button-primary" type="submit">Enregistrer et clôturer la réception</button>
        </div>
    <?php endif; ?>
</form>

<template data-reception-detail-template>
    <div class="reception-detail-row" data-detail-row>
        <div class="form-field">
            <label>Quantité</label>
            <input type="number" min="0.001" step="0.001" data-detail-quantity required>
        </div>
        <div class="form-field">
            <label>État du produit</label>
            <select data-detail-state required>
                <option value="">Sélectionner un état</option>
                <?php foreach (($etatsReception ?? []) as $etat): ?>
                    <option value="<?= esc($etat['id']) ?>" data-state-label="<?= esc(mb_strtolower($etat['libelle'])) ?>"><?= esc($etat['libelle']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-field">
            <label>Anomalie</label>
            <select data-detail-anomaly>
                <option value="">Aucune</option>
                <?php foreach (($anomalies ?? []) as $anomalie): ?>
                    <option value="<?= esc($anomalie['id']) ?>" data-anomaly-label="<?= esc(mb_strtolower($anomalie['libelle'])) ?>"><?= esc($anomalie['libelle']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-field"><label data-return-label>À retourner</label><input type="checkbox" data-detail-return value="1"></div>
        <button class="button-remove-line" type="button" data-remove-detail aria-label="Supprimer ce détail">Supprimer</button>
    </div>
</template>

<script>
(() => {
    const form = document.querySelector('[data-reception-form]');
    if (!form) return;

    const template = document.querySelector('[data-reception-detail-template]');
    const errorBox = form.querySelector('[data-form-error]');

    function updateLine(line) {
        const delivered = Number(line.dataset.delivered || 0);
        const received = Number(line.querySelector('[data-received]').value || 0);
        const shortage = Math.max(0, delivered - received);
        line.querySelector('[data-shortage]').value = shortage.toFixed(3);
        line.querySelector('[data-shortage-label]').textContent = shortage > 0
            ? `Manquant détecté : ${shortage.toFixed(3)} — l’anomalie « Produit manquant » sera enregistrée.`
            : 'Aucune quantité manquante détectée.';

        const remainingDetails = [...line.querySelectorAll('[data-detail-quantity]')]
            .reduce((total, input) => total + Number(input.value || 0), 0);
        line.dataset.detailsTotal = remainingDetails.toFixed(3);

        line.querySelectorAll('[data-detail-row] input, [data-detail-row] select').forEach(field => {
            field.disabled = received === 0;
            field.required = received > 0 && field.matches('[data-detail-quantity], [data-detail-state]');
        });
    }

    form.addEventListener('input', event => {
        const line = event.target.closest('[data-reception-line]');
        if (line) updateLine(line);
    });

    form.addEventListener('change', event => {
        if (event.target.matches('[data-detail-state]')) {
            const row = event.target.closest('[data-detail-row]');
            const selected = event.target.selectedOptions[0];
            const state = (selected?.dataset.stateLabel || '').toLowerCase();
            const anomaly = row.querySelector('[data-detail-anomaly]');
            if (state.includes('quarantaine')) {
                const nonConforme = [...anomaly.options].find(option => (option.dataset.anomalyLabel || '').includes('non conforme'));
                if (nonConforme) anomaly.value = nonConforme.value;
            }
        }
    });

    form.addEventListener('click', event => {
        const line = event.target.closest('[data-reception-line]');
        if (!line) return;

        if (event.target.closest('[data-add-detail]')) {
            const row = template.content.firstElementChild.cloneNode(true);
            const lineId = line.querySelector('[name^="lignes["]').name.match(/^lignes\[(\d+)\]/)[1];
            row.querySelector('[data-detail-quantity]').name = `details[${lineId}][quantite][]`;
            row.querySelector('[data-detail-state]').name = `details[${lineId}][id_etat][]`;
            row.querySelector('[data-detail-anomaly]').name = `details[${lineId}][id_anomalie][]`;
            const detailIndex = line.querySelectorAll('[data-detail-row]').length;
            row.querySelector('[data-detail-return]').name = `details[${lineId}][retour][${detailIndex}]`;
            line.querySelector('[data-details]').append(row);
        }

        if (event.target.closest('[data-remove-detail]')) {
            const rows = line.querySelectorAll('[data-detail-row]');
            if (rows.length > 1) event.target.closest('[data-detail-row]').remove();
            else event.target.closest('[data-detail-row]').querySelectorAll('input, select').forEach(field => field.value = '');
            updateLine(line);
        }
    });

    form.addEventListener('submit', event => {
        const invalidLine = [...form.querySelectorAll('[data-reception-line]')].find(line => {
            updateLine(line);
            const received = Number(line.querySelector('[data-received]').value || 0);
            const details = Number(line.dataset.detailsTotal || 0);
            return Math.abs(received - details) > 0.0005;
        });

        if (invalidLine) {
            event.preventDefault();
            errorBox.hidden = false;
            errorBox.textContent = 'Pour chaque produit, la somme des détails doit être égale à la quantité réellement reçue.';
            invalidLine.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    });

    form.querySelectorAll('[data-reception-line]').forEach(updateLine);
})();
</script>

<?= $this->endSection() ?>

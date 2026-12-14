<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<div class="demandes-heading">
    <div>
        <h2>Paiement de la facture n°<?= esc($facture['id']) ?></h2>
        <p>Vérifiez les informations de la facture avant d’enregistrer le paiement.</p>
    </div>
    <a class="button button-secondary" href="<?= site_url('factures/' . $facture['id']) ?>">Retour à la facture</a>
</div>

<?php foreach (($errors ?? []) as $error): ?>
    <div class="notice notice-error" role="alert"><?= esc($error) ?></div>
<?php endforeach; ?>

<section class="content-card">
    <div class="card-header">
        <h3>Facture</h3>
    </div>
    <div class="card-body">
        <p><strong>Fournisseur :</strong> <?= esc($facture['fournisseur']) ?></p>
        <p><strong>Réception :</strong> R-<?= esc($facture['id_reception']) ?></p>
        <p><strong>Émise le :</strong> <?= esc(date('d/m/Y', strtotime($facture['date']))) ?></p>
        <p><strong>État :</strong> <?= esc($facture['etat']) ?></p>
        <p><strong>Montant à payer :</strong> <?= esc(number_format((float) $facture['somme_total'], 2, ',', ' ')) ?></p>
    </div>
</section>

<section class="content-card">
    <div class="card-header">
        <h3>Informations de paiement</h3>
    </div>
    <div class="card-body">
        <?php if ($caisses === []): ?>
            <p class="notice notice-error" role="alert">Aucune caisse n’est configurée.</p>
        <?php elseif ($typesPaiements === []): ?>
            <p class="notice notice-error" role="alert">Aucun type de paiement n’est configuré.</p>
        <?php else: ?>
            <form action="<?= site_url('factures/' . $facture['id'] . '/payer') ?>" method="post">
                <?= csrf_field() ?>

                <div class="form-field">
                    <label for="id_caisse">Caisse</label>
                    <select id="id_caisse" name="id_caisse" required>
                        <option value="">Sélectionner une caisse</option>
                        <?php foreach ($caisses as $caisse): ?>
                            <option value="<?= esc($caisse['id']) ?>" <?= (string) old('id_caisse') === (string) $caisse['id'] ? 'selected' : '' ?>>
                                <?= esc($caisse['libelle']) ?> — solde <?= esc(number_format((float) $caisse['montant'], 2, ',', ' ')) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-field">
                    <label for="montant">Montant</label>
                    <input id="montant" type="number" step="0.01" value="<?= esc(number_format((float) $facture['somme_total'], 2, '.', '')) ?>" readonly>
                </div>

                <div class="form-field">
                    <label for="id_type_paiement">Type de paiement</label>
                    <select id="id_type_paiement" name="id_type_paiement" required>
                        <option value="">Sélectionner un type de paiement</option>
                        <?php foreach ($typesPaiements as $typePaiement): ?>
                            <option value="<?= esc($typePaiement['id']) ?>" <?= (string) old('id_type_paiement') === (string) $typePaiement['id'] ? 'selected' : '' ?>>
                                <?= esc($typePaiement['libelle']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-field">
                    <label for="date_paiement">Date du paiement</label>
                    <input id="date_paiement" type="date" value="<?= esc(date('Y-m-d')) ?>" readonly>
                </div>

                <div class="form-actions">
                    <button class="button button-primary" type="submit">Confirmer le paiement</button>
                </div>
            </form>
        <?php endif; ?>
    </div>
</section>

<?= $this->endSection() ?>

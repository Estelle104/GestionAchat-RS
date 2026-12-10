<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<div class="demandes-heading">
    <div>
        <h2><?= esc($title) ?></h2>
        <p>Renseignez les informations et les produits souhaités.</p>
    </div>
    <a class="button button-secondary" href="<?= site_url('demandes') ?>">Retour à mes demandes</a>
</div>

<?php foreach ($errors as $error): ?>
    <div class="notice notice-error" role="alert"><?= esc($error) ?></div>
<?php endforeach; ?>

<form action="<?= site_url('demandes/previsualiser') ?>" method="post" class="content-card demande-form" data-demande-form>
    <?= csrf_field() ?>
    <?php if ($idDemande !== null): ?>
        <input type="hidden" name="id_demande" value="<?= esc($idDemande) ?>">
    <?php endif; ?>

    <div class="card-header">
        <h3>Informations principales</h3>
    </div>
    <div class="card-body form-grid">
        <div class="form-field form-field-wide">
            <label for="libelle">Libellé <span aria-hidden="true">*</span></label>
            <input id="libelle" name="libelle" type="text" maxlength="200" required
                value="<?= esc(old('libelle', $main['libelle'] ?? '')) ?>">
        </div>
        <div class="form-field form-field-wide">
            <label for="description">Description</label>
            <textarea id="description" name="description" rows="4"><?= esc(old('description', $main['description'] ?? '')) ?></textarea>
        </div>
        <div class="form-field">
            <label for="date_livraison">Date de livraison souhaitée</label>
            <input id="date_livraison" name="date_livraison" type="date"
                value="<?= esc(old('date_livraison', $main['date_livraison'] ?? '')) ?>">
        </div>
        <p class="form-note">Votre identité et l’état initial « Créé » sont attribués automatiquement.</p>
    </div>

    <div class="card-header demande-lines-heading">
        <div>
            <h3>Produits demandés</h3>
            <p>Ajoutez au moins une ligne. Les quantités doivent être supérieures à zéro.</p>
        </div>
        <button type="button" class="button button-secondary" data-add-line>+ Ajouter un produit</button>
    </div>
    <div class="card-body">
        <div class="demande-lines" data-lines>
            <?php foreach ($lines as $line): ?>
                <div class="demande-line" data-line>
                    <div class="form-field">
                        <label>Produit</label>
                        <select name="produits[]" required>
                            <option value="">Sélectionner un produit</option>
                            <?php foreach ($products as $product): ?>
                                <option value="<?= esc($product['id']) ?>"
                                    <?= (string) ($line['id_produit'] ?? '') === (string) $product['id'] ? 'selected' : '' ?>>
                                    <?= esc($product['libelle']) ?> — <?= esc($product['categorie']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-field">
                        <label>Quantité</label>
                        <input name="quantites[]" type="number" min="0.001" step="0.001" required
                            value="<?= esc($line['qte'] ?? '') ?>" placeholder="Ex. 2">
                    </div>
                    <button type="button" class="button-remove-line" data-remove-line aria-label="Supprimer cette ligne">Supprimer</button>
                </div>
            <?php endforeach; ?>
        </div>
        <?php if ($products === []): ?>
            <p class="notice notice-error">Aucun produit n’est disponible. Ajoutez d’abord des produits dans le catalogue.</p>
        <?php endif; ?>
    </div>

    <div class="form-actions">
        <a class="button button-secondary" href="<?= site_url('demandes') ?>">Annuler</a>
        <button type="submit" class="button button-primary" <?= $products === [] ? 'disabled' : '' ?>>Prévisualiser</button>
    </div>
</form>

<template data-line-template>
    <div class="demande-line" data-line>
        <div class="form-field">
            <label>Produit</label>
            <select name="produits[]" required>
                <option value="">Sélectionner un produit</option>
                <?php foreach ($products as $product): ?>
                    <option value="<?= esc($product['id']) ?>"><?= esc($product['libelle']) ?> — <?= esc($product['categorie']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-field">
            <label>Quantité</label>
            <input name="quantites[]" type="number" min="0.001" step="0.001" required placeholder="Ex. 2">
        </div>
        <button type="button" class="button-remove-line" data-remove-line aria-label="Supprimer cette ligne">Supprimer</button>
    </div>
</template>

<?= $this->endSection() ?>

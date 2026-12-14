<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<div class="demandes-heading">
    <div>
        <h2><?= esc($title) ?></h2>
        <p>Un produit doit être associé à une catégorie existante.</p>
    </div>
    <a class="button button-secondary" href="<?= site_url('produits') ?>">Retour au catalogue</a>
</div>

<?php foreach (($errors ?? []) as $error): ?>
    <div class="notice notice-error" role="alert"><?= esc($error) ?></div>
<?php endforeach; ?>

<?php if ($categories === []): ?>
    <div class="notice notice-error" role="alert">Aucune catégorie n’est configurée. Le produit ne peut pas être enregistré.</div>
<?php endif; ?>

<form
    action="<?= $produit === null ? site_url('produits') : site_url('produits/' . $produit['id'] . '/modifier') ?>"
    method="post"
    class="content-card"
>
    <?= csrf_field() ?>

    <div class="card-header">
        <h3>Informations du produit</h3>
    </div>
    <div class="card-body form-grid">
        <div class="form-field form-field-wide">
            <label for="libelle">Nom du produit</label>
            <input
                id="libelle"
                name="libelle"
                type="text"
                maxlength="150"
                required
                value="<?= esc(old('libelle', $produit['libelle'] ?? '')) ?>"
            >
        </div>
        <div class="form-field form-field-wide">
            <label for="id_categorie">Catégorie</label>
            <select id="id_categorie" name="id_categorie" required>
                <option value="">Sélectionner une catégorie</option>
                <?php foreach ($categories as $categorie): ?>
                    <?php $selectedCategoryId = old('id_categorie', $produit['id_categorie'] ?? ''); ?>
                    <option value="<?= esc($categorie['id']) ?>" <?= (string) $selectedCategoryId === (string) $categorie['id'] ? 'selected' : '' ?>>
                        <?= esc($categorie['libelle']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>

    <div class="form-actions">
        <a class="button button-secondary" href="<?= site_url('produits') ?>">Annuler</a>
        <button class="button button-primary" type="submit" <?= $categories === [] ? 'disabled' : '' ?>>
            <?= $produit === null ? 'Créer le produit' : 'Enregistrer les modifications' ?>
        </button>
    </div>
</form>

<?= $this->endSection() ?>

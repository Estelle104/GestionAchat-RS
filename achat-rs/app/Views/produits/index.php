<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<div class="demandes-heading">
    <div>
        <h2>Catalogue des produits</h2>
        <p>Consultez et gérez les produits disponibles pour les demandes d’achat.</p>
    </div>
    <a class="button button-primary" href="<?= site_url('produits/nouveau') ?>">+ Nouveau produit</a>
</div>

<?php if (! empty($success)): ?>
    <div class="notice notice-success" role="status"><?= esc($success) ?></div>
<?php endif; ?>
<?php foreach (($errors ?? []) as $error): ?>
    <div class="notice notice-error" role="alert"><?= esc($error) ?></div>
<?php endforeach; ?>

<section class="content-card">
    <?php
    $hasFilters = ($filters['q'] ?? '') !== '' || ($filters['categorie'] ?? '') !== '';
    ?>
    <form class="filter-bar" method="get" action="<?= site_url('produits') ?>">
        <div class="filter-field filter-search">
            <label for="filter-q">Recherche</label>
            <input
                type="search"
                id="filter-q"
                name="q"
                value="<?= esc($filters['q'] ?? '') ?>"
                placeholder="Rechercher un produit"
            >
        </div>
        <div class="filter-field filter-category">
            <label for="filter-categorie">Catégorie</label>
            <select id="filter-categorie" name="categorie">
                <option value="">Toutes les catégories</option>
                <?php foreach ($categories as $categorie): ?>
                    <option value="<?= esc($categorie['id']) ?>" <?= (string) ($filters['categorie'] ?? '') === (string) $categorie['id'] ? 'selected' : '' ?>>
                        <?= esc($categorie['libelle']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="filter-actions">
            <button type="submit" class="button button-primary">Filtrer</button>
            <?php if ($hasFilters): ?>
                <a class="button button-secondary" href="<?= site_url('produits') ?>">Réinitialiser</a>
            <?php endif; ?>
        </div>
    </form>

    <?php if ($produits === []): ?>
        <div class="empty-state">
            <?php if ($hasFilters): ?>
                <h3>Aucun produit trouvé</h3>
                <p>Aucun produit ne correspond aux filtres sélectionnés.</p>
            <?php else: ?>
                <h3>Aucun produit</h3>
                <p>Ajoutez un produit pour le rendre disponible dans les demandes d’achat.</p>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Produit</th>
                        <th>Catégorie</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($produits as $produit): ?>
                        <tr>
                            <td><?= esc($produit['libelle']) ?></td>
                            <td><?= esc($produit['categorie']) ?></td>
                            <td>
                                <div class="table-actions">
                                    <a class="table-link" href="<?= site_url('produits/' . $produit['id'] . '/modifier') ?>">Modifier</a>
                                    <form action="<?= site_url('produits/' . $produit['id'] . '/supprimer') ?>" method="post" onsubmit="return confirm('Confirmer la suppression de ce produit ?')">
                                        <?= csrf_field() ?>
                                        <button class="product-delete-button" type="submit">Supprimer</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?= $this->endSection() ?>

<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="demandes-heading">
    <div>
        <h2>Bons de commande</h2>
        <p>Créez un bon à partir d’un proforma approuvé par le DG.</p>
    </div>
</div>
<?php if ($success): ?>
<div class="notice notice-success">
    <?= esc($success) ?>
</div>
<?php endif; ?>
<?php if ($error): ?>
<div class="notice notice-error">
    <?= esc($error) ?>
</div>
<?php endif; ?>
<section class="content-card">
    <div class="card-header">
        <h3>Proformas disponibles</h3>
    </div>
    <?php if ($proformas === []): ?>
    <div class="card-body">Aucun proforma approuvé n’est disponible.</div>
    <?php else: ?>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Proforma</th>
                    <th>Fournisseur</th>
                    <th>Demande</th>
                    <th>Montant</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($proformas as $proforma): ?>
                <tr>
                    <td>
                        <?= esc($proforma['libelle']) ?>
                    </td>
                    <td>
                        <?= esc($proforma['fournisseur']) ?>
                    </td>
                    <td>
                        <?= esc($proforma['demande']) ?>
                    </td>
                    <td>
                        <?= esc($proforma['montant_total']) ?>
                    </td>
                    <td>
                        <form method="post" action="<?= site_url('commandes/creer') ?>">
                            <?= csrf_field() ?><input type="hidden" name="id_proforma"
                                value="<?= esc($proforma['id']) ?>"><input type="hidden" name="libelle"
                                value="BC - <?= esc($proforma['libelle']) ?>"><button class="button button-primary"
                                type="submit">Créer</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</section>
<section class="content-card">
    <div class="card-header">
        <h3>Bons créés</h3>
    </div>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Libellé</th>
                    <th>Fournisseur</th>
                    <th>Date</th>
                    <th>État</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($commandes as $commande): ?>
                <tr>
                    <td>
                        <?= esc($commande['libelle']) ?>
                    </td>
                    <td>
                        <?= esc($commande['fournisseur']) ?>
                    </td>
                    <td>
                        <?= esc(date('d/m/Y', strtotime($commande['date_creation']))) ?>
                    </td>
                    <td>
                        <?= esc($commande['etat']) ?>
                    </td>
                    <td><a class="table-link" href="<?= site_url('commandes/' . $commande['id']) ?>">Voir</a></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?= $this->endSection() ?>
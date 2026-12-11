<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<div class="demandes-heading">
    <div>
        <h2><?= esc($proforma['libelle']) ?></h2>
        <p>Proforma n°<?= esc($proforma['id']) ?> — demande n°<?= esc($proforma['id_demande']) ?></p>
    </div>
    <a class="button button-secondary" href="<?= site_url('proformas') ?>">
        <?= $isFournisseur ? 'Retour à mes proformas' : 'Retour aux proformas' ?>
    </a>
</div>

<?php if (! empty($success)): ?>
    <div class="notice notice-success" role="status"><?= esc($success) ?></div>
<?php endif; ?>
<?php foreach (($errors ?? []) as $error): ?>
    <div class="notice notice-error" role="alert"><?= esc($error) ?></div>
<?php endforeach; ?>

<?php if ($isFournisseur): ?>
    <?php if ($proforma['etat'] !== ($etatCree ?? 'Créé')): ?>
        <div class="notice notice-error" role="status">
            Cette consultation est clôturée (état : <?= esc($proforma['etat']) ?>).
            Ce proforma n’est plus modifiable.
        </div>
    <?php elseif (empty($proforma['date_livraison'])): ?>
        <div class="notice notice-success proforma-cta" role="status">
            <span>Ce proforma vous est destiné. Complétez vos prix et rendez-le à l’entreprise.</span>
            <a class="button button-primary" href="<?= site_url('proformas/' . $proforma['id'] . '/remplir') ?>">
                Remplir et rendre
            </a>
        </div>
    <?php else: ?>
        <div class="notice notice-success" role="status">
            Ce proforma a été rendu à l’entreprise. Il n’est plus modifiable.
        </div>
    <?php endif; ?>
<?php elseif (! empty($canDecide)): ?>
    <div class="notice notice-success proforma-cta" role="status">
        <span>Comparez les offres rendues de cette demande et rendez la décision.</span>
        <a class="button button-primary"
            href="<?= site_url('proformas/comparer/' . $proforma['id_demande']) ?>">Comparer les offres</a>
    </div>
<?php endif; ?>

<section class="content-card proforma-section">
    <div class="card-header"><h3>Informations du proforma</h3></div>
    <div class="card-body detail-grid">
        <div><span class="detail-label">Fournisseur</span><strong><?= esc($proforma['fournisseur']) ?></strong></div>
        <div><span class="detail-label">État</span><strong><span class="status-badge"><?= esc($proforma['etat']) ?></span></strong></div>
        <div><span class="detail-label">Demande</span><strong><?= esc($proforma['demande']) ?></strong></div>
        <div><span class="detail-label">Livraison souhaitée</span><strong><?= empty($proforma['date_besoin'])
            ? 'Non précisée'
            : esc(date('d/m/Y', strtotime($proforma['date_besoin']))) ?></strong></div>
        <div><span class="detail-label">Date de création</span><strong><?= esc(date('d/m/Y H:i', strtotime($proforma['date_creation']))) ?></strong></div>
        <div><span class="detail-label">Date de rendu</span><strong><?= empty($proforma['date_livraison'])
            ? 'Non rendu'
            : esc(date('d/m/Y', strtotime($proforma['date_livraison']))) ?></strong></div>
        <div><span class="detail-label">Échéance de paiement</span><strong><?= empty($proforma['date_echeance_paiement'])
            ? 'Non renseignée'
            : esc(date('d/m/Y', strtotime($proforma['date_echeance_paiement']))) ?></strong></div>
        <div><span class="detail-label">Frais de livraison</span><strong><?= esc(number_format((float) ($proforma['prix_livraison'] ?? 0), 2, ',', ' ')) ?> Ar</strong></div>
        <div><span class="detail-label">Montant total</span><strong><?= esc(number_format((float) ($proforma['montant_total'] ?? 0), 2, ',', ' ')) ?> Ar</strong></div>
        <div class="form-field-wide">
            <span class="detail-label">Description de la demande</span>
            <p><?= nl2br(esc($proforma['demande_description'] ?? '—')) ?></p>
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
                    <th>Prix unitaire</th>
                    <th>Montant</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($lignes as $ligne): ?>
                    <tr>
                        <td><?= esc($ligne['produit']) ?></td>
                        <td><?= esc($ligne['categorie']) ?></td>
                        <td><?= esc($ligne['qte']) ?></td>
                        <td><?= esc(number_format((float) ($ligne['prix_unitaire'] ?? 0), 2, ',', ' ')) ?> Ar</td>
                        <td><?= esc(number_format((float) ($ligne['montant_fille'] ?? 0), 2, ',', ' ')) ?> Ar</td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="card-body form-note">
        À la génération, les informations commerciales sont vides : les prix, les dates de livraison et d’échéance
        de paiement seront renseignés par le fournisseur lors du rendu du proforma.
    </div>
</section>

<?= $this->endSection() ?>

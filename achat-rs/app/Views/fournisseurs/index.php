<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<div class="demandes-heading">
    <div>
        <h2>Fournisseurs</h2>
        <p>Liste des fournisseurs enregistrés dans le système.</p>
    </div>
</div>

<section class="content-card">
    <?php if ($fournisseurs === []): ?>
        <div class="empty-state">
            <h3>Aucun fournisseur</h3>
            <p>Aucun fournisseur n’est actuellement enregistré.</p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Nom</th>
                        <th>Adresse e-mail</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($fournisseurs as $fournisseur): ?>
                        <tr>
                            <td><?= esc($fournisseur['nom']) ?></td>
                            <td>
                                <a class="table-link" href="mailto:<?= esc($fournisseur['email'], 'attr') ?>">
                                    <?= esc($fournisseur['email']) ?>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?= $this->endSection() ?>

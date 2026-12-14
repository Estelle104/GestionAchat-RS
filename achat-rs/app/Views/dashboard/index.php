<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<div class="welcome-section">

    <div>
        <h2>Bonjour ! 👋</h2>
        <p>Voici un aperçu de votre activité.</p>
    </div>

</div>


<div class="dashboard-cards">

    <div class="stat-card">

        <div class="stat-icon green">
            ▤
        </div>

        <div>
            <span class="stat-label">Demandes d'achat</span>
            <h3><?= esc($overview['demandes'] ?? 0) ?></h3>
            <small>Demandes enregistrées</small>
        </div>

    </div>


    <div class="stat-card">

        <div class="stat-icon blue">
            ◈
        </div>

        <div>
            <span class="stat-label">Produits</span>
            <h3><?= esc($overview['produits'] ?? 0) ?></h3>
            <small>Produits enregistrés</small>
        </div>

    </div>


    <div class="stat-card">

        <div class="stat-icon orange">
            ▣
        </div>

        <div>
            <span class="stat-label">Commandes</span>
            <h3><?= esc($overview['commandes'] ?? 0) ?></h3>
            <small>Commandes effectuées</small>
        </div>

    </div>


    <div class="stat-card">

        <div class="stat-icon purple">
            ◉
        </div>

        <div>
            <span class="stat-label">Budget disponible</span>
            <h3><?= esc(number_format((float) ($overview['budget'] ?? 0), 0, ',', ' ')) ?> Ar</h3>
            <small>Budget restant</small>
        </div>

    </div>

</div>


<div class="content-card">

    <div class="card-header">

        <h3>Activité récente</h3>

    </div>

    <div class="card-body">

        <?php if (empty($recentDemandes)): ?>
            <p>Aucune demande d’achat n’a encore été enregistrée.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data-table">
                    <thead><tr><th>Demande</th><th>Demandeur</th><th>Date</th><th>État</th></tr></thead>
                    <tbody>
                        <?php foreach ($recentDemandes as $demande): ?>
                            <tr>
                                <td><strong><?= esc($demande['libelle']) ?></strong></td>
                                <td><?= esc($demande['demandeur']) ?></td>
                                <td><?= esc(date('d/m/Y', strtotime($demande['date_creation']))) ?></td>
                                <td><span class="status-badge"><?= esc($demande['etat']) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

    </div>

</div>

<?= $this->endSection() ?>

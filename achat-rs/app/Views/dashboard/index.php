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
            <h3>125</h3>
            <small>Demandes enregistrées</small>
        </div>

    </div>


    <div class="stat-card">

        <div class="stat-icon blue">
            ◈
        </div>

        <div>
            <span class="stat-label">Produits</span>
            <h3>84</h3>
            <small>Produits enregistrés</small>
        </div>

    </div>


    <div class="stat-card">

        <div class="stat-icon orange">
            ▣
        </div>

        <div>
            <span class="stat-label">Commandes</span>
            <h3>32</h3>
            <small>Commandes effectuées</small>
        </div>

    </div>


    <div class="stat-card">

        <div class="stat-icon purple">
            ◉
        </div>

        <div>
            <span class="stat-label">Budget disponible</span>
            <h3>15 M Ar</h3>
            <small>Budget restant</small>
        </div>

    </div>

</div>


<div class="content-card">

    <div class="card-header">

        <h3>Bienvenue sur votre application</h3>

    </div>

    <div class="card-body">

        <p>
            Votre espace de gestion des achats est prêt.
            Vous pourrez suivre les demandes, les fournisseurs,
            les commandes, les livraisons et les stocks depuis cette interface.
        </p>

    </div>

</div>

<?= $this->endSection() ?>
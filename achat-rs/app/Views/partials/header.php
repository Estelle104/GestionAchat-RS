<header class="main-header">

    <div class="header-left">

        <button class="menu-toggle" id="menuToggle" aria-label="Ouvrir le menu">
            ☰
        </button>

        <div>
            <h1><?= esc($title ?? 'Tableau de bord') ?></h1>

            <p>Bienvenue dans votre espace de gestion.</p>
        </div>

    </div>

    <div class="header-right">

        <div class="header-date">
            <?= date('d/m/Y') ?>
        </div>

    </div>

</header>
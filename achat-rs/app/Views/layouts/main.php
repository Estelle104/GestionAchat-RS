<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= esc($title ?? 'Gestion des achats') ?></title>

    <link rel="stylesheet" href="<?= base_url('assets/style.css') ?>">
</head>

<body>

    <div class="app-container">

        <!-- Sidebar -->
        <?= $this->include('partials/sidebar') ?>

        <!-- Overlay pour mobile -->
        <div class="sidebar-overlay" id="sidebarOverlay"></div>

        <!-- Partie principale -->
        <div class="main-wrapper">

            <?= $this->include('partials/header') ?>

            <main class="page-content">
                <?= $this->renderSection('content') ?>
            </main>

        </div>

    </div>

    <script src="<?= base_url('js/app.js') ?>"></script>
    <script src="<?= base_url('js/table-tools.js?v=3') ?>"></script>

</body>
</html>

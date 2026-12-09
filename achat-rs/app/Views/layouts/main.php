<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= $title ?? 'Mon application' ?></title>

    <link rel="stylesheet" href="<?= base_url('assets/css/style.css') ?>">
</head>

<body>

    <?= $this->include('partials/header') ?>

    <div class="container">

        <?= $this->include('partials/sidebar') ?>

        <main class="content">
            <?= $this->renderSection('content') ?>
        </main>

    </div>

    <?= $this->include('partials/footer') ?>

    <script src="<?= base_url('assets/js/app.js') ?>"></script>

</body>
</html>
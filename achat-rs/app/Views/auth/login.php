<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title ?? 'Connexion') ?> - Gestion des achats</title>
    <link rel="stylesheet" href="<?= base_url('assets/style.css') ?>">
</head>

<body class="auth-page">
    <main class="auth-card">
        <div class="auth-brand">
            <div class="brand-logo" aria-hidden="true">GA</div>
            <h1>Gestion des achats</h1>
            <p>Connectez-vous pour accéder à votre espace.</p>
        </div>

        <?php if ($error = ($error ?? session()->getFlashdata('error'))): ?>
            <div class="auth-alert" role="alert"><?= esc($error) ?></div>
        <?php endif; ?>

        <?php foreach (session()->getFlashdata('errors') ?? [] as $error): ?>
            <div class="auth-alert" role="alert"><?= esc($error) ?></div>
        <?php endforeach; ?>

        <form action="<?= site_url('login') ?>" method="post">
            <?= csrf_field() ?>

            <div class="auth-field">
                <label for="email">Adresse e-mail</label>
                <input
                    id="email"
                    name="email"
                    type="email"
                    value="<?= esc(session()->getFlashdata('oldEmail') ?? '') ?>"
                    autocomplete="email"
                    maxlength="150"
                    required
                    autofocus
                >
            </div>

            <div class="auth-field">
                <label for="password">Mot de passe</label>
                <input
                    id="password"
                    name="password"
                    type="password"
                    autocomplete="current-password"
                    required
                >
            </div>

            <button type="submit" class="auth-submit">Se connecter</button>
        </form>

        <p class="auth-hint">Utilisez l’adresse e-mail et le mot de passe associés à votre compte.</p>
    </main>
</body>

</html>

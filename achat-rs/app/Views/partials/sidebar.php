<?php
use App\Models\NotificationModel;

$currentPage = service('uri')->getSegment(1);
$role = strtolower(trim((string) session()->get('user_role')));
$typeUtilisateur = strtolower(trim((string) session()->get('user_type')));
$peutVoirDemandes = $typeUtilisateur === 'entreprise'
    && in_array($role, ['manager', 'stock', 'finance', 'dg'], true);
$notifications = (new NotificationModel())->forCurrentUser();

$menus = [
    [
        'titre' => 'Tableau de bord',
        'url' => 'dashboard',
        'icon' => '▦'
    ],
    [
        'titre' => 'Demandes d\'achat',
        'url' => 'demandes',
        'icon' => '▤',
        'visible' => $peutVoirDemandes,
    ],
    [
        'titre' => 'Produits',
        'url' => 'produits',
        'icon' => '◈'
    ],
    [
        'titre' => 'Fournisseurs',
        'url' => 'fournisseurs',
        'icon' => '♧'
    ],
    [
        'titre' => 'Proformas',
        'url' => 'proformas',
        'icon' => '▧'
    ],
    [
        'titre' => 'Commandes',
        'url' => 'commandes',
        'icon' => '▣'
    ],
    [
        'titre' => 'Livraisons',
        'url' => 'livraisons',
        'icon' => '⇢'
    ],
    [
        'titre' => 'Réceptions',
        'url' => 'receptions',
        'icon' => '✓'
    ],
    [
        'titre' => 'Factures',
        'url' => 'factures',
        'icon' => '▨'
    ],
    [
        'titre' => 'Stocks',
        'url' => 'stocks',
        'icon' => '▥'
    ],
    [
        'titre' => 'Budgets',
        'url' => 'budgets',
        'icon' => '◉'
    ]
];
?>

<aside class="sidebar" id="sidebar">

    <!-- Logo et nom de l'application -->
    <div class="sidebar-brand">

        <div class="brand-logo">
            GA
        </div>

        <div class="brand-info">
            <h2>Gestion Achats</h2>
            <span>Administration</span>
        </div>

        <button class="sidebar-close" id="sidebarClose" aria-label="Fermer le menu">
            &times;
        </button>

    </div>

    <!-- Navigation -->
    <div class="sidebar-navigation">

        <p class="menu-label">MENU PRINCIPAL</p>

        <nav class="sidebar-menu">

            <?php foreach ($menus as $menu): ?>
                <?php if (($menu['visible'] ?? true) === false) continue; ?>

                <a
                    href="<?= base_url($menu['url']) ?>"
                    class="menu-item <?= $currentPage === $menu['url'] ? 'active' : '' ?>"
                >

                    <span class="menu-icon">
                        <?= $menu['icon'] ?>
                    </span>

                    <span><?= esc($menu['titre']) ?></span>
                    <?php if (($notifications[$menu['url']] ?? 0) > 0): ?>
                        <span class="menu-badge" aria-label="<?= esc($notifications[$menu['url']]) ?> notification(s)"><?= esc($notifications[$menu['url']]) ?></span>
                    <?php endif; ?>

                </a>

            <?php endforeach; ?>

        </nav>

    </div>

    <!-- Profil utilisateur en bas -->
    <div class="sidebar-profile">

        <div class="profile-avatar">
            <?= strtoupper(substr($nomUtilisateur ?? 'U', 0, 1)) ?>
        </div>

        <div class="profile-info">

            <strong><?= esc($nomUtilisateur ?? 'Utilisateur') ?></strong>

            <span><?= esc($roleUtilisateur ?? 'Utilisateur') ?></span>

        </div>

        <form action="<?= site_url('logout') ?>" method="post">
            <?= csrf_field() ?>
            <button type="submit" class="logout-button" title="Déconnexion" aria-label="Déconnexion">
                ⇥
            </button>
        </form>

    </div>

</aside>

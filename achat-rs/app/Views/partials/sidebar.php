<?php
use App\Models\NotificationModel;

$currentPage = service('uri')->getSegment(1);
$role = strtolower(trim((string) session()->get('user_role')));
$typeUtilisateur = strtolower(trim((string) session()->get('user_type')));
$estEntreprise = $typeUtilisateur === 'entreprise';
$estFournisseur = $typeUtilisateur === 'fournisseur';
$rolesEntreprise = ['manager', 'stock', 'finance', 'dg'];
$notifications = (new NotificationModel())->forCurrentUser();

$menus = [
    [
        'titre' => 'Tableau de bord',
        'url' => 'dashboard',
        'icon' => '▦',
        'visible' => true,
    ],
    [
        'titre' => 'Demandes d\'achat',
        'url' => 'demandes',
        'icon' => '▤',
        'visible' => $estEntreprise && in_array($role, $rolesEntreprise, true),
    ],
    [
        'titre' => 'Produits',
        'url' => 'produits',
        'icon' => '◈',
        'visible' => $estEntreprise && in_array($role, ['manager', 'stock'], true),
    ],
    [
        'titre' => 'Fournisseurs',
        'url' => 'fournisseurs',
        'icon' => '♧',
        'visible' => $estEntreprise && in_array($role, ['manager', 'dg'], true),
    ],
    [
        'titre' => 'Proformas',
        'url' => 'proformas',
        'icon' => '▧',
        'visible' => $estEntreprise || $estFournisseur,
    ],
    [
        'titre' => 'Commandes',
        'url' => 'commandes',
        'icon' => '▣',
        'visible' => $estEntreprise && in_array($role, ['commerce', 'finance'], true),
    ],
    [
        'titre' => 'Livraisons',
        'url' => 'livraisons',
        'icon' => '⇢',
        'visible' => $estFournisseur,
    ],
    [
        'titre' => 'Réceptions',
        'url' => 'receptions',
        'icon' => '✓',
        'visible' => $estEntreprise && $role === 'stock',
    ],
    [
        'titre' => 'Factures',
        'url' => 'factures',
        'icon' => '▨',
        'visible' => $estEntreprise && in_array($role, $rolesEntreprise, true),
    ],
    [
        'titre' => 'Stocks',
        'url' => 'stocks',
        'icon' => '▥',
        'visible' => true,
    ],
    [
        'titre' => 'Budgets',
        'url' => 'budgets',
        'icon' => '◉',
        'visible' => false,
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

<?php
$filters = $filters ?? ['q' => '', 'date_debut' => null, 'date_fin' => null];
$searchPlaceholder = $searchPlaceholder ?? 'Rechercher…';
$action = $action ?? current_url();
$resetUrl = $resetUrl ?? $action;
$activeFilters = ($filters['q'] ?? '') !== ''
    || ! empty($filters['date_debut'])
    || ! empty($filters['date_fin']);
?>
<form class="filter-bar" method="get" action="<?= esc($action) ?>">
    <div class="filter-field filter-search">
        <label for="filter-q">Recherche</label>
        <input type="search" id="filter-q" name="q"
            value="<?= esc($filters['q'] ?? '') ?>"
            placeholder="<?= esc($searchPlaceholder) ?>">
    </div>
    <div class="filter-field">
        <label for="filter-date-debut">Du</label>
        <input type="date" id="filter-date-debut" name="date_debut"
            value="<?= esc($filters['date_debut'] ?? '') ?>">
    </div>
    <div class="filter-field">
        <label for="filter-date-fin">Au</label>
        <input type="date" id="filter-date-fin" name="date_fin"
            value="<?= esc($filters['date_fin'] ?? '') ?>">
    </div>
    <div class="filter-actions">
        <button type="submit" class="button button-primary">Filtrer</button>
        <?php if ($activeFilters): ?>
            <a class="button button-secondary" href="<?= esc($resetUrl) ?>">Réinitialiser</a>
        <?php endif; ?>
    </div>
</form>

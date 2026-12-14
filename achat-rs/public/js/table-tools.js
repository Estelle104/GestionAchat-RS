/* Outils communs pour les listes : recherche, tri, affichage et pagination. */
(function () {
    'use strict';

    function initTables() {
        document.querySelectorAll('table.data-table').forEach(initTable);
    }

    function initTable(table) {
        var body = table.tBodies[0];
        if (!body || !body.rows.length || table.dataset.tableTools === '1') return;
        table.dataset.tableTools = '1';

        var rows = Array.from(body.rows);
        var page = 1;
        var perPage = 10;
        var query = '';
        var sortColumn = -1;
        var ascending = true;
        var headers = Array.from(table.tHead ? table.tHead.rows[0].cells : []);
        var wrapper = table.closest('.table-wrap') || table.parentElement;
        var tools = document.createElement('div');
        tools.className = 'table-tools';
        tools.innerHTML = '<label>Rechercher <input type="search" class="table-search" placeholder="Rechercher…"></label>' +
            '<label>Afficher <select class="table-size"><option value="10">10</option><option value="25">25</option><option value="50">50</option><option value="100">100</option></select> lignes</label>';
        wrapper.parentNode.insertBefore(tools, wrapper);
        var search = tools.querySelector('.table-search');
        var size = tools.querySelector('.table-size');
        var pager = document.createElement('nav');
        pager.className = 'table-pagination';
        wrapper.parentNode.insertBefore(pager, wrapper.nextSibling);

        headers.forEach(function (header, index) {
            var label = header.textContent.trim().toLocaleLowerCase();
            if (!label || /^(action|actions)$/.test(label) || header.querySelector('.sr-only')) {
                header.classList.add('no-sort');
                return;
            }
            header.classList.add('sortable');
            header.setAttribute('title', 'Trier');
            header.addEventListener('click', function () {
                if (sortColumn === index) ascending = !ascending;
                else { sortColumn = index; ascending = true; }
                page = 1; render();
            });
        });

        function filtered() {
            var needle = query.toLocaleLowerCase();
            return rows.filter(function (row) { return !needle || row.textContent.toLocaleLowerCase().indexOf(needle) !== -1; });
        }
        function sortableValue(value) {
            var text = value.replace(/\u00a0/g, ' ').trim();
            var frenchDate = text.match(/^(\d{1,2})[\/-](\d{1,2})[\/-](\d{4})/);
            var isoDate = text.match(/^(\d{4})[\/-](\d{1,2})[\/-](\d{1,2})/);
            if (frenchDate) return {type: 'number', value: Date.UTC(+frenchDate[3], +frenchDate[2] - 1, +frenchDate[1])};
            if (isoDate) return {type: 'number', value: Date.UTC(+isoDate[1], +isoDate[2] - 1, +isoDate[3])};
            var number = text.replace(/[^0-9,.-]/g, '').replace(/\s/g, '').replace(',', '.');
            if (number && /^-?\d+(\.\d+)?$/.test(number)) return {type: 'number', value: Number(number)};
            return {type: 'text', value: text.toLocaleLowerCase()};
        }
        function render() {
            headers.forEach(function (header, index) {
                if (!header.classList.contains('sortable')) return;
                header.classList.toggle('sort-active', sortColumn === index);
                header.dataset.sortDirection = sortColumn === index ? (ascending ? 'asc' : 'desc') : '';
            });
            var result = filtered();
            if (sortColumn >= 0) result.sort(function (a, b) {
                var av = a.cells[sortColumn] ? a.cells[sortColumn].textContent.trim() : '';
                var bv = b.cells[sortColumn] ? b.cells[sortColumn].textContent.trim() : '';
                var left = sortableValue(av);
                var right = sortableValue(bv);
                var comparison = left.type === 'number' && right.type === 'number'
                    ? left.value - right.value
                    : String(left.value).localeCompare(String(right.value), 'fr', {numeric: true, sensitivity: 'base'});
                return ascending ? comparison : -comparison;
            });
            var pages = Math.max(1, Math.ceil(result.length / perPage));
            page = Math.min(page, pages);
            rows.forEach(function (row) { row.hidden = true; });
            result.slice((page - 1) * perPage, page * perPage).forEach(function (row) { row.hidden = false; });
            pager.innerHTML = '';
            if (result.length > perPage) {
                var info = document.createElement('span');
                info.textContent = 'Page ' + page + ' / ' + pages + ' (' + result.length + ' résultat' + (result.length > 1 ? 's' : '') + ')';
                pager.appendChild(info);
                [page > 1 ? page - 1 : 0, page < pages ? page + 1 : 0].forEach(function (target, i) {
                    if (!target) return;
                    var button = document.createElement('button');
                    button.type = 'button'; button.className = 'button button-secondary';
                    button.textContent = i ? 'Suivant' : 'Précédent';
                    button.addEventListener('click', function () { page = target; render(); });
                    pager.appendChild(button);
                });
            }
        }
        search.addEventListener('input', function () { query = search.value; page = 1; render(); });
        size.addEventListener('change', function () { perPage = Number(size.value); page = 1; render(); });
        render();
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initTables);
    else initTables();
    // Secours pour les pages dont le contenu est injecté après le chargement initial.
    window.addEventListener('load', initTables);
})();

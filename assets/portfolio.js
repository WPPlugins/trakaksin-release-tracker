/* SPDX-License-Identifier: GPL-2.0-or-later */
(function () {
    'use strict';
    const __ = window.wp.i18n.__;
    const _n = window.wp.i18n._n;
    const sprintf = window.wp.i18n.sprintf;
    function init(root) {
        root.querySelectorAll('.trakaksin-portfolio .trakaksin-table').forEach(function (table) {
            if (!window.DataTable || window.DataTable.isDataTable(table)) return;
            const wrap = table.closest('.trakaksin-portfolio');
            const column = Number(wrap.dataset.sortColumn);
            const pageSize = Number(wrap.dataset.pageSize) || 25;
            const actions = wrap.querySelector('.trakaksin-actions');
            const filter = wrap.querySelector('.trakaksin-type-filter');
            const number = new Intl.NumberFormat(document.documentElement.lang || undefined);
            const title = wrap.querySelector('.trakaksin-table-title');
            const topEnd = ['pageLength'];
            if (wrap.dataset.search !== '0') topEnd.push('search');
            // Moved but left hidden: the extension that handles the buttons reveals them.
            if (actions && actions.children.length) topEnd.push(function () { return actions; });
            const api = new window.DataTable(table, {
                layout: {
                    topStart: title ? function () { title.hidden = false; return title; } : null,
                    topEnd: topEnd,
                    bottomStart: 'info',
                    bottomEnd: { paging: { firstLast: false } }
                },
                responsive: {
                    details: {
                        type: 'column',
                        target: 0,
                        renderer: window.DataTable.Responsive.renderer.listHiddenNodes()
                    }
                },
                columnDefs: [
                    { targets: 0, className: 'all trakaksin-sl dtr-control', orderable: false, searchable: false, responsivePriority: 1, width: '1%' },
                    { targets: '.trakaksin-item', className: 'all trakaksin-item', responsivePriority: 2, width: '280px' },
                    { targets: '.trakaksin-metric', className: 'trakaksin-metric', responsivePriority: 10, width: '1%' }
                ],
                order: column >= 1 ? [[column, wrap.dataset.sortOrder === 'asc' ? 'asc' : 'desc']] : [],
                pageLength: pageSize,
                lengthMenu: Array.from(new Set([pageSize, 10, 25, 50, 100])).sort(function (a, b) { return a - b; }),
                searching: wrap.dataset.search !== '0' || !!filter,
                infoCallback: function (settings, start, end, max, total) {
                    if (!total && !max) return __('No items to show', 'trakaksin-release-tracker');
                    /* translators: 1: first row, 2: last row, 3: matching item count. */
                    let text = sprintf(_n('Showing %1$s–%2$s of %3$s item', 'Showing %1$s–%2$s of %3$s items', total, 'trakaksin-release-tracker'), number.format(start), number.format(end), number.format(total));
                    if (total !== max) {
                        /* translators: %s: total item count before filtering. */
                        text += ' ' + sprintf(_n('(filtered from %s item)', '(filtered from %s items)', max, 'trakaksin-release-tracker'), number.format(max));
                    }
                    return text;
                },
                language: {
                    search: __('Search:', 'trakaksin-release-tracker'),
                    searchPlaceholder: __('Find an item…', 'trakaksin-release-tracker'),
                    lengthMenu: __('Rows per page: _MENU_', 'trakaksin-release-tracker'),
                    infoEmpty: __('No items to show', 'trakaksin-release-tracker'),
                    zeroRecords: __('No matching items', 'trakaksin-release-tracker'),
                    emptyTable: __('No items available', 'trakaksin-release-tracker'),
                    paginate: { first: '«', previous: __('‹ Prev', 'trakaksin-release-tracker'), next: __('Next ›', 'trakaksin-release-tracker'), last: '»' },
                    aria: {
                        orderable: __('Activate to sort', 'trakaksin-release-tracker'),
                        orderableReverse: __('Activate to reverse sorting', 'trakaksin-release-tracker'),
                        orderableRemove: __('Activate to remove sorting', 'trakaksin-release-tracker'),
                        paginate: {
                            first: __('First page', 'trakaksin-release-tracker'),
                            previous: __('Previous page', 'trakaksin-release-tracker'),
                            next: __('Next page', 'trakaksin-release-tracker'),
                            last: __('Last page', 'trakaksin-release-tracker'),
                            number: __('Page ', 'trakaksin-release-tracker')
                        }
                    }
                }
            });
            function numberRows() {
                const start = api.page.info().start;
                api.column(0, { page: 'current' }).nodes().each(function (cell, index) {
                    cell.textContent = start + index + 1;
                    cell.setAttribute('aria-label', __('Show or hide item details', 'trakaksin-release-tracker'));
                });
            }
            api.on('draw', numberRows);
            numberRows();
            if (filter) {
                filter.hidden = false;
                filter.addEventListener('click', function (event) {
                    const button = event.target.closest('button[data-trakaksin-type]');
                    if (!button) return;
                    const type = button.dataset.trakaksinType;
                    api.search.fixed('trakaksin-type', type === 'all' ? null : function (data, row, index) {
                        return api.row(index).node().dataset.trakaksinType === type;
                    }).draw();
                    if (title && title.dataset[type]) title.textContent = title.dataset[type];
                    filter.querySelectorAll('button').forEach(function (control) {
                        control.setAttribute('aria-pressed', String(control === button));
                    });
                    const summary = filter.querySelector('template[data-trakaksin-summary="' + type + '"]');
                    wrap.querySelector('.trakaksin-summary').replaceWith(summary.content.cloneNode(true));
                });
            }
            wrap.querySelectorAll('.trakaksin-attention-toggle').forEach(function (toggle) {
                const more = document.getElementById(toggle.getAttribute('aria-controls'));
                more.hidden = true;
                toggle.hidden = false;
                toggle.setAttribute('aria-expanded', 'false');
                toggle.addEventListener('click', function () {
                    more.hidden = !more.hidden;
                    toggle.setAttribute('aria-expanded', String(!more.hidden));
                    toggle.textContent = more.hidden ? __('Show all', 'trakaksin-release-tracker') : __('Show less', 'trakaksin-release-tracker');
                });
            });
            // Re-fit when the parent changes width, e.g. a table first shown inside a hidden tab.
            if (window.ResizeObserver) {
                let lastWidth = wrap.clientWidth;
                new window.ResizeObserver(function () {
                    if (!wrap.clientWidth || wrap.clientWidth === lastWidth) return;
                    lastWidth = wrap.clientWidth;
                    api.columns.adjust().responsive.recalc();
                }).observe(wrap);
            }
            wrap.classList.add('trakaksin-enhanced');
            // Extensions receive the live table API and own their actions.
            wrap.dispatchEvent(new CustomEvent('trakaksin:table-ready', { bubbles: true, detail: { api: api, table: table } }));
        });
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', function () { init(document); });
    else init(document);
}());

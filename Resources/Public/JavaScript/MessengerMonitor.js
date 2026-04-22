/**
 * Messenger Monitor auto-refresh module.
 * Reads the AJAX URL from data-ajax-url on #mm-refresh-config
 * and updates summary cards, queue table and messages table every 10s.
 */
(function () {
    'use strict';

    const REFRESH_INTERVAL = 10000;
    const configEl = document.getElementById('mm-refresh-config');
    if (!configEl) return;

    const ajaxUrl = configEl.dataset.ajaxUrl;
    if (!ajaxUrl) return;

    function statusBadge(status) {
        if (status === 'pending') {
            return '<span class="badge" style="background-color: #ff8700; color: #fff">pending</span>';
        }
        return '<span class="badge" style="background-color: #0078e6; color: #fff">processing</span>';
    }

    function countBadge(value, color) {
        if (value > 0) {
            return '<span class="badge" style="background-color: ' + color + '; color: #fff">' + value + '</span>';
        }
        return '<span class="text-muted">0</span>';
    }

    function escapeHtml(str) {
        const div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    }

    function refresh() {
        fetch(ajaxUrl, { credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                // Summary cards
                var el;
                el = document.getElementById('mm-total-queues');
                if (el) el.textContent = data.totalQueues;
                el = document.getElementById('mm-total-pending');
                if (el) el.textContent = data.totalPending;
                el = document.getElementById('mm-total-processing');
                if (el) el.textContent = data.totalProcessing;

                // Queue rows
                var queueTbody = document.getElementById('mm-queue-tbody');
                if (queueTbody) {
                    queueTbody.querySelectorAll('tr[data-queue]').forEach(function (tr) {
                        var qName = tr.getAttribute('data-queue');
                        var q = data.queues[qName];
                        if (!q) return;
                        var c;
                        c = tr.querySelector('.mm-q-pending');
                        if (c) c.innerHTML = countBadge(q.pending, '#ff8700');
                        c = tr.querySelector('.mm-q-processing');
                        if (c) c.innerHTML = countBadge(q.processing, '#0078e6');
                        c = tr.querySelector('.mm-q-total');
                        if (c) c.innerHTML = '<strong>' + q.total + '</strong>';
                    });
                }

                // Messages table
                var msgTbody = document.getElementById('mm-messages-tbody');
                if (msgTbody) {
                    var html = '';
                    if (data.rows.length === 0) {
                        html = '<tr><td colspan="7" class="text-muted text-center">No messages</td></tr>';
                    } else {
                        data.rows.forEach(function (row) {
                            html += '<tr>'
                                + '<td>' + row.id + '</td>'
                                + '<td><small title="' + escapeHtml(row.messageClass) + '">' + escapeHtml(row.messageClass) + '</small></td>'
                                + '<td>' + escapeHtml(row.queueName) + '</td>'
                                + '<td>' + statusBadge(row.status) + '</td>'
                                + '<td>' + escapeHtml(row.createdAt) + '</td>'
                                + '<td>' + escapeHtml(row.availableAt) + '</td>'
                                + '<td>' + (row.deliveredAt ? escapeHtml(row.deliveredAt) : '<span class="text-muted">-</span>') + '</td>'
                                + '</tr>';
                        });
                    }
                    msgTbody.innerHTML = html;
                }
            })
            .catch(function () { /* silently retry next interval */ });
    }

    setInterval(refresh, REFRESH_INTERVAL);
})();

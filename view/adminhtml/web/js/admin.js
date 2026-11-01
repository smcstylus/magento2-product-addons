/**
 * Product Add-ons — admin pages: product lookup, delete confirmation, preview/import results.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-product-addons
 */
define(['jquery', 'mage/translate', 'Magento_Ui/js/modal/confirm'], function ($, $t, confirm) {
    'use strict';

    function number(value) {
        return String(Number(Number(value).toFixed(4)));
    }

    function report(output, response) {
        $('<p>').text(response.applied ? $t('Import completed.') : $t('Preview only. No data changed.')).appendTo(output);
        $('<p>').text($t('New associations: ') + response.report.imported + ' · ' + $t('Already present: ') + response.report.existing +
            ' · ' + $t('Invalid links: ') + (response.report.invalid || 0) + ' · ' + $t('Warnings: ') + (response.report.warnings || 0)).appendTo(output);
        (response.report.issues || []).forEach(function (issue) { $('<p class="smcpa-warning">').text(issue).appendTo(output); });
    }

    function preview(output, response) {
        var items = Object.values(response.items || {}), table, body;
        if (!items.length) { $('<p>').text($t('No recommendations for this selection.')).appendTo(output); }
        if (items.length) {
            table = $('<table class="data-grid smcpa-table">').appendTo(output);
            $('<tr>').append($('<th class="data-grid-th">').text($t('Add-on')), $('<th class="data-grid-th">').text($t('Calculation')),
                $('<th class="data-grid-th">').text($t('Required')), $('<th class="data-grid-th">').text($t('To add'))).appendTo($('<thead>').appendTo(table));
            body = $('<tbody>').appendTo(table);
            items.forEach(function (item) {
                var formulas = item.details.map(function (d) {
                    return d.source + ': ' + (d.method === 'fixed' ? number(d.amount) : number(d.source_qty) + ' × ' + number(d.factor) +
                        (d.method === 'coverage' ? ' ÷ ' + number(d.amount) : ' × ' + number(d.amount) + ' ÷ ' + number(d.pack_size))) + ' = ' + number(d.packs);
                });
                $('<tr>').append($('<td>').text(item.name + ' (' + item.sku + ')'), $('<td>').text(formulas.join('\n')).css('white-space', 'pre-line'),
                    $('<td>').text(number(item.required)), $('<td>').text(item.qty + ' ' + item.pack_label)).appendTo(body);
            });
        }
        (response.issues || []).forEach(function (issue) { $('<p class="smcpa-warning">').text(issue).appendTo(output); });
    }

    return function (config, element) {
        var root = $(element);

        root.find('[data-product-search]').each(function () {
            var input = this, timer, request;
            $(input).on('input', function () {
                clearTimeout(timer);
                if (request) { request.abort(); }
                if (input.value.trim().length < 2) { return; }
                timer = setTimeout(function () {
                    request = $.getJSON(config.searchUrl, {q: input.value}).done(function (rows) {
                        var list = document.getElementById(input.getAttribute('list'));
                        list.replaceChildren();
                        rows.forEach(function (row) {
                            var option = document.createElement('option');
                            option.value = row.sku; option.textContent = row.label; list.appendChild(option);
                        });
                    });
                }, 250);
            });
        });

        root.on('input', '[name="bulk_skus"]', function () {
            root.find('[name="source_sku"]').prop('required', !this.value.trim());
        });

        // The delete form sits outside the main form; its button is linked with the form attribute.
        $('form[data-confirm]').on('submit', function (event) {
            var form = this;
            event.preventDefault();
            confirm({content: $(form).data('confirm'), actions: {confirm: function () { form.submit(); }}});
        });

        root.on('submit', '.smcpa-remote', handleRemote);
        if (root.is('.smcpa-remote')) { root.on('submit', handleRemote); }

        function handleRemote(event) {
            var form = this, output = $(form).find('.smcpa-result'), buttons = $(form).find('button'),
                data = new FormData(form), submitter = event.originalEvent && event.originalEvent.submitter;
            event.preventDefault();
            event.stopImmediatePropagation();
            if (submitter && submitter.name) { data.set(submitter.name, submitter.value); }
            output.empty().text($t('Working…'));
            buttons.prop('disabled', true);
            $.ajax({url: form.action, method: 'POST', data: data, processData: false, contentType: false, dataType: 'json'})
                .done(function (response) {
                    output.empty();
                    if (!response.ok) { output.text(response.message || $t('The operation failed.')); return; }
                    (response.report ? report : preview)(output, response);
                })
                .fail(function () { output.text($t('The request failed. Check your session and try again.')); })
                .always(function () { buttons.prop('disabled', false); });
        }
    };
});

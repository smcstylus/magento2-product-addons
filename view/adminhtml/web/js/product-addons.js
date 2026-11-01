/**
 * Product Add-ons — "Product Add-ons" section of the product form.
 * The element value is a JSON string ({"rows":[{"id":1,"enabled":true}],"added":[{"addon_id":5,"type_id":2,"store_id":0}]})
 * that stays empty until the admin changes something; the server applies it after the product is saved.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-product-addons
 */
define(['jquery', 'ko', 'Magento_Ui/js/form/element/abstract'], function ($, ko, Abstract) {
    'use strict';

    return Abstract.extend({
        defaults: {
            elementTmpl: 'SMCstylus_ProductAddons/product-addons',
            items: [], types: [], stores: [], searchUrl: '', listUrl: '', texts: {}
        },

        initialize: function () {
            this._super();
            this.rows = ko.observableArray(this.items.map(function (item) {
                var row = $.extend({}, item);
                row.enabled = ko.observable(item.enabled);
                row.enabled.subscribe(this._sync.bind(this));
                return row;
            }, this));
            this.added = ko.observableArray([]);
            this.results = ko.observableArray([]);
            this.searched = ko.observable(false);
            this.query = ko.observable('');
            this.picked = ko.observable(null);
            this.typeId = ko.observable(this.types.length ? this.types[0].value : null);
            this.storeId = ko.observable(0);
            this._timer = null;
            this.query.subscribe(this._search.bind(this));
            return this;
        },

        // Writes the payload the server reads; any change marks the product form as changed.
        _sync: function () {
            this.value(JSON.stringify({
                rows: this.rows().map(function (r) { return {id: r.id, enabled: r.enabled()}; }),
                added: this.added().map(function (a) { return {addon_id: a.addon_id, type_id: a.type_id, store_id: a.store_id}; })
            }));
        },

        remove: function (row) {
            this.rows.remove(row);
            this._sync();
        },

        removeAdded: function (row) {
            this.added.remove(row);
            this._sync();
        },

        pick: function (item) {
            this.picked(item);
            this.query(item.label);
            this.results([]);
            this.searched(false);
        },

        add: function () {
            var item = this.picked(), typeId = parseInt(this.typeId(), 10), storeId = parseInt(this.storeId(), 10),
                type = this.types.find(function (t) { return t.value === typeId; }),
                store = this.stores.find(function (s) { return s.value === storeId; });
            if (!item || !type || !store) { return; }
            this.added.push({addon_id: item.id, type_id: typeId, store_id: storeId, addon: item.label, type: type.label, store: store.label});
            this.picked(null);
            this.query('');
            this._sync();
        },

        _search: function (q) {
            var self = this;
            clearTimeout(this._timer);
            q = (q || '').trim();
            if (this.picked() && q === this.picked().label) { return; }
            this.picked(null);
            if (q.length < 2) { this.results([]); this.searched(false); return; }
            this._timer = setTimeout(function () {
                $.getJSON(self.searchUrl, {q: q, isAjax: true}).done(function (list) {
                    self.results(list);
                    self.searched(true);
                });
            }, 250);
        },

        // Enter in the search box must not submit the product form.
        keydown: function (data, e) {
            return e.key !== 'Enter';
        }
    });
});

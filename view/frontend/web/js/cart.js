/**
 * Product Add-ons — configurable product supplies.
 * @author Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license MIT, see the LICENSE file
 * @link https://github.com/smcstylus/magento2-product-addons
 */
define(['jquery', 'Magento_Customer/js/customer-data'], function ($, customerData) {
    'use strict';
    var subscription, timer, request;
    return function (config, element) {
        if (subscription) { subscription.dispose(); }
        subscription = customerData.get('cart').subscribe(function () {
            clearTimeout(timer);
            timer = setTimeout(function () {
                if (!document.contains(element)) { return; }
                if (request) { request.abort(); }
                request = $.getJSON(config.refreshUrl).done(function (response) {
                    if (typeof response.html === 'string' && document.contains(element)) {
                        $(element).replaceWith(response.html);
                        $('#smc-product-addons').trigger('contentUpdated');
                    }
                });
            }, 250);
        });
        $(element).on('submit', 'form', function () {
            $(this).attr('aria-busy', 'true');
        });
    };
});

define([
    'Magento_Checkout/js/view/payment/default'
], function (Component) {
    'use strict';

    return Component.extend({
        defaults: {
            template: 'Varizpay_Payment/payment/varizpay'
        },

        /** @returns {String} */
        getCode: function () {
            return 'varizpay';
        }
    });
});

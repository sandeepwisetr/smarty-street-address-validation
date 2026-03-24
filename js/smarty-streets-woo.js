/**
 * Smarty Streets Address Validation for WooCommerce
 *
 * This file handles the front-end functionality for address validation
 * during WooCommerce checkout.
 */

jQuery(function ($) {
    'use strict';
    let timeout = null;

    /**
     * Address Validator Class
     */
    var SmartyAddressValidator = {
        /**
         * Initialize the validator
         */
        init: function () {
            // Store references to form elements
            this.$form = $('form.checkout');
            this.$billingFields = {
                street: $('#billing_address_1'),
                city: $('#billing_city'),
                state: $('#billing_state'),
                zip: $('#billing_postcode'),
                country: $('#billing_country')
            };
            this.$shippingFields = {
                street: $('#shipping_address_1'),
                city: $('#shipping_city'),
                state: $('#shipping_state'),
                zip: $('#shipping_postcode'),
                country: $('#shipping_country')
            };

            // Create and append modal to the page
            this.createModal();

            // Initialize event listeners
            this.bindEvents();

        },

        /**
         * Create the address validation modal dialog
         */
        createModal: function () {
            // Create modal container
            var modalHtml = '<div id="smarty-address-modal" style="display:none;">' +
                '<div class="smarty-modal-overlay"></div>' +
                '<div class="smarty-modal-content">' +
                '<h3 class="smarty-modal-title">' + smartyStreetsWoo.i18n.modal_title + '</h3>' +
                '<p class="smarty-modal-description">' + smartyStreetsWoo.i18n.modal_description + '</p>' +
                '<div class="smarty-address-options">' +
                '<div class="smarty-address-option">' +
                '<h4>' + smartyStreetsWoo.i18n.you_entered + '</h4>' +
                '<div class="smarty-address-original">' +
                '<div class="smarty-address-line smarty-line1"></div>' +
                '<div class="smarty-address-line smarty-line2"></div>' +
                '</div>' +
                '</div>' +
                '<div class="smarty-address-option">' +
                '<h4>' + smartyStreetsWoo.i18n.recommended + '</h4>' +
                '<div class="smarty-address-recommended">' +
                '<div class="smarty-address-line smarty-line1"></div>' +
                '<div class="smarty-address-line smarty-line2"></div>' +
                '</div>' +
                '</div>' +
                '</div>' +
                '<div class="smarty-modal-actions">' +
                '<button type="button" class="smarty-use-original">' + smartyStreetsWoo.i18n.use_your_address + '</button>' +
                '<button type="button" class="smarty-use-recommended">' + smartyStreetsWoo.i18n.use_recommended + '</button>' +
                '</div>' +
                '</div>' +
                '</div>';

            // Append to body
            $('body').append(modalHtml);

            // Store references to modal elements
            this.$modal = $('#smarty-address-modal');
            this.$originalAddress = this.$modal.find('.smarty-address-original');
            this.$recommendedAddress = this.$modal.find('.smarty-address-recommended');
            this.$useRecommendedBtn = this.$modal.find('.smarty-use-recommended');
            this.$useOriginalBtn = this.$modal.find('.smarty-use-original');
        },

        /**
         * Bind event listeners
         */
        bindEvents: function () {
            var self = this;

            // Validate billing address when all fields are filled
            /*  $.each(this.$billingFields, function (key, $field) {
                  $field.on('change', function () {
                      self.checkAndValidateAddress('billing');
                  });
              });

              // Validate shipping address when all fields are filled
              $.each(this.$shippingFields, function (key, $field) {
                  $field.on('change', function () {
                      // Only validate if "Ship to different address" is checked
                      if ($('#ship-to-different-address-checkbox').is(':checked')) {
                          self.checkAndValidateAddress('shipping');
                      }
                  });
              });*/

            // Check shipping checkbox change
            /*       $('#ship-to-different-address-checkbox').on('change', function () {
                       if ($(this).is(':checked')) {
                           // If fields are already filled, validate them
                           self.checkAndValidateAddress('shipping');
                       }
                   });
       */
            // Handle modal buttons
            this.$useRecommendedBtn.on('click', function () {
                self.useRecommendedAddress();
                self.closeModal();
            });

            this.$useOriginalBtn.on('click', function () {
                self.closeModal();
                self.resolve();
            });

            // Close modal when clicking overlay
            this.$modal.find('.smarty-modal-overlay').on('click', function () {
                self.closeModal();
                if (self.resolve) {
                    self.resolve();
                }
            });
            if (typeof wfacp_frontend !== 'undefined') {
                wfacp_frontend.hooks.addFilter('wfacp_next_button_trigger', this.enable_smart_address.bind(this));
            }

        },

        addressPromise: function (type) {
            return new Promise((resolve, reject) => {
                console.log(this);
                this.checkAndValidateAddress(type, resolve, reject);
            });
        },

        enable_smart_address: function (promise, element, parent_el) {
            return new Promise((resolve, reject) => {

                if (parent_el.find('.wfacp_divider_shipping').length == 0 && parent_el.find('.wfacp_divider_billing').length == 0) {
                    resolve(true);
                    return;
                }
                let btn = $('.wfacp_next_page_button:visible');
                btn.addClass('wfacp_processing');

                btn.block({
                    message: null,
                    overlayCSS: {
                        background: '#fff',
                        opacity: 0.6
                    }
                });

                let index = $('#billing_shipping_index').val();
                if (index == 'billing') {
                    let _promise = this.addressPromise('shipping');
                    _promise.then((data) => {
                        console.log('1', data)
                        let billingfield = $('#billing_same_as_shipping');
                        if (!billingfield.is(':checked')) {
                            btn.removeClass('wfacp_processing')
                            btn.unblock();
                            resolve({})
                            return;
                        }
                        let _promise = this.addressPromise('billing');
                        _promise.then((data) => {
                            console.log('2', data)
                            btn.removeClass('wfacp_processing');
                            btn.unblock();
                            resolve({})
                        })
                    });
                } else if (index == 'shipping') {
                    let _promise = this.addressPromise('billing');
                    _promise.then((data) => {
                        let billingfield = $('#ship-to-different-address-checkbox');
                        if (!billingfield.is(':checked')) {
                            console.log('1', data)
                            btn.removeClass('wfacp_processing')
                            btn.unblock();
                            resolve({})
                            return;
                        }
                        let _promise = this.addressPromise('shipping');
                        _promise.then((data) => {
                            console.log('2', data)
                            btn.removeClass('wfacp_processing')
                            btn.unblock();
                            resolve({})
                        })
                    });
                } else {
                    resolve(true);
                }
            })
        },


        /**
         * Check if all required fields are filled and validate address
         *
         * @param {string} addressType 'billing' or 'shipping'
         */
        checkAndValidateAddress: function (addressType, resolve, reject) {

            var fields = addressType === 'billing' ? this.$billingFields : this.$shippingFields;
            var allFilled = true;

            // Check if all required fields are filled
            $.each(fields, function (key, $field) {
                if ($field.val() === '') {
                    allFilled = false;
                    resolve()
                    return false; // break the loop
                }
            });

            // If all fields are filled, validate the address
            if (allFilled) {
                this.validateAddress(addressType, resolve, reject);
            }
        },

        /**
         * Validate address with the API
         *
         * @param {string} addressType 'billing' or 'shipping'
         */
        validateAddress: function (addressType, resolve, reject) {
            console.log(`#${addressType}_address_1`);
            if (!$(`#${addressType}_address_1`).is(':visible')) {
                resolve();
                return;
            }
            clearTimeout(timeout);
            timeout = setTimeout(() => {

                var self = this;
                var fields = addressType === 'billing' ? this.$billingFields : this.$shippingFields;

                // Collect address data
                var addressData = {
                    address_type: addressType,
                    street: fields.street.val(),
                    city: fields.city.val(),
                    state: fields.state.val(),
                    zip: fields.zip.val(),
                    country: fields.country.val(),
                    nonce: smartyStreetsWoo.nonce
                };

                // Skip non-US addresses
                if (addressData.country !== 'US') {
                    resolve();
                    return;
                }

                // Send AJAX request
                $.ajax({
                    url: smartyStreetsWoo.ajax_url,
                    type: 'POST',
                    data: {
                        action: 'validate_address',
                        ...addressData
                    },
                    dataType: 'json',
                    success: function (response) {
                        if (response.success) {
                            var data = response.data;

                            // If addresses are different, show the modal
                            if (data.status === 'different') {
                                self.currentAddressType = data.address_type;
                                self.suggestedAddress = data.suggested.data;
                                self.resolve = resolve;
                                self.reject = reject;
                                self.displayAddressComparisonModal(data.original.display, data.suggested.display);
                            } else {
                                resolve();
                            }
                        } else {
                            resolve(response.data.message);
                        }
                    },
                    error: function (xhr, status, error) {
                        console.error('Address validation error:', error);
                        resolve(('Address validation error:', error));
                    }
                });


            }, 500, addressType)

        },

        /**
         * Display the address comparison modal
         *
         * @param {Object} original Original address
         * @param {Object} suggested Suggested address
         */
        displayAddressComparisonModal: function (original, suggested) {
            // Update the original address display
            this.$originalAddress.find('.smarty-line1').text(original.line1);
            this.$originalAddress.find('.smarty-line2').text(original.line2);

            // Update the suggested address display
            this.$recommendedAddress.find('.smarty-line1').text(suggested.line1);
            this.$recommendedAddress.find('.smarty-line2').text(suggested.line2);

            // Show the modal
            this.openModal();
        },

        /**
         * Use the recommended address and update form fields
         */
        useRecommendedAddress: function () {
            var fields = this.currentAddressType === 'billing' ? this.$billingFields : this.$shippingFields;

            // Update form fields with suggested address
            fields.street.val(this.suggestedAddress.street).trigger('change');
            fields.city.val(this.suggestedAddress.city).trigger('change');
            fields.state.val(this.suggestedAddress.state).trigger('change');
            fields.zip.val(this.suggestedAddress.zip).trigger('change');
            console.log('this.suggestedAddress.zip', this.suggestedAddress.zip);
            this.resolve('Country Update', this.suggestedAddress);
            // If country changed, update it too
            if (fields.country.val() !== this.suggestedAddress.country) {
                fields.country.val(this.suggestedAddress.country).trigger('change');
            }
        },

        /**
         * Open the modal
         */
        openModal: function () {
            this.$modal.fadeIn(200);
            $('body').addClass('smarty-modal-open');
        },

        /**
         * Close the modal
         */
        closeModal: function () {
            this.$modal.fadeOut(200);
            $('body').removeClass('smarty-modal-open');
        }
    };

    // Initialize the validator when the checkout page is loaded
    if ($('form.checkout').length) {
        SmartyAddressValidator.init();
    }
});

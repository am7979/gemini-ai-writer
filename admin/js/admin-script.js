// admin/js/admin-script.js

(function($) {
    'use strict';

    $(document).ready(function() {

        var debug = geminiAiWriterAdmin && geminiAiWriterAdmin.debug;
        var loggingEnabled = geminiAiWriterAdmin && geminiAiWriterAdmin.loggingEnabled;
        if (debug) {
            console.log('[MohtavaKav] admin script loaded');
        }

        // ----- Instructions page tab switching -----
        if (geminiAiWriterAdmin && geminiAiWriterAdmin.isInstructionsPage) {
            function showInstructionTab(slug) {
                $('.nav-tab-wrapper .nav-tab').removeClass('nav-tab-active');
                $('.nav-tab-wrapper .nav-tab[href="#' + slug + '"]').addClass('nav-tab-active');
                $('.gemini-instruction-panel').removeClass('active').hide();
                $('#gemini-instruction-panel-' + slug).addClass('active').show();
                window.location.hash = slug;
            }

            var firstSlug = $('.nav-tab-wrapper .nav-tab').first().attr('href');
            if (firstSlug) {
                firstSlug = firstSlug.replace('#', '');
            }
            var initialSlug = window.location.hash ? window.location.hash.substring(1) : firstSlug;
            if (initialSlug) {
                showInstructionTab(initialSlug);
            }

            $('.nav-tab-wrapper').on('click', '.nav-tab', function(e) {
                e.preventDefault();
                var slug = $(this).attr('href').replace('#', '');
                showInstructionTab(slug);
            });
        }

        // --- منطق مدیریت فیلد API Key با AJAX ---
        var $apiKeyInput = $('#gemini_api_key');
        var $changeButton = $('#gemini-change-api-key-btn');
        var $saveButton = $('#gemini-save-api-key-btn');
        var $statusSpan = $('#gemini-api-key-status');
        var $testButton = $('#gemini-test-api-key-btn');
        var $testStatus = $('#gemini-test-api-key-status');

        if ($apiKeyInput.length) {
            if ($apiKeyInput.val().trim() !== '') {
                $apiKeyInput.prop('readonly', true);
                $changeButton.show();
                $saveButton.hide();
                if (geminiAiWriterAdmin && geminiAiWriterAdmin.apiKeySavedText) {
                    $statusSpan.text(geminiAiWriterAdmin.apiKeySavedText).css('color', 'green');
                }
            } else {
                $apiKeyInput.prop('readonly', false);
                $changeButton.hide();
                $saveButton.show();
                $statusSpan.text('');
            }
        }

        if ($changeButton.length) {
            $changeButton.on('click', function() {
                $apiKeyInput.prop('readonly', false).val('').focus();
                $(this).hide();
                $saveButton.show();
                $statusSpan.text('');
            });
        }

        if ($saveButton.length) {
            $saveButton.on('click', function() {
                if (!$apiKeyInput.length) {
                    return;
                }
                var apiKey = $apiKeyInput.val().trim();
                if (apiKey === '') {
                    $statusSpan.text(geminiAiWriterAdmin.apiKeyEmptyText || 'کلید API نمی‌تواند خالی باشد.').css('color', 'red');
                    return;
                }
                $statusSpan.text(geminiAiWriterAdmin.savingText || 'در حال ذخیره...').css('color', 'blue');
                $(this).prop('disabled', true);

                $.post(geminiAiWriterAdmin.adminAjaxUrl, {
                    action: 'gemini_save_api_key',
                    api_key: apiKey,
                    nonce: geminiAiWriterAdmin.saveApiKeyNonce
                }, function(response) {
                    if (response.success) {
                        $statusSpan.text(response.data || geminiAiWriterAdmin.apiKeySavedText || 'کلید API ذخیره شد.').css('color', 'green');
                        $apiKeyInput.prop('readonly', true);
                        $changeButton.show();
                        $saveButton.hide().prop('disabled', false);
                    } else {
                        $statusSpan.text((response.data || geminiAiWriterAdmin.apiKeySaveErrorText || 'خطا در ذخیره.') ).css('color', 'red');
                        $saveButton.prop('disabled', false);
                    }
                }).fail(function() {
                    $statusSpan.text(geminiAiWriterAdmin.apiKeySaveErrorText || 'خطای ارتباطی در ذخیره.').css('color', 'red');
                    $saveButton.prop('disabled', false);
                });
            });
        }

        if ($testButton.length) {
            $testButton.on('click', function() {
                if (!$apiKeyInput.length) return;
                var apiKey = $apiKeyInput.val().trim();
                if (apiKey === '') {
                    $testStatus.text(geminiAiWriterAdmin.apiKeyEmptyText || 'کلید API نمی‌تواند خالی باشد.').css('color', 'red');
                    return;
                }
                $testStatus.text(geminiAiWriterAdmin.testingText || 'در حال آزمون...').css('color', 'blue');
                $.post(geminiAiWriterAdmin.adminAjaxUrl, {
                    action: 'gemini_test_api_key',
                    api_key: apiKey,
                    nonce: geminiAiWriterAdmin.testApiKeyNonce
                }, function(response){
                    if (response.success) {
                        $testStatus.text(response.data || geminiAiWriterAdmin.apiKeyValidText || 'کلید معتبر است.').css('color', 'green');
                    } else {
                        $testStatus.text((response.data || geminiAiWriterAdmin.apiKeyInvalidText || 'کلید نامعتبر است.')).css('color', 'red');
                    }
                }).fail(function(){
                    $testStatus.text(geminiAiWriterAdmin.apiKeyTestErrorText || 'خطا در تست کلید.').css('color', 'red');
                });
            });
        }

        var $internetUsageDropdown = $('#gemini_internet_usage_setting');
        var $internetUsageStatusSpan = $('#gemini-internet-usage-status-setting');
        var $dnsEnabledDropdown = $('#gemini_dns_enabled');
        var $dnsSettingsDiv = $('#gemini-dns-settings');
        var $dnsModeSelect = $('#gemini_dns_mode');
        var $dnsPresetSelect = $('#gemini_dns_preset_select');
        var $dnsCustomWrapper = $('#gemini-dns-custom');
        var $dnsCustom1 = $('#gemini_dns_custom_1');
        var $dnsCustom2 = $('#gemini_dns_custom_2');
        var $dohUrl = $('#gemini_doh_url');
        var $nslookupDns = $('#gemini_nslookup_dns');
        var $dnsTestButton = $('#gemini-test-dns-btn');
        var $dnsTestStatus = $('#gemini-test-dns-status');

        function toggleDnsSection() {
            if ($dnsEnabledDropdown.val() === 'enabled') {
                $dnsSettingsDiv.show();
            } else {
                $dnsSettingsDiv.hide();
            }
        }

        function toggleDnsCustom() {
            if ($dnsPresetSelect.val() === 'custom') {
                $dnsCustomWrapper.show();
            } else {
                $dnsCustomWrapper.hide();
            }
        }

        function toggleDnsMode() {
            var mode = $dnsModeSelect.val();
            $('#gemini-dns-mode-servers').toggle(mode === 'servers');
            $('#gemini-dns-mode-doh').toggle(mode === 'doh');
            $('#gemini-dns-mode-resolve').toggle(mode === 'resolve');
        }

        if ($dnsEnabledDropdown.length) {
            toggleDnsSection();
            $dnsEnabledDropdown.on('change', toggleDnsSection);
        }
        if ($dnsModeSelect.length) {
            toggleDnsMode();
            $dnsModeSelect.on('change', toggleDnsMode);
        }
        if ($dnsPresetSelect.length) {
            toggleDnsCustom();
            $dnsPresetSelect.on('change', toggleDnsCustom);
        }
        if ($dnsTestButton.length) {
            $dnsTestButton.on('click', function(){
                var mode = $dnsModeSelect.val();
                var data = {
                    action: 'gemini_test_dns',
                    nonce: geminiAiWriterAdmin.testDnsNonce,
                    mode: mode
                };
                if (mode === 'servers') {
                    var preset = $dnsPresetSelect.val();
                    var dns1 = '', dns2 = '';
                    if (preset === 'custom') {
                        dns1 = $dnsCustom1.val().trim();
                        dns2 = $dnsCustom2.val().trim();
                    } else {
                        var parts = preset.split(',');
                        dns1 = parts[0] || '';
                        dns2 = parts[1] || '';
                    }
                    data.dns1 = dns1;
                    data.dns2 = dns2;
                } else if (mode === 'doh') {
                    data.doh_url = $dohUrl.val().trim();
                } else if (mode === 'resolve') {
                    data.ns_server = $nslookupDns.val().trim();
                }
                $dnsTestStatus.text(geminiAiWriterAdmin.testingText || 'در حال آزمون...').css('color','blue');
                $.post(geminiAiWriterAdmin.adminAjaxUrl, data, function(resp){
                    if (debug) { console.log('[MohtavaKav] dns test', data, resp); }
                    if (resp.success) {
                        $dnsTestStatus.text(resp.data || (geminiAiWriterAdmin.dnsTestSuccessText || 'موفق')).css('color','green');
                    } else {
                        $dnsTestStatus.text((resp.data || geminiAiWriterAdmin.dnsTestFailText || 'خطا')).css('color','red');
                    }
                }).fail(function(){
                    $dnsTestStatus.text(geminiAiWriterAdmin.dnsTestFailText || 'خطا').css('color','red');
                });
            });
        }

        // --- تنظیمات مربوط به پارامترهای مدل ---
        var $genStatusSpan = $('#gemini-generation-config-status');
        var $tempInput = $('#gemini_temperature_setting');
        var $topKInput = $('#gemini_top_k_setting');
        var $topPInput = $('#gemini_top_p_setting');
       var $maxTokInput = $('#gemini_max_tokens_setting');
       var $saveSettingsButton = $('#gemini-save-settings-btn');
       var $saveSettingsStatus = $('#gemini-save-settings-status');
        var $rolesCheckboxes = $('input[name="gemini_roles_with_cap[]"]');

        // --- منطق نمایش/پنهان کردن مدل بر اساس ارائه‌دهنده ---
        var $aiProviderDropdown = $('#gemini_ai_provider_setting');
        var $googleModelRow = $('#gemini-google-model-row-setting');
        var $googleModelDropdown = $('#gemini_google_model_setting');
        var $maxTokSelect = $('#gemini_max_tokens_setting');

        function adjustMaxTokenOptions() {
            if (!$maxTokSelect.length) return;
            var modelVal = $googleModelDropdown.val() || '';
            var is25 = modelVal.indexOf('2.5') !== -1;
            $maxTokSelect.find('option').each(function(){
                var val = $(this).val();
                var show = true;
                if (val === 'dynamic') {
                    show = is25;
                } else if (parseInt(val,10) > 8192) {
                    show = is25;
                }
                $(this).toggle(show);
            });
            if (is25) {
                if (parseInt($maxTokSelect.val(),10) <= 8192 || !$maxTokSelect.val()) {
                    $maxTokSelect.val('65535');
                }
            } else {
                if ($maxTokSelect.find('option:selected').is(':hidden')) {
                    $maxTokSelect.val('8192');
                }
            }
        }

        function toggleModelRow() {
            if ($aiProviderDropdown.val() === 'google') {
                $googleModelRow.show();
            } else {
                $googleModelRow.hide();
            }
        }
        if ($aiProviderDropdown.length) {
            toggleModelRow();
            adjustMaxTokenOptions();
            $aiProviderDropdown.on('change', function(){
                toggleModelRow();
                adjustMaxTokenOptions();
            });
        }
        if ($googleModelDropdown.length) {
            $googleModelDropdown.on('change', adjustMaxTokenOptions);
        }

        if ($saveSettingsButton.length) {
            $saveSettingsButton.on('click', function() {
               var dnsServersVal = '';
               var dohUrlVal = '';
               var nslookupVal = '';
               var dnsModeVal = $dnsModeSelect.val();
               if ($dnsEnabledDropdown.val() === 'enabled') {
                    if (dnsModeVal === 'servers') {
                        var presetVal = $dnsPresetSelect.val();
                        if (presetVal === 'custom') {
                            dnsServersVal = $dnsCustom1.val().trim() + ',' + $dnsCustom2.val().trim();
                        } else {
                            dnsServersVal = presetVal;
                        }
                    } else if (dnsModeVal === 'doh') {
                        dohUrlVal = $dohUrl.val().trim();
                    } else if (dnsModeVal === 'resolve') {
                        nslookupVal = $nslookupDns.val().trim();
                    }
               }

               var data = {
                    action: 'gemini_save_all_settings',
                    nonce: geminiAiWriterAdmin.saveAllSettingsNonce,
                    ai_provider: $aiProviderDropdown.val(),
                    google_model: $googleModelDropdown.val(),
                    internet_usage: $internetUsageDropdown.val(),
                    dns_enabled: $dnsEnabledDropdown.val(),
                    dns_mode: dnsModeVal,
                    dns_servers: dnsServersVal,
                    doh_url: dohUrlVal,
                    nslookup_dns: nslookupVal,
                    temperature: $tempInput.val(),
                    top_k: $topKInput.val(),
                    top_p: $topPInput.val(),
                    max_tokens: $maxTokInput.val(),
                    roles_with_cap: $rolesCheckboxes.filter(':checked').map(function(){ return $(this).val(); }).get()
                };
                $saveSettingsStatus.text(geminiAiWriterAdmin.savingText || 'در حال ذخیره...').css('color', 'blue');
                $saveSettingsButton.prop('disabled', true);
                $.post(geminiAiWriterAdmin.adminAjaxUrl, data, function(response){
                    if (response.success) {
                        $saveSettingsStatus.text(geminiAiWriterAdmin.settingsSavedText || 'تنظیمات ذخیره شد.').css('color', 'green');
                    } else {
                        $saveSettingsStatus.text((response.data || geminiAiWriterAdmin.settingsSaveErrorText || 'خطا در ذخیره تنظیمات.')).css('color', 'red');
                    }
                    $saveSettingsButton.prop('disabled', false);
                }).fail(function(){
                    $saveSettingsStatus.text(geminiAiWriterAdmin.settingsSaveErrorText || 'خطا در ذخیره تنظیمات.').css('color', 'red');
                    $saveSettingsButton.prop('disabled', false);
                });
            });
        }


        // --- منطق نمایش/پنهان کردن فیلدهای فرم بر اساس نوع محتوا ---
        var $contentTypeDropdown = $('#gemini_content_type');
        var $allFieldSections = $('.gemini-content-fields');
        var $blogCategoryOptions = $('#gemini-fields-blog-category-extra');
        var $productCategoryOptions = $('#gemini-fields-product-category-extra');
        var $blogCategoryMode = $('#blog_category_mode');
        var $productCategoryMode = $('#product_category_mode');
        var $blogCatNewFields = $('.gemini-cat-new');
        var $blogCatExistingField = $('.gemini-cat-existing');
        var $productCatNewFields = $('.gemini-prodcat-new');
        var $productCatExistingField = $('.gemini-prodcat-existing');
        var $brandMode = $('#brand_mode');
        var $brandNewFields = $('.gemini-brand-new');
        var $brandExistingField = $('.gemini-brand-existing');
        var $wooStatus = $('#woocommerce-status');

        function showRelevantFields() {
            var selectedType = $contentTypeDropdown.val();
            $allFieldSections.hide(); // اول همه را پنهان کن

            if (selectedType === 'blog-post' || selectedType === 'blog-category' || selectedType === 'product-category') {
                $('#gemini-fields-blog-like').show();
                if (selectedType === 'blog-category') {
                    $blogCategoryOptions.show();
                    $productCategoryOptions.hide();
                } else if (selectedType === 'product-category') {
                    $blogCategoryOptions.hide();
                    $productCategoryOptions.show();
                } else {
                    $blogCategoryOptions.hide();
                    $productCategoryOptions.hide();
                }
                $wooStatus.hide();
            } else if (selectedType === 'product') {
                $('#gemini-fields-product').show();
                $wooStatus.show();
            } else if (selectedType === 'brand-content') {
                $('#gemini-fields-brand').show();
                $wooStatus.hide();
            } else if (selectedType === 'single-paragraph') {
                $('#gemini-fields-single-paragraph').show();
                $wooStatus.hide();
            } else {
                $wooStatus.hide();
            }
        }
        if ($contentTypeDropdown.length) {
             showRelevantFields();
             $contentTypeDropdown.on('change', showRelevantFields);
        }

        function toggleBlogCategoryAction() {
            if ($blogCategoryMode.val() === 'existing') {
                $blogCatExistingField.show();
                $blogCatNewFields.hide();
            } else {
                $blogCatNewFields.show();
                $blogCatExistingField.hide();
            }
        }
        if ($blogCategoryMode.length) {
            toggleBlogCategoryAction();
            $blogCategoryMode.on('change', toggleBlogCategoryAction);
        }

        function toggleProductCategoryAction() {
            if ($productCategoryMode.val() === 'existing') {
                $productCatExistingField.show();
                $productCatNewFields.hide();
            } else {
                $productCatNewFields.show();
                $productCatExistingField.hide();
            }
        }
        if ($productCategoryMode.length) {
            toggleProductCategoryAction();
            $productCategoryMode.on('change', toggleProductCategoryAction);
        }

        function toggleBrandAction() {
            if ($brandMode.val() === 'existing') {
                $brandExistingField.show();
                $brandNewFields.hide();
            } else {
                $brandNewFields.show();
                $brandExistingField.hide();
            }
        }
        if ($brandMode.length) {
            toggleBrandAction();
            $brandMode.on('change', toggleBrandAction);
        }


        // --- منطق ورودی کلمه کلیدی (برچسب‌ها) ---
        function initGeminiTagInput($input) {
            if ($input.data('geminiTagsInit')) {
                return;
            }
            var $hiddenInput = $($input.data('target'));
            var $tagsDisplay = $hiddenInput.prev('.gemini-tags-display');

            $input.on('keydown', function(e) {
                if (e.keyCode === 13) { // Enter key
                    e.preventDefault();
                }
            });


            function addTag(tagText) {
                tagText = tagText.trim();
                if (tagText === '') return;

                var currentTags = $hiddenInput.val().split(',').map(function(t) { return t.trim(); }).filter(function(t) { return t !== ''; });
                if (currentTags.includes(tagText)) {
                    return;
                }

                var $tagSpan = $('<span class="gemini-tag">').text(tagText);
                var $removeButton = $('<span class="gemini-tag-remove">x</span>');

                $removeButton.on('click', function() {
                    removeTag($tagSpan);
                });

                $tagSpan.append($removeButton);
                $tagsDisplay.append($tagSpan);

                var updatedTags = $hiddenInput.val() ? $hiddenInput.val().split(',').map(function(t){ return t.trim(); }).filter(function(t){ return t !== ''; }) : [];
                updatedTags.push(tagText);
                $hiddenInput.val(updatedTags.join(','));
            }

            function removeTag($tagSpan) {
                var tagTextToRemove = $tagSpan.text().slice(0, -1).trim();
                $tagSpan.remove();

                var currentTags = $hiddenInput.val().split(',').map(function(t) { return t.trim(); }).filter(function(t) { return t !== ''; });
                var updatedTags = currentTags.filter(function(tag) {
                    return tag !== tagTextToRemove;
                });
                $hiddenInput.val(updatedTags.join(','));
            }

            $input.on('keyup', function(e) {
                if (e.keyCode === 13 || e.key === ',') { // Enter or Comma character
                    e.preventDefault(); // Prevent default behavior (like submitting form for Enter)

                    var value = $input.val();
                    var tagToAdd = '';

                    if (e.key === ',') {
                        tagToAdd = value.slice(0, -1).trim(); // Text before comma
                    } else { // Enter key
                        tagToAdd = value.trim();
                    }

                    if (tagToAdd !== '') {
                        addTag(tagToAdd);
                        $input.val('');
                    } else if (e.key === ',' && value === ',') {
                        $input.val(''); // Clear if only comma was typed
                    }
                }
            });

            $input.on('blur', function() {
                var value = $input.val();
                if (value.endsWith(',')) {
                    value = value.slice(0, -1);
                }
                var tagText = value.trim();
                if (tagText !== '') {
                    addTag(tagText);
                    $input.val('');
                }
            });

            if ($hiddenInput.val() && $hiddenInput.val().trim() !== '') {
                var initialTags = $hiddenInput.val().split(',').map(function(t) { return t.trim(); }).filter(function(t) { return t !== ''; });
                $tagsDisplay.empty();
                initialTags.forEach(function(tag) {
                    addTag(tag);
                });
            }
            $input.data('geminiTagsInit', true);
        }

        // If opened as popup and focus keywords are provided in the URL, prefill
        // the hidden keyword field before initializing tag inputs.
        var urlParams = new URLSearchParams(window.location.search);
        if (urlParams.get('gemini_popup') === '1') {
            var fk = urlParams.get('focus_keywords') || '';
            var ctype = urlParams.get('content_type') || '';
            if (fk) {
                if (ctype === 'product') {
                    $('#product_keywords_hidden').val(fk);
                } else {
                    $('#blog_keywords_hidden').val(fk);
                }
            }
        }

        $('.gemini-tag-input').each(function() {
            initGeminiTagInput($(this));
        });

        // --- Generate or rewrite WooCommerce product content ---
        $(document).on('click', '.gemini-generate-product', function(e) {
            e.preventDefault();
            var productId = $(this).data('id');
            if (geminiAiWriterAdmin && geminiAiWriterAdmin.debug) {
                console.log('[MohtavaKav] .gemini-generate-product clicked', productId);
            }

            var modalHtml = '<div id="gemini-product-modal-overlay" class="gemini-product-modal-overlay gemini-modal-overlay">' +
                '<div id="gemini-product-modal" class="gemini-product-modal gemini-modal">' +
                '<button class="gemini-product-close" type="button">×</button>' +
                '<p>' + (geminiAiWriterAdmin.chooseProductActionText || 'یک گزینه را انتخاب کنید:') + '</p>' +
                '<div class="gemini-product-actions">' +
                    '<button class="gemini-product-action" data-mode="new" data-id="' + productId + '">' + (geminiAiWriterAdmin.newContentText || 'تولید محتوای جدید') + '</button>' +
                    '<button class="gemini-product-action" data-mode="rewrite" data-id="' + productId + '">' + (geminiAiWriterAdmin.rewriteContentText || 'بازنویسی محتوای فعلی') + '</button>' +
                '</div>' +
                '<p class="gemini-product-manual-note">' + (geminiAiWriterAdmin.productManualNotice || '') + '</p>' +
                '</div></div>';

            $('body').append(modalHtml);
        });

        $(document).on('click', '.gemini-product-close, #gemini-product-modal-overlay, .gemini-modal-overlay', function() {
            $('.gemini-modal-overlay').remove();
            $('#gemini-product-loading-overlay').remove();
        });

        $(document).on('click', '#gemini-product-modal, .gemini-modal', function(e) {
            e.stopPropagation();
        });

        $(document).on('click', '.gemini-product-action', function(e) {
            e.preventDefault();
            var mode = $(this).data('mode');
            var id = $(this).data('id');
            if (geminiAiWriterAdmin && geminiAiWriterAdmin.debug) {
                console.log('[MohtavaKav] .gemini-product-action clicked', { mode: mode, id: id });
            }

            $('#gemini-product-modal-overlay').remove();

            if (mode === 'rewrite') {
                var loadingHtml = '<div id="gemini-product-loading-overlay" class="gemini-product-modal-overlay gemini-modal-overlay"><div class="gemini-loading-message">' + (geminiAiWriterAdmin.rewriteLoadingText || 'برای بازنویسی ارسال شد لطفا کمی صبر کنید') + '</div></div>';
                $('body').append(loadingHtml);

                $.post(geminiAiWriterAdmin.adminAjaxUrl, {
                    action: 'gemini_generate_product_content',
                    product_id: id,
                    mode: 'rewrite',
                    nonce: geminiAiWriterAdmin.generateProductContentNonce
                }, function(response) {
                    $(document).trigger('gemini_product_generation_response', response);
                }).fail(function(jqXHR, textStatus, errorThrown) {
                    $(document).trigger('gemini_product_generation_response', {
                        success: false,
                        message: (geminiAiWriterAdmin.processingErrorText || 'خطا:') + ' ' + errorThrown
                    });
                });
                return;
            }

            var $trigger = $('.gemini-generate-product[data-id="' + id + '"]');
            var sku = $trigger.data('sku') || id;
            var name = $trigger.data('name') || '';
            var brand = $trigger.data('brand') || '';
            var identifierReadonly = ($trigger.data('sku') && $trigger.data('sku').toString().trim() !== '') ? ' readonly' : '';

            var detailHtml = '<div id="gemini-product-detail-overlay" class="gemini-product-modal-overlay gemini-modal-overlay">' +
                '<div id="gemini-product-detail-modal" class="gemini-product-modal gemini-modal">' +
                '<button class="gemini-product-close" type="button">×</button>' +
                '<form id="gemini-product-detail-form">' +
                '<label class="gemini-field-product-name">' + (geminiAiWriterAdmin.productNameLabel || 'نام محصول') + '<br><input type="text" name="product_name" value="' + name + '" class="regular-text" required></label>' +
                '<label class="gemini-field-product-keywords">' + (geminiAiWriterAdmin.productKeywordsLabel || 'کلمه کلیدی محصول (اختیاری)') + '<br><input type="text" id="product_keyword_input_modal" class="regular-text gemini-tag-input" data-target="#product_keywords_hidden_modal"></label>' +
                '<div class="gemini-tags-display" id="product_keywords_display_modal"></div>' +
                '<input type="hidden" name="product_keywords" id="product_keywords_hidden_modal" value="" />' +
                '<label class="gemini-field-brand-name">' + (geminiAiWriterAdmin.brandNameLabel || 'برند') + '<br><input type="text" name="brand_name" value="' + brand + '" class="regular-text" required></label>' +
                '<label class="gemini-field-product-identifier">' + (geminiAiWriterAdmin.identifierLabel || 'شناسه/SKU') + '<br><input type="text" name="product_identifier" value="' + sku + '" class="regular-text"' + identifierReadonly + '></label>' +
                '<label class="gemini-field-site-name">' + (geminiAiWriterAdmin.siteNameLabel || 'نام سایت شما(اختیاری)') + '<br><input type="text" name="product_site_name" value="' + (geminiAiWriterAdmin.defaultSiteName || '') + '" class="regular-text"></label>' +
                /* AI provider, model and internet usage selections are managed
                 * in the "تنظیمات API Gemini" section. The modal should only
                 * contain fields specific to the product itself. */
                '<label class="gemini-field-extra-instructions">' + (geminiAiWriterAdmin.extraInstructionsLabel || 'دستورالعمل اضافی (اختیاری)') + '<br><textarea name="prompt_instructions" rows="3" class="large-text code"></textarea></label>' +
                '<input type="hidden" name="gemini_content_type" value="product">' +
                '<input type="hidden" name="gemini_generate_nonce" value="' + geminiAiWriterAdmin.generateContentNonce + '">' +
                '<input type="hidden" name="process_immediately" id="product_process_immediately" value="0">' +
                '<button type="submit" class="button button-primary gemini-product-detail-submit">' + (geminiAiWriterAdmin.generateButtonDefaultText || 'افزودن به صف تولید') + '</button>' +
                '<button type="button" class="button gemini-product-draft-submit">' + (geminiAiWriterAdmin.generateAndDraftButtonText || 'تولید و پیش‌نویس') + '</button>' +
                '</form></div></div>';

            $('body').append(detailHtml);
            initGeminiTagInput($('#product_keyword_input_modal'));
        });

        $(document).on('click', '.gemini-product-draft-submit', function(e) {
            e.preventDefault();
            $('#product_process_immediately').val('1');
            $('#gemini-product-detail-form').trigger('submit');
        });

        $(document).on('click', '.gemini-product-detail-submit', function() {
            $('#product_process_immediately').val('0');
        });

        $(document).on('submit', '#gemini-product-detail-form', function(e) {
            e.preventDefault();
            var $form = $(this);
            if (geminiAiWriterAdmin && geminiAiWriterAdmin.debug) {
                console.log('[MohtavaKav] #gemini-product-detail-form submitted');
            }
            var $btn = $form.find('.gemini-product-detail-submit');
            var $feedback = $('#gemini-product-detail-feedback');
            if (!$feedback.length) {
                $feedback = $('<div id="gemini-product-detail-feedback" style="margin-top:10px;"></div>').appendTo($form);
            }
            $btn.prop('disabled', true).text(geminiAiWriterAdmin.processingText || 'در حال پردازش...');
            $feedback.text(geminiAiWriterAdmin.processingText || 'در حال پردازش...').css('color','blue');

            var formData = $form.serialize();
            formData += '&action=gemini_generate_content';
            var providerVal = $('#gemini_ai_provider_setting').val();
            if (typeof providerVal === 'undefined') {
                providerVal = geminiAiWriterAdmin.defaultAiProvider || 'google';
            }
            formData += '&gemini_ai_provider=' + encodeURIComponent(providerVal);
            var googleModelVal = $('#gemini_google_model_setting').val();
            if (typeof googleModelVal === 'undefined') {
                googleModelVal = geminiAiWriterAdmin.defaultGoogleModel || 'gemini-2.5-flash';
            }
            formData += '&gemini_google_model=' + encodeURIComponent(googleModelVal);
            var internetUsageVal = $('#gemini_internet_usage_setting').val();
            if (typeof internetUsageVal === 'undefined') {
                internetUsageVal = geminiAiWriterAdmin.currentInternetUsage || 'enabled';
            }
            formData += '&gemini_internet_usage=' + encodeURIComponent(internetUsageVal);

            $.post(geminiAiWriterAdmin.adminAjaxUrl, formData, function(response) {
                if (response.success && response.edit_link) {
                    window.location.href = response.edit_link;
                } else {
                    $feedback.text((geminiAiWriterAdmin.processingErrorText || 'خطا:') + ' ' + (response.message || geminiAiWriterAdmin.unknownErrorText || 'خطای ناشناخته.')).css('color','red');
                    $btn.prop('disabled', false).text(geminiAiWriterAdmin.generateButtonDefaultText || 'افزودن به صف تولید');
                }
            }).fail(function(jqXHR, textStatus, errorThrown) {
                $feedback.text((geminiAiWriterAdmin.processingErrorText || 'خطا:') + ' ' + errorThrown).css('color','red');
                $btn.prop('disabled', false).text(geminiAiWriterAdmin.generateButtonDefaultText || 'افزودن به صف تولید');
            });
        });

        $(document).on('click', '.gemini-product-close, #gemini-product-detail-overlay, .gemini-modal-overlay', function() {
            $('.gemini-modal-overlay').remove();
        });

        $(document).on('click', '#gemini-product-detail-modal, .gemini-modal', function(e) {
            e.stopPropagation();
        });

        $(document).on('gemini_product_generation_response', function(e, resp) {
            if (resp && resp.message) {
                alert(resp.message);
            }
            if (resp && resp.success && resp.edit_link) {
                window.location.href = resp.edit_link;
            }
            $('#gemini-product-modal-overlay').remove();
            $('#gemini-product-loading-overlay').remove();
        });


        // --- جلوگیری از ارسال فرم با Enter وقتی فوکوس روی فیلد تگ است ---
        $('#gemini-generate-form, #gemini-product-detail-form').on('keydown', '.gemini-tag-input', function(e) {
            if (e.keyCode === 13) {
                e.preventDefault();
            }
        });


        // --- منطق دکمه کپی در کلیپ‌بورد (اگر استفاده می‌شود) ---
        var $generatedContentArea = $('#generated-content-area');
        if ($generatedContentArea.length && $generatedContentArea.text().trim() !== '') {
            var $copyButton = $('<button type="button" class="button copy-to-clipboard-btn">' + (geminiAiWriterAdmin.copyText || 'کپی') + '</button>');
            var $prevH2 = $generatedContentArea.prev('h2');
            if ($prevH2.length) {
                $prevH2.append($copyButton);
            } else {
                 $generatedContentArea.before($copyButton);
            }

            $copyButton.on('click', function() {
                var textToCopy = $generatedContentArea.text();
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(textToCopy).then(function() {
                        alert(geminiAiWriterAdmin.copiedSuccessText || 'کپی شد!');
                    }, function(err) {
                        alert(geminiAiWriterAdmin.copiedFailedText || 'خطا در کپی.');
                        console.error('[MohtavaKav] Async: Could not copy text: ', err);
                    });
                } else {
                    var $tempTextArea = $('<textarea>');
                    $('body').append($tempTextArea);
                    $tempTextArea.val(textToCopy).select();
                    try {
                        document.execCommand('copy');
                        alert(geminiAiWriterAdmin.copiedSuccessText || 'کپی شد!');
                    } catch (err) {
                        alert(geminiAiWriterAdmin.copiedFailedText || 'خطا در کپی.');
                        console.error('[MohtavaKav] Fallback: Oops, unable to copy', err);
                    }
                    $tempTextArea.remove();
                }
            });
        }


        // --- منطق هندل کردن فرم تولید محتوا با AJAX ---
        var $generateForm = $('#gemini-generate-form');
        var $generateButton = $('#generate_content_button'); // ID دکمه submit
        var $draftButton = $('#generate_and_draft_button');
        var $processField = $('#process_immediately');

        $generateButton.on('click', function() {
            if ($processField.length) { $processField.val('0'); }
        });
        $draftButton.on('click', function(e) {
            e.preventDefault();
            if ($processField.length) { $processField.val('1'); }
            $generateForm.trigger('submit');
        });
        var $feedbackArea = $('#gemini-processing-feedback');

        $generateForm.on('submit', function(e) {
            e.preventDefault();
            if (geminiAiWriterAdmin && geminiAiWriterAdmin.debug) {
                console.log('[MohtavaKav] #gemini-generate-form submitted');
            }

            var selectedType = $contentTypeDropdown.val();
            var isValid = true;
            var errorMessage = '';

            // 1. چک کردن انتخاب نوع محتوا
            if (selectedType === '') {
                errorMessage = (geminiAiWriterAdmin.validationErrorText || 'خطای ورودی:') + ' ' + (geminiAiWriterAdmin.selectContentTypeText || 'لطفا نوع محتوا را انتخاب کنید.');
                isValid = false;
            } else {
                // 2. اعتبارسنجی فیلدهای اجباری بر اساس نوع محتوا
                if (selectedType === 'blog-post' || selectedType === 'blog-category' || selectedType === 'product-category') {
                    if ($('#blog_keywords_hidden').val().trim() === '') {
                        errorMessage = (geminiAiWriterAdmin.validationErrorText || 'خطای ورودی:') + ' ' + (geminiAiWriterAdmin.keywordsRequiredText || 'لطفا کلمه کلیدی را برای این نوع محتوا وارد کنید.');
                        isValid = false;
                    }
                    if (isValid && selectedType === 'blog-category') {
                        if ($('#blog_category_mode').val() === 'new') {
                            if ($('#blog_category_name').val().trim() === '') {
                                errorMessage = (geminiAiWriterAdmin.validationErrorText || 'خطای ورودی:') + ' ' + (geminiAiWriterAdmin.categoryNameRequiredText || 'لطفا نام دسته را وارد کنید.');
                                isValid = false;
                            }
                        } else {
                            var exVal = $('#existing_blog_category').val();
                            if (!exVal || exVal === '0') {
                                errorMessage = (geminiAiWriterAdmin.validationErrorText || 'خطای ورودی:') + ' ' + (geminiAiWriterAdmin.existingCategoryRequiredText || 'لطفا یک دسته موجود را انتخاب کنید.');
                                isValid = false;
                            }
                        }
                    } else if (isValid && selectedType === 'product-category') {
                        if ($('#product_category_mode').val() === 'new') {
                            if ($('#product_category_name').val().trim() === '') {
                                errorMessage = (geminiAiWriterAdmin.validationErrorText || 'خطای ورودی:') + ' ' + (geminiAiWriterAdmin.categoryNameRequiredText || 'لطفا نام دسته را وارد کنید.');
                                isValid = false;
                            }
                        } else {
                            var exVal2 = $('#existing_product_category').val();
                            if (!exVal2 || exVal2 === '0') {
                                errorMessage = (geminiAiWriterAdmin.validationErrorText || 'خطای ورودی:') + ' ' + (geminiAiWriterAdmin.existingCategoryRequiredText || 'لطفا یک دسته موجود را انتخاب کنید.');
                                isValid = false;
                            }
                        }
                    }
                } else if (selectedType === 'product') {
                    if ($('#product_name').val().trim() === '' || $('#brand_name').val().trim() === '') {
                        errorMessage = (geminiAiWriterAdmin.validationErrorText || 'خطای ورودی:') + ' ' + (geminiAiWriterAdmin.productNameBrandRequiredText || 'لطفا نام محصول و برند را وارد کنید.');
                        isValid = false;
                    }
                } else if (selectedType === 'brand-content') {
                    if ($('#brand_content_name').val().trim() === '') {
                        errorMessage = (geminiAiWriterAdmin.validationErrorText || 'خطای ورودی:') + ' ' + (geminiAiWriterAdmin.brandNameRequiredText || 'لطفا نام برند را وارد کنید.');
                        isValid = false;
                    }
                    if (isValid && $('#brand_mode').val() === 'existing') {
                        var exBrand = $('#existing_brand').val();
                        if (!exBrand || exBrand === '0') {
                            errorMessage = (geminiAiWriterAdmin.validationErrorText || 'خطای ورودی:') + ' ' + (geminiAiWriterAdmin.existingCategoryRequiredText || 'لطفا یک دسته موجود را انتخاب کنید.');
                            isValid = false;
                        }
                    }
                } else if (selectedType === 'single-paragraph') {
                    if ($('#paragraph_title').val().trim() === '') {
                        errorMessage = (geminiAiWriterAdmin.validationErrorText || 'خطای ورودی:') + ' ' + (geminiAiWriterAdmin.paragraphTitleRequiredText || 'لطفا عنوان یا موضوع پاراگراف را وارد کنید.');
                        isValid = false;
                    }
                }
            }

            // 3. چک کردن API Key
            if (
                isValid &&
                $apiKeyInput.length &&
                ($apiKeyInput.val().trim() === '' || !$apiKeyInput.prop('readonly'))
            ) {
                errorMessage = (geminiAiWriterAdmin.validationErrorText || 'خطای ورودی:') + ' ' + (geminiAiWriterAdmin.apiKeyRequiredText || 'لطفا کلید API Gemini را ابتدا ذخیره کنید.');
                isValid = false;
            }

            if (!isValid) {
                $feedbackArea.text(errorMessage).css('color', 'red').show();
                // مطمئن شوید دکمه ارسال اگر غیرفعال شده بود، دوباره فعال شود
                $generateButton.prop('disabled', false).val(geminiAiWriterAdmin.generateButtonDefaultText || 'افزودن به صف تولید');
                return;
            }

            // غیرفعال کردن دکمه و نمایش پیام پردازش
            // $generateButton.prop('disabled', true).val(geminiAiWriterAdmin.processingText || 'در حال پردازش...'); // .val() برای input type=submit
            $generateButton.prop('disabled', true).text(geminiAiWriterAdmin.processingText || 'در حال پردازش...'); // .text() برای button
            $feedbackArea.text(geminiAiWriterAdmin.processingText || 'در حال پردازش...').css('color', 'blue').show();

            var formData = $generateForm.serialize();
            var providerVal2 = $('#gemini_ai_provider_setting').val();
            if (typeof providerVal2 === 'undefined') {
                providerVal2 = geminiAiWriterAdmin.defaultAiProvider || 'google';
            }
            formData += '&gemini_ai_provider=' + encodeURIComponent(providerVal2);
            var googleModelVal2 = $('#gemini_google_model_setting').val();
            if (typeof googleModelVal2 === 'undefined') {
                googleModelVal2 = geminiAiWriterAdmin.defaultGoogleModel || 'gemini-2.5-flash';
            }
            formData += '&gemini_google_model=' + encodeURIComponent(googleModelVal2);
            var internetUsageVal2 = $('#gemini_internet_usage_setting').val();
            if (typeof internetUsageVal2 === 'undefined') {
                internetUsageVal2 = geminiAiWriterAdmin.currentInternetUsage || 'enabled';
            }
            formData += '&gemini_internet_usage=' + encodeURIComponent(internetUsageVal2);
            formData += '&action=gemini_generate_content&gemini_generate_nonce=' + geminiAiWriterAdmin.generateContentNonce;

            $.post(geminiAiWriterAdmin.adminAjaxUrl, formData, function(response) {
                if (response.success) {
                    if (response.content_html) {
                        $feedbackArea.text('موفقیت!').css('color', 'green');
                        var $area = $('#generated-content-area');
                        var $textarea = $('<textarea id="gemini-generated-editor" class="widefat" rows="10"></textarea>');
                        $area.html($textarea);
                        $textarea.val(response.content_html);

                        if (!geminiAiWriterAdmin.isBlockEditor) {
                            if (window.wp && wp.editor && wp.editor.remove) {
                                wp.editor.remove('gemini-generated-editor');
                            } else if (typeof tinymce !== 'undefined') {
                                var oldEd = tinymce.get('gemini-generated-editor');
                                if (oldEd) { oldEd.remove(); }
                            }
                            if (window.wp && wp.editor && wp.editor.initialize) {
                                wp.editor.initialize('gemini-generated-editor', { tinymce: true, quicktags: true });
                            } else if (typeof tinymce !== 'undefined') {
                                tinymce.init({ selector: '#gemini-generated-editor' });
                            }
                        }
                        $generateButton.prop('disabled', false).text(geminiAiWriterAdmin.generateButtonDefaultText || 'افزودن به صف تولید');
                    } else if (response.edit_link) {
                        $feedbackArea.text(geminiAiWriterAdmin.redirectingText || 'موفقیت! در حال انتقال...').css('color', 'green');
                        window.location.href = response.edit_link;
                    } else {
                        var queuedMsg = response.message || geminiAiWriterAdmin.queuedText || 'Request queued.';
                        $feedbackArea.text(queuedMsg).css('color', 'green');
                        $generateButton.prop('disabled', false).text(geminiAiWriterAdmin.generateButtonDefaultText || 'افزودن به صف تولید');
                    }
                } else {
                    $feedbackArea.text((geminiAiWriterAdmin.processingErrorText || 'خطا:') + ' ' + (response.message || (geminiAiWriterAdmin.unknownErrorText || 'خطای ناشناخته.'))).css('color', 'red');
                    $generateButton.prop('disabled', false).text(geminiAiWriterAdmin.generateButtonDefaultText || 'افزودن به صف تولید');
                }
            }).fail(function(jqXHR, textStatus, errorThrown) {
                console.error('[MohtavaKav] AJAX Generate Content failed:', textStatus, errorThrown, jqXHR);
                $feedbackArea.text((geminiAiWriterAdmin.processingErrorText || 'خطا:') + ' ' + errorThrown).css('color', 'red');
                $generateButton.prop('disabled', false).text(geminiAiWriterAdmin.generateButtonDefaultText || 'افزودن به صف تولید');
            });

        });

        // --- Queue item actions ---
        $(document).on('click', '.gemini-queue-start', function(e) {
            e.preventDefault();
            var id = $(this).data('id');
            var $icon = $(this);
            $icon.addClass('spin');
           var params = {
                action: 'gemini_process_queue_item',
                id: id,
                nonce: geminiAiWriterAdmin.processItemNonce
            };
            if (debug && loggingEnabled) { console.log('[MohtavaKav] queue start params', params); }
           $.post(geminiAiWriterAdmin.adminAjaxUrl, params, function(resp) {
                if (debug && loggingEnabled) { console.log('[MohtavaKav] queue start response', resp); }
                if (resp && resp.success) {
                    alert(geminiAiWriterAdmin.itemProcessedText || 'آیتم پردازش شد.');
                    location.reload();
                } else {
                    alert((resp && resp.data) ? resp.data : (geminiAiWriterAdmin.unknownErrorText || 'خطای ناشناخته رخ داد.'));
                    $icon.removeClass('spin');
                }
            }).fail(function() {
                if (debug && loggingEnabled) { console.log('[MohtavaKav] queue start ajax failed'); }
                alert(geminiAiWriterAdmin.unknownErrorText || 'خطای ناشناخته رخ داد.');
                $icon.removeClass('spin');
            });
        });

        $(document).on('click', '.gemini-queue-delete', function(e) {
            e.preventDefault();
            if (!confirm(geminiAiWriterAdmin.queueItemDeleteConfirmText || 'آیا آیتم به زباله‌دان منتقل شود؟')) {
                return;
            }
            var id = $(this).data('id');
            var $icon = $(this);
            var params = {
                action: 'gemini_delete_queue_item',
                id: id,
                nonce: geminiAiWriterAdmin.deleteItemNonce
            };
           if (debug && loggingEnabled) { console.log('[MohtavaKav] queue delete params', params); }
           $.post(geminiAiWriterAdmin.adminAjaxUrl, params, function(resp) {
                if (debug && loggingEnabled) { console.log('[MohtavaKav] queue delete response', resp); }
                if (resp && resp.success) {
                    alert(geminiAiWriterAdmin.itemDeletedText || 'آیتم به زباله‌دان منتقل شد.');
                    location.reload();
                } else {
                    alert((resp && resp.data) ? resp.data : (geminiAiWriterAdmin.unknownErrorText || 'خطای ناشناخته رخ داد.'));
                }
            }).fail(function() {
                if (debug && loggingEnabled) { console.log('[MohtavaKav] queue delete ajax failed'); }
                alert(geminiAiWriterAdmin.unknownErrorText || 'خطای ناشناخته رخ داد.');
            });
        });

        $(document).on('click', '.gemini-queue-restore', function(e) {
            e.preventDefault();
            var id = $(this).data('id');
            var params = {
                action: 'gemini_delete_queue_item',
                id: id,
                restore: 1,
                nonce: geminiAiWriterAdmin.deleteItemNonce
            };
           if (debug && loggingEnabled) { console.log('[MohtavaKav] queue restore params', params); }
           $.post(geminiAiWriterAdmin.adminAjaxUrl, params, function(resp) {
                if (debug && loggingEnabled) { console.log('[MohtavaKav] queue restore response', resp); }
                if (resp && resp.success) {
                    alert(geminiAiWriterAdmin.itemRestoredText || 'آیتم بازیابی شد.');
                    location.reload();
                } else {
                    alert((resp && resp.data) ? resp.data : (geminiAiWriterAdmin.unknownErrorText || 'خطای ناشناخته رخ داد.'));
                }
            }).fail(function() {
                if (debug && loggingEnabled) { console.log('[MohtavaKav] queue restore ajax failed'); }
                alert(geminiAiWriterAdmin.unknownErrorText || 'خطای ناشناخته رخ داد.');
            });
        });

        $(document).on('click', '.gemini-queue-delete-permanent', function(e) {
            e.preventDefault();
            if (!confirm(geminiAiWriterAdmin.queueItemDeleteConfirmText || 'آیا آیتم به زباله‌دان منتقل شود؟')) {
                return;
            }
            var id = $(this).data('id');
            var params = {
                action: 'gemini_delete_queue_item',
                id: id,
                force: 1,
                nonce: geminiAiWriterAdmin.deleteItemNonce
            };
           if (debug && loggingEnabled) { console.log('[MohtavaKav] queue delete perm params', params); }
           $.post(geminiAiWriterAdmin.adminAjaxUrl, params, function(resp) {
                if (debug && loggingEnabled) { console.log('[MohtavaKav] queue delete perm response', resp); }
                if (resp && resp.success) {
                    alert(geminiAiWriterAdmin.itemDeletedPermText || 'آیتم به طور کامل حذف شد.');
                    location.reload();
                } else {
                    alert((resp && resp.data) ? resp.data : (geminiAiWriterAdmin.unknownErrorText || 'خطای ناشناخته رخ داد.'));
                }
            }).fail(function() {
                if (debug && loggingEnabled) { console.log('[MohtavaKav] queue delete perm ajax failed'); }
                alert(geminiAiWriterAdmin.unknownErrorText || 'خطای ناشناخته رخ داد.');
            });
        });

        $(document).on('click', '.gemini-view-result, .gemini-queue-details', function(e) {
            var href = $(this).attr('href');
            if (href && href !== '#') {
                return; // allow normal navigation for direct links
            }
            e.preventDefault();
            var id = $(this).data('id');
            var isResult = $(this).hasClass('gemini-view-result');
            var action = isResult ? 'gemini_get_queue_item_result' : 'gemini_get_queue_item_details';
            var nonce = isResult ? geminiAiWriterAdmin.getItemResultNonce : geminiAiWriterAdmin.getItemDetailsNonce;

           var params = {
                action: action,
                id: id,
                nonce: nonce
            };
           if (debug && loggingEnabled) { console.log('[MohtavaKav] queue details params', params); }
           $.post(geminiAiWriterAdmin.adminAjaxUrl, params, function(resp) {
                if (debug && loggingEnabled) { console.log('[MohtavaKav] queue details response', resp); }
                if (resp && resp.success) {
                    var modalHtml = '<div id="gemini-queue-modal-overlay" class="gemini-product-modal-overlay gemini-modal-overlay">' +
                        '<div id="gemini-queue-modal" class="gemini-product-modal gemini-modal">' +
                        '<button type="button" class="gemini-queue-modal-close">×</button>' +
                        resp.data +
                        '</div></div>';
                    $('body').append(modalHtml);
                } else {
                    alert((resp && resp.data) ? resp.data : (geminiAiWriterAdmin.unknownErrorText || 'خطای ناشناخته رخ داد.'));
                }
            }).fail(function() {
                if (debug && loggingEnabled) { console.log('[MohtavaKav] queue details ajax failed'); }
                alert(geminiAiWriterAdmin.unknownErrorText || 'خطای ناشناخته رخ داد.');
            });
        });

        $(document).on('click', '.gemini-queue-modal-close, #gemini-queue-modal-overlay, .gemini-modal-overlay', function() {
            $('.gemini-modal-overlay').remove();
        });

        $(document).on('click', '#gemini-queue-modal, .gemini-modal', function(e) {
            e.stopPropagation();
        });

       function startQueue(ids) {
           var params = {
                action: 'gemini_start_queue',
                ids: ids,
                nonce: geminiAiWriterAdmin.startQueueNonce
            };
           if (debug && loggingEnabled) { console.log('[MohtavaKav] startQueue params', params); }
           $.post(geminiAiWriterAdmin.adminAjaxUrl, params, function(resp) {
                if (debug && loggingEnabled) { console.log('[MohtavaKav] startQueue response', resp); }
                if (resp && resp.success) {
                    alert(resp.data || geminiAiWriterAdmin.queueStartedText || 'صف شروع شد.');
                    location.reload();
                } else {
                    alert((resp && resp.data) ? resp.data : (geminiAiWriterAdmin.unknownErrorText || 'خطای ناشناخته رخ داد.'));
                }
            }).fail(function() {
                if (debug && loggingEnabled) { console.log('[MohtavaKav] startQueue ajax failed'); }
                alert(geminiAiWriterAdmin.unknownErrorText || 'خطای ناشناخته رخ داد.');
            });
        }


        $('#doaction, #doaction2').on('click', function(e) {
            var $form = $(this).closest('form');
            var action = $form.find('select[name="action"]').val();
            if (!action || action === '-1') {
                action = $form.find('select[name="action2"]').val();
            }
            if (action === 'start_queue') {
                e.preventDefault();
                var ids = [];
                $form.find('tbody th.check-column input[type="checkbox"]:checked').each(function() {
                    ids.push($(this).val());
                });
                startQueue(ids);
            }
        });

        if (geminiAiWriterAdmin && geminiAiWriterAdmin.isLogsPage) {
            $('#gemini-log-copy').on('click', function() {
                var text = $('#gemini-log-content').text();
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(text).then(function() {
                        alert(geminiAiWriterAdmin.copiedSuccessText || 'کپی شد!');
                    }, function() {
                        alert(geminiAiWriterAdmin.copiedFailedText || 'خطا در کپی.');
                    });
                } else {
                    var $temp = $('<textarea>');
                    $('body').append($temp);
                    $temp.val(text).select();
                    try {
                        document.execCommand('copy');
                        alert(geminiAiWriterAdmin.copiedSuccessText || 'کپی شد!');
                    } catch (err) {
                        alert(geminiAiWriterAdmin.copiedFailedText || 'خطا در کپی.');
                    }
                    $temp.remove();
                }
            });

            $('#gemini-log-delete').on('click', function(e) {
                if (!confirm(geminiAiWriterAdmin.deleteLogConfirmText || 'Are you sure?')) {
                    e.preventDefault();
                }
            });
        }

        // --- popup for meta box and term edit buttons ---
        // --- popup for meta box and term edit buttons ---
        window.geminiAiWriterOpenModal = function(type, rewriteId, termId) {
            type = type || 'blog-post';

            var modalHtml = '<div id="gemini-ai-popup-overlay" class="gemini-product-modal-overlay gemini-modal-overlay">' +
                '<div id="gemini-ai-popup-modal" class="gemini-product-modal gemini-modal">' +
                '<button type="button" class="gemini-ai-popup-close">×</button>' +
                '<form id="gemini-ai-generic-form">';

            if (type === 'blog-post') {
                modalHtml +=
                    '<label class="gemini-field-blog-keywords">کلمه کلیدی<br><input type="text" id="blog_keyword_input_modal" class="regular-text gemini-tag-input" data-target="#blog_keywords_hidden_modal"></label>' +
                    '<div class="gemini-tags-display" id="blog_keywords_display_modal"></div>' +
                    '<input type="hidden" name="blog_keywords" id="blog_keywords_hidden_modal" value="">' +
                    '<label class="gemini-field-suggested-title">عنوان پیشنهادی (اختیاری)<br><input type="text" name="blog_suggested_title" class="regular-text"></label>' +
                    '<label class="gemini-field-site-name">نام سایت شما(اختیاری)<br><input type="text" name="site_name" value="' + (geminiAiWriterAdmin.defaultSiteName || '') + '" class="regular-text"></label>';
            } else if (type === 'blog-category') {
                modalHtml +=
                    '<label class="gemini-field-blog-keywords">کلمه کلیدی<br><input type="text" id="blog_keyword_input_modal" class="regular-text gemini-tag-input" data-target="#blog_keywords_hidden_modal"></label>' +
                    '<div class="gemini-tags-display" id="blog_keywords_display_modal"></div>' +
                    '<input type="hidden" name="blog_keywords" id="blog_keywords_hidden_modal" value="">' +
                    '<label class="gemini-field-site-name">نام سایت شما(اختیاری)<br><input type="text" name="site_name" value="' + (geminiAiWriterAdmin.defaultSiteName || '') + '" class="regular-text"></label>' +
                    '<input type="hidden" name="blog_category_mode" value="' + (termId ? 'existing' : 'new') + '">' +
                    '<input type="hidden" name="existing_blog_category" value="' + (termId || '') + '">';
            } else if (type === 'product-category') {
                modalHtml +=
                    '<label class="gemini-field-blog-keywords">کلمه کلیدی<br><input type="text" id="blog_keyword_input_modal" class="regular-text gemini-tag-input" data-target="#blog_keywords_hidden_modal"></label>' +
                    '<div class="gemini-tags-display" id="blog_keywords_display_modal"></div>' +
                    '<input type="hidden" name="blog_keywords" id="blog_keywords_hidden_modal" value="">' +
                    '<label class="gemini-field-site-name">نام سایت شما(اختیاری)<br><input type="text" name="site_name" value="' + (geminiAiWriterAdmin.defaultSiteName || '') + '" class="regular-text"></label>' +
                    '<input type="hidden" name="product_category_mode" value="' + (termId ? 'existing' : 'new') + '">' +
                    '<input type="hidden" name="existing_product_category" value="' + (termId || '') + '">';
            } else if (type === 'brand-content') {
                modalHtml +=
                    '<label class="gemini-field-brand-content-name">نام برند<br><input type="text" name="brand_content_name" class="regular-text"></label>' +
                    '<label class="gemini-field-brand-english-name">نام انگلیسی برند (اختیاری)<br><input type="text" name="brand_english_name" class="regular-text"></label>' +
                    '<label class="gemini-field-site-name">نام سایت شما(اختیاری)<br><input type="text" name="brand_site_name" value="' + (geminiAiWriterAdmin.defaultSiteName || '') + '" class="regular-text"></label>' +
                    '<input type="hidden" name="brand_mode" value="' + (termId ? 'existing' : 'new') + '">' +
                    '<input type="hidden" name="existing_brand" value="' + (termId || '') + '">';
            }

            modalHtml +=
                '<label class="gemini-field-extra-instructions">' + (geminiAiWriterAdmin.extraInstructionsLabel || 'دستورالعمل اضافی (اختیاری)') + '<br><textarea name="prompt_instructions" rows="3" class="large-text code"></textarea></label>' +
                '<input type="hidden" name="gemini_content_type" value="' + type + '">' +
                '<input type="hidden" name="gemini_generate_nonce" value="' + geminiAiWriterAdmin.generateContentNonce + '">' +
                '<input type="hidden" name="process_immediately" id="generic_process_immediately" value="0">' +
                '<button type="submit" class="button button-primary gemini-generic-submit">' + (geminiAiWriterAdmin.generateButtonDefaultText || 'افزودن به صف تولید') + '</button>' +
                '<button type="button" class="button gemini-generic-draft-submit">' + (geminiAiWriterAdmin.generateAndDraftButtonText || 'تولید و پیش‌نویس') + '</button>' +
                '</form></div></div>';

            $('body').append(modalHtml);
            if ($('#blog_keyword_input_modal').length) {
                initGeminiTagInput($('#blog_keyword_input_modal'));
            }
        };

        $(document).on('click', '.gemini-ai-open-modal', function(e) {
            e.preventDefault();
            var type = $(this).data('content-type') || 'blog-post';
            var rewriteId = $(this).data('rewrite-id');
            var termId = $(this).data('term-id');

            var modalHtml = '<div id="gemini-generic-overlay" class="gemini-product-modal-overlay gemini-modal-overlay">' +
                '<div id="gemini-generic-modal" class="gemini-product-modal gemini-modal">' +
                '<button class="gemini-generic-close" type="button">×</button>' +
                '<p>' + (geminiAiWriterAdmin.chooseProductActionText || 'یک گزینه را انتخاب کنید:') + '</p>' +
                '<div class="gemini-generic-actions">' +
                    '<button class="gemini-generic-action" data-mode="new" data-type="' + type + '" data-rewrite-id="' + (rewriteId || '') + '" data-term-id="' + (termId || '') + '">' + (geminiAiWriterAdmin.newContentText || 'تولید محتوای جدید') + '</button>' +
                    '<button class="gemini-generic-action" data-mode="rewrite" data-type="' + type + '" data-rewrite-id="' + (rewriteId || '') + '" data-term-id="' + (termId || '') + '">' + (geminiAiWriterAdmin.rewriteContentText || 'بازنویسی محتوای فعلی') + '</button>' +
                '</div></div></div>';
            $('body').append(modalHtml);
        });

        $(document).on('click', '.gemini-generic-close, #gemini-generic-overlay, .gemini-modal-overlay', function() {
            $('.gemini-modal-overlay').remove();
            $('#gemini-post-loading-overlay').remove();
        });

        $(document).on('click', '#gemini-generic-modal, .gemini-modal', function(e) {
            e.stopPropagation();
        });

        $(document).on('click', '.gemini-generic-action', function(e) {
            e.preventDefault();
            var mode = $(this).data('mode');
            var type = $(this).data('type');
            var rewriteId = $(this).data('rewrite-id');
            var termId = $(this).data('term-id');

            $('#gemini-generic-overlay').remove();

            if (mode === 'rewrite' && type === 'blog-post' && rewriteId) {
                var loadingHtml = '<div id="gemini-post-loading-overlay" class="gemini-product-modal-overlay gemini-modal-overlay"><div class="gemini-loading-message">' + (geminiAiWriterAdmin.rewriteLoadingText || 'برای بازنویسی ارسال شد لطفا کمی صبر کنید') + '</div></div>';
                $('body').append(loadingHtml);
                $.post(geminiAiWriterAdmin.adminAjaxUrl, {
                    action: 'gemini_rewrite_blog_post',
                    post_id: rewriteId,
                    nonce: geminiAiWriterAdmin.generateContentNonce,
                    gemini_ai_provider: geminiAiWriterAdmin.defaultAiProvider || 'google',
                    gemini_google_model: geminiAiWriterAdmin.defaultGoogleModel || 'gemini-2.5-flash',
                    gemini_internet_usage: geminiAiWriterAdmin.currentInternetUsage || 'enabled'
                }, function(response) {
                    $(document).trigger('gemini_post_generation_response', response);
                }).fail(function(jqXHR, textStatus, errorThrown) {
                    $(document).trigger('gemini_post_generation_response', {
                        success: false,
                        message: (geminiAiWriterAdmin.processingErrorText || 'خطا:') + ' ' + errorThrown
                    });
                });
                return;
            }

            window.geminiAiWriterOpenModal(type, rewriteId, termId);
        });

        $(document).on('click', '.gemini-generic-draft-submit', function(e) {
            e.preventDefault();
            $('#generic_process_immediately').val('1');
            $('#gemini-ai-generic-form').trigger('submit');
        });

        $(document).on('click', '.gemini-generic-submit', function() {
            $('#generic_process_immediately').val('0');
        });

        $(document).on('submit', '#gemini-ai-generic-form', function(e) {
            e.preventDefault();
            var $form = $(this);
            var $btn = $form.find('.gemini-generic-submit');
            var $feedback = $('#gemini-generic-feedback');
            if (!$feedback.length) {
                $feedback = $('<div id="gemini-generic-feedback" style="margin-top:10px;"></div>').appendTo($form);
            }
            $btn.prop('disabled', true).text(geminiAiWriterAdmin.processingText || 'در حال پردازش...');
            $feedback.text(geminiAiWriterAdmin.processingText || 'در حال پردازش...').css('color','blue');

            var formData = $form.serialize();
            formData += '&action=gemini_generate_content';
            var providerVal = $('#gemini_ai_provider_setting').val();
            if (typeof providerVal === 'undefined') { providerVal = geminiAiWriterAdmin.defaultAiProvider || 'google'; }
            formData += '&gemini_ai_provider=' + encodeURIComponent(providerVal);
            var googleModelVal = $('#gemini_google_model_setting').val();
            if (typeof googleModelVal === 'undefined') { googleModelVal = geminiAiWriterAdmin.defaultGoogleModel || 'gemini-2.5-flash'; }
            formData += '&gemini_google_model=' + encodeURIComponent(googleModelVal);
            var internetUsageVal = $('#gemini_internet_usage_setting').val();
            if (typeof internetUsageVal === 'undefined') { internetUsageVal = geminiAiWriterAdmin.currentInternetUsage || 'enabled'; }
            formData += '&gemini_internet_usage=' + encodeURIComponent(internetUsageVal);

            $.post(geminiAiWriterAdmin.adminAjaxUrl, formData, function(response) {
                $(document).trigger('gemini_post_generation_response', response);
            }).fail(function(jqXHR, textStatus, errorThrown) {
                $(document).trigger('gemini_post_generation_response', {
                    success: false,
                    message: (geminiAiWriterAdmin.processingErrorText || 'خطا:') + ' ' + errorThrown
                });
            });
        });

        $(document).on('gemini_post_generation_response', function(e, resp) {
            if (resp && resp.message) {
                alert(resp.message);
            }
            if (resp && resp.success && resp.edit_link) {
                window.location.href = resp.edit_link;
            }
            $('#gemini-post-loading-overlay').remove();
            $('#gemini-ai-popup-overlay').remove();
        });

        $(document).on('click', '.gemini-ai-popup-close, #gemini-ai-popup-overlay, .gemini-modal-overlay', function() {
            $('.gemini-modal-overlay').remove();
        });

        $(document).on('click', '#gemini-ai-popup-modal, .gemini-modal', function(e) {
            e.stopPropagation();
        });

    }); // End document ready

})(jQuery);

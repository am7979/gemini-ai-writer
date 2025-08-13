<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
?>
<div id="gemini-product-detail-overlay" class="gemini-product-modal-overlay gemini-modal-overlay">
    <div id="gemini-product-detail-modal" class="gemini-product-modal gemini-modal">
        <button class="gemini-product-close" type="button">&times;</button>
        <form id="gemini-product-detail-form">
            <label class="gemini-field-product-name">
                <?php _e( 'نام محصول', 'gemini-ai-writer' ); ?><br>
                <input type="text" name="product_name" value="__PRODUCT_NAME__" class="regular-text" required>
            </label>
            <label class="gemini-field-product-keywords">
                <?php _e( 'کلمه کلیدی محصول (اختیاری)', 'gemini-ai-writer' ); ?><br>
                <input type="text" id="product_keyword_input_modal" class="regular-text gemini-tag-input" data-target="#product_keywords_hidden_modal">
            </label>
            <div class="gemini-tags-display" id="product_keywords_display_modal"></div>
            <input type="hidden" name="product_keywords" id="product_keywords_hidden_modal" value="">
            <label class="gemini-field-brand-name">
                <?php _e( 'برند', 'gemini-ai-writer' ); ?><br>
                <input type="text" name="brand_name" value="__BRAND_NAME__" class="regular-text" required>
            </label>
            <label class="gemini-field-product-identifier">
                <?php _e( 'شناسه/SKU', 'gemini-ai-writer' ); ?><br>
                <input type="text" name="product_identifier" value="__SKU__" class="regular-text" __READONLY__>
            </label>
            <label class="gemini-field-site-name">
                <?php _e( 'نام سایت شما (اختیاری)', 'gemini-ai-writer' ); ?><br>
                <input type="text" name="product_site_name" value="__DEFAULT_SITE_NAME__" class="regular-text">
            </label>
            <label class="gemini-field-extra-instructions">
                <?php _e( 'دستورالعمل اضافی (اختیاری)', 'gemini-ai-writer' ); ?><br>
                <textarea name="prompt_instructions" rows="3" class="large-text code"></textarea>
            </label>
            <input type="hidden" name="gemini_content_type" value="product">
            <input type="hidden" name="gemini_generate_nonce" value="__NONCE__">
            <input type="hidden" name="process_immediately" id="product_process_immediately" value="0">
            <button type="submit" class="button button-primary gemini-product-detail-submit">
                <?php _e( 'افزودن به صف تولید', 'gemini-ai-writer' ); ?>
            </button>
            <button type="button" class="button gemini-product-draft-submit">
                <?php _e( 'تولید و پیش‌نویس', 'gemini-ai-writer' ); ?>
            </button>
        </form>
    </div>
</div>

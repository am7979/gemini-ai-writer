<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
?>
<div id="gemini-ai-popup-overlay" class="gemini-product-modal-overlay gemini-modal-overlay">
    <div id="gemini-ai-popup-modal" class="gemini-product-modal gemini-modal">
        <button type="button" class="gemini-ai-popup-close">&times;</button>
        <form id="gemini-ai-generic-form">
            __FIELDS__
            <label class="gemini-field-extra-instructions">
                <?php _e( 'دستورالعمل اضافی (اختیاری)', 'gemini-ai-writer' ); ?>
                <br><textarea name="prompt_instructions" rows="3" class="large-text code"></textarea>
            </label>
            <input type="hidden" name="gemini_content_type" value="__TYPE__">
            <input type="hidden" name="gemini_generate_nonce" value="__NONCE__">
            <input type="hidden" name="process_immediately" id="generic_process_immediately" value="0">
            <button type="submit" class="button button-primary gemini-generic-submit">
                <?php _e( 'افزودن به صف تولید', 'gemini-ai-writer' ); ?>
            </button>
            <button type="button" class="button gemini-generic-draft-submit">
                <?php _e( 'تولید و پیش‌نویس', 'gemini-ai-writer' ); ?>
            </button>
        </form>
    </div>
</div>

<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
?>
<div id="gemini-generic-overlay" class="gemini-product-modal-overlay gemini-modal-overlay">
    <div id="gemini-generic-modal" class="gemini-product-modal gemini-modal">
        <button class="gemini-generic-close" type="button">&times;</button>
        <p class="gemini-generic-title"><?php _e( 'لطفا یک گزینه را انتخاب کنید:', 'gemini-ai-writer' ); ?></p>
        <div class="gemini-generic-actions">
            <button class="gemini-generic-action gemini-action-new" data-mode="new" data-type="__TYPE__" data-rewrite-id="__REWRITE_ID__" data-term-id="__TERM_ID__">
                <?php _e( 'تولید محتوای جدید', 'gemini-ai-writer' ); ?>
            </button>
            <button class="gemini-generic-action gemini-action-rewrite" data-mode="rewrite" data-type="__TYPE__" data-rewrite-id="__REWRITE_ID__" data-term-id="__TERM_ID__">
                <?php _e( 'بازنویسی محتوای فعلی', 'gemini-ai-writer' ); ?>
            </button>
        </div>
    </div>
</div>

<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
?>
<div id="gemini-product-modal-overlay" class="gemini-product-modal-overlay gemini-modal-overlay">
    <div id="gemini-product-modal" class="gemini-product-modal gemini-modal">
        <button class="gemini-product-close" type="button">&times;</button>
        <p><?php _e( 'لطفا یک گزینه را انتخاب کنید:', 'gemini-ai-writer' ); ?></p>
        <div class="gemini-product-actions">
            <button class="gemini-product-action" data-mode="new" data-id="__ID__">
                <?php _e( 'تولید محتوای جدید', 'gemini-ai-writer' ); ?>
            </button>
            <button class="gemini-product-action" data-mode="rewrite" data-id="__ID__">
                <?php _e( 'بازنویسی محتوای فعلی', 'gemini-ai-writer' ); ?>
            </button>
        </div>
        <p class="gemini-product-manual-note">
            <?php _e( 'بعد از ساخت محصول با AI، قیمت و سایر ویژگی‌ها را به‌صورت دستی تکمیل کنید.', 'gemini-ai-writer' ); ?>
        </p>
    </div>
</div>

<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

/**
 * Display a debug notice in the admin area when debug mode is enabled.
 */
function gemini_ai_writer_admin_debug_notice() {
    if ( defined( 'GEMINI_AI_WRITER_DEBUG' ) && GEMINI_AI_WRITER_DEBUG && gemini_ai_writer_user_can() ) {
        echo '<div class="notice notice-warning"><p>' .
            esc_html__( 'حالت دیباگ فعال است. ممکن است لاگ‌های اضافی نوشته شود.', 'gemini-ai-writer' ) .
            '</p></div>';
    }
}
add_action( 'admin_notices', 'gemini_ai_writer_admin_debug_notice' );

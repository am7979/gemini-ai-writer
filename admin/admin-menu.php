<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}
// admin/admin-menu.php
/**
 * ایجاد منوهای افزونه در بخش مدیریت.
 */
function gemini_ai_writer_add_menus() {

    // منوی اصلی افزونه
    add_menu_page(
        __( 'تولید محتوای جدید با Gemini', 'gemini-ai-writer' ),
        __( 'محتواکاو', 'gemini-ai-writer' ),
        'manage_options',
        'gemini-ai-writer',
        'gemini_ai_writer_render_settings_page',
        'dashicons-edit',
        26
    );

    // صفحه تنظیمات برای نمایش در زیرمنو
    add_submenu_page(
        'gemini-ai-writer',
        __( 'تنظیمات', 'gemini-ai-writer' ),
        __( 'تنظیمات', 'gemini-ai-writer' ),
        'manage_options',
        'gemini-ai-writer',
        'gemini_ai_writer_render_settings_page'
    );

    // صفحه صف تولید
    add_submenu_page(
        'gemini-ai-writer',
        __( 'صف تولید', 'gemini-ai-writer' ),
        __( 'صف تولید', 'gemini-ai-writer' ),
        'manage_options',
        'gemini-ai-writer-queue',
        'gemini_ai_writer_render_queue_page'
    );

    // صفحه دستورالعمل‌ها
    add_submenu_page(
        'gemini-ai-writer',
        __( 'دستورالعمل‌ها', 'gemini-ai-writer' ),
        __( 'دستورالعمل‌ها', 'gemini-ai-writer' ),
        'manage_options',
        'gemini-ai-writer-instructions',
        'gemini_ai_writer_render_instructions_page'
    );

    // صفحه لاگ‌ها فقط در حالت دیباگ نمایش داده می‌شود
    if ( defined( 'GEMINI_AI_WRITER_DEBUG' ) && GEMINI_AI_WRITER_DEBUG ) {
        add_submenu_page(
            'gemini-ai-writer',
            __( 'لاگ‌ها', 'gemini-ai-writer' ),
            __( 'لاگ‌ها', 'gemini-ai-writer' ),
            'manage_options',
            'gemini-ai-writer-logs',
            'gemini_ai_writer_render_logs_page'
        );
    }

    // زیرمنو در منوی نوشته‌ها
    add_submenu_page(
        'edit.php',
        __( 'تولید محتوای جدید با Gemini', 'gemini-ai-writer' ),
        __( 'محتوای جدید با AI', 'gemini-ai-writer' ),
        'manage_options',
        'gemini-ai-writer-generate',
        'gemini_ai_writer_render_settings_page'
    );

    // لینک فهرست همه تولیدات
    add_submenu_page(
        'edit.php',
        __( 'همه تولیدات Gemini', 'gemini-ai-writer' ),
        __( 'همه تولیدات AI', 'gemini-ai-writer' ),
        'manage_options',
        'edit.php?post_type=post&meta_key=_generated_by_gemini&meta_compare=EXISTS&gemini_generated_filter=generated'
    );

    // زیرمنو در منوی محصولات در صورت فعال بودن ووکامرس
    if ( class_exists( 'WooCommerce' ) ) {
        add_submenu_page(
            'edit.php?post_type=product',
            __( 'تولید محتوای جدید با Gemini', 'gemini-ai-writer' ),
            __( 'محتوای جدید با AI', 'gemini-ai-writer' ),
            'manage_options',
            'gemini-ai-writer-product',
            'gemini_ai_writer_render_settings_page'
        );
    }
}
add_action( 'admin_menu', 'gemini_ai_writer_add_menus' );
?>

<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}
// admin/admin-menu.php
/**
 * اضافه کردن زیرمنوهای افزونه به منوی استاندارد "نوشته‌ها" در پیشخوان وردپرس.
 */
function gemini_ai_writer_add_submenus_to_posts() {

    // زیرمنوی اول: "محتوای جدید" - لینک به صفحه فرم تولید محتوا.
    add_submenu_page(
        'edit.php',                                      // اسلاگ والد: 'edit.php' برای منوی "نوشته‌ها"
        __( 'تولید محتوای جدید با Gemini', 'gemini-ai-writer' ), // عنوان صفحه
        __( 'محتوای جدید با AI', 'gemini-ai-writer' ),     // عنوان منو در زیر مجموعه
        'manage_options',                               // سطح دسترسی
        'gemini-ai-writer-generate',                    // اسلاگ این زیرمنو
        'gemini_ai_writer_render_settings_page'         // تابع نمایش محتوای فرم تولید
        //, 28 // موقعیت اختیاری
    );


    // زیرمنوی دوم: "همه تولیدات" - لینک به لیست نوشته‌های عادی فیلتر شده.
    // ******** تغییر اصلی اینجاست: اضافه کردن پارامتر gemini_generated_filter=generated به URL ********
    add_submenu_page(
        'edit.php',                                      // اسلاگ والد: 'edit.php' برای منوی "نوشته‌ها"
        __( 'همه تولیدات Gemini', 'gemini-ai-writer' ),   // عنوان صفحه برای لیست
        __( 'همه تولیدات AI', 'gemini-ai-writer' ),      // عنوان منو در زیر مجموعه
        'manage_options',                               // سطح دسترسی
        // URL شامل پارامتر فیلتر است تا لیست از قبل فیلتر شده نمایش داده شود
        // و منوی کشویی نیز مقدار صحیح را نشان دهد.
        'edit.php?post_type=post&meta_key=_generated_by_gemini&meta_compare=EXISTS&gemini_generated_filter=generated',
        null                                               // چون لینک مستقیم است و تابع callback نداریم
        //, 30 // موقعیت اختیاری
    );

}
// هوک کردن تابع به اکشن admin_menu برای افزودن منوها.
add_action( 'admin_menu', 'gemini_ai_writer_add_submenus_to_posts' );
?>

<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

/**
 * ثبت Custom Post Type برای محتواهای تولید شده توسط Gemini
 */
function gemini_ai_writer_register_cpt() {

    $labels = [
        'name'                  => _x( 'تولیدات Gemini', 'Post Type General Name', 'gemini-ai-writer' ),
        'singular_name'         => _x( 'تولید Gemini', 'Post Type Singular Name', 'gemini-ai-writer' ),
        'menu_name'             => __( 'تولیدات Gemini', 'gemini-ai-writer' ),
        'name_admin_bar'        => __( 'تولید Gemini', 'gemini-ai-writer' ),
        'archives'              => __( 'آرشیو تولیدات', 'gemini-ai-writer' ),
        'attributes'            => __( 'ویژگی‌های تولید', 'gemini-ai-writer' ),
        'parent_item_colon'     => __( 'تولید والد:', 'gemini-ai-writer' ),
        'all_items'             => __( 'همه تولیدات', 'gemini-ai-writer' ), // برای زیرمنوی "همه ..."
        'add_new_item'          => __( 'افزودن تولید Gemini', 'gemini-ai-writer' ),
        'add_new'               => __( 'افزودن تولید', 'gemini-ai-writer' ), // برای دکمه "افزودن جدید" اصلی
        'new_item'              => __( 'تولید Gemini جدید', 'gemini-ai-writer' ),
        'edit_item'             => __( 'ویرایش تولید Gemini', 'gemini-ai-writer' ),
        'update_item'           => __( 'به‌روزرسانی تولید Gemini', 'gemini-ai-writer' ),
        'view_item'             => __( 'مشاهده تولید Gemini', 'gemini-ai-writer' ),
        'view_items'            => __( 'مشاهده تولیدات Gemini', 'gemini-ai-writer' ),
        'search_items'          => __( 'جستجوی تولیدات Gemini', 'gemini-ai-writer' ),
        'not_found'             => __( 'موردی یافت نشد', 'gemini-ai-writer' ),
        'not_found_in_trash'    => __( 'موردی در سطل زباله یافت نشد', 'gemini-ai-writer' ),
        'featured_image'        => __( 'تصویر شاخص', 'gemini-ai-writer' ),
        'set_featured_image'    => __( 'تنظیم تصویر شاخص', 'gemini-ai-writer' ),
        'remove_featured_image' => __( 'حذف تصویر شاخص', 'gemini-ai-writer' ),
        'use_featured_image'    => __( 'استفاده به عنوان تصویر شاخص', 'gemini-ai-writer' ),
        'insert_into_item'      => __( 'درج در تولید', 'gemini-ai-writer' ),
        'uploaded_to_this_item' => __( 'بارگذاری در این تولید', 'gemini-ai-writer' ),
        'items_list'            => __( 'لیست تولیدات Gemini', 'gemini-ai-writer' ),
        'items_list_navigation' => __( 'پیمایش لیست تولیدات', 'gemini-ai-writer' ),
        'filter_items_list'     => __( 'فیلتر لیست تولیدات', 'gemini-ai-writer' ),
    ];
    $args = [
        'label'                 => __( 'تولید Gemini', 'gemini-ai-writer' ),
        'description'           => __( 'محتواهای تولید شده توسط افزونه Gemini AI Writer', 'gemini-ai-writer' ),
        'labels'                => $labels,
        'supports'              => ['title', 'editor', 'author', 'thumbnail', 'excerpt', 'comments', 'revisions', 'custom-fields', 'page-attributes', 'post-formats'], // ویژگی‌های اصلی نوشته‌ها
        'taxonomies'            => ['category', 'post_tag'], // اضافه کردن دسته‌بندی‌ها و برچسب‌های پیش‌فرض وردپرس
        'hierarchical'          => false, // مثل نوشته‌ها، نه برگه‌ها
        'public'                => true,  // **مهم:** برای اینکه مثل نوشته‌ها عمل کنه و توسط افزونه‌هایی مثل Rank Math شناسایی بشه
        'show_ui'               => true,
        'show_in_menu'          => true,  // **مهم:** اجازه می‌ده وردپرس منوی استاندارد این CPT رو ایجاد کنه
        'menu_position'         => 5,     // نزدیک به منوی "نوشته‌ها" (نوشته‌ها معمولاً ۵ هستند)
        'menu_icon'             => 'dashicons-lightbulb', // یا 'dashicons-welcome-write-blog' یا هر آیکون دیگری
        'show_in_admin_bar'     => true,
        'show_in_nav_menus'     => true,
        'can_export'            => true,
        'has_archive'           => true, // **مهم:** اگر می‌خوای صفحه آرشیو برای این نوع پست داشته باشی (مثل example.com/gaw_content/)
        'exclude_from_search'   => false, // **مهم:** اجازه می‌ده در جستجوی سایت نمایش داده بشن
        'publicly_queryable'    => true,
        'capability_type'       => 'post', // استفاده از سطوح دسترسی "نوشته"
        'rewrite'               => ['slug' => 'gemini-creations', 'with_front' => true], // **مهم:** اسلاگ برای URLها (مثال: example.com/gemini-creations/my-title/)
                                            // 'with_front' => true یعنی اگر ساختار پیوند یکتای شما شامل /blog/ باشه، این هم اون رو خواهد داشت.
    ];
    register_post_type( 'gaw_content', $args ); // نام CPT ما 'gaw_content' است

}
add_action( 'init', 'gemini_ai_writer_register_cpt', 0 );

/**
 * (اختیاری اما توصیه شده) وقتی CPT با قابلیت rewrite فعال می‌شود،
 * باید قوانین بازنویسی وردپرس را یکبار flush کرد.
 * این کار را می‌توان در زمان فعال‌سازی افزونه انجام داد.
 */
function gemini_ai_writer_rewrite_flush_on_activation() {
    gemini_ai_writer_register_cpt(); // اطمینان از ثبت CPT قبل از flush
    flush_rewrite_rules();
}
// register_activation_hook( __FILE__, 'gemini_ai_writer_rewrite_flush_on_activation' );
// این هوک باید در فایل اصلی افزونه باشد. فعلا کامنت می‌کنیم و به صورت دستی انجام می‌دهیم.

// اگر می‌خواهید متاباکس‌های پیش‌فرض رنک مث (یا یواست) برای CPT شما نمایش داده شوند،
// معمولا نیازی به کد اضافی نیست اگر CPT به درستی 'public' و دارای 'supports' مناسب باشد.
// اما گاهی اوقات افزونه‌های سئو تنظیماتی برای فعال کردن CPTها دارند.
// برای رنک مث، به مسیر Rank Math SEO > Titles & Meta > Post Types: [نام CPT شما] بروید
// و مطمئن شوید که فعال است و تنظیمات دلخواه را اعمال کنید.
?>

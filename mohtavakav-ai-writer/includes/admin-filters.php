<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

// includes/admin-filters.php
/**
 * اضافه کردن فیلتر سفارشی "تولید شده با AI" به لیست نوشته‌ها در پیشخوان.
 */
function gemini_ai_writer_add_generated_filter_dropdown() {
    // دریافت اطلاعات مربوط به صفحه فعلی مدیریت.
    $screen = get_current_screen();

    // اطمینان حاصل شود که فقط در صفحه لیست نوشته‌های عادی ('post') نمایش داده شود.
    // 'edit-post' آی‌دی صفحه لیست نوشته‌های استاندارد وردپرس است.
    if ( $screen->id === 'edit-post' && $screen->post_type === 'post' ) {

        // مقدار فعلی فیلتر را از URL دریافت می‌کنیم.
        $current_filter = isset( $_GET['gemini_generated_filter'] ) ? sanitize_text_field( $_GET['gemini_generated_filter'] ) : '';
        ?>
        <select name="gemini_generated_filter" id="gemini-generated-filter-dropdown">
            <option value=""><?php _e( 'نمایش همه نوشته‌ها', 'gemini-ai-writer' ); ?></option>
            <option value="generated" <?php selected( $current_filter, 'generated' ); ?>><?php _e( 'فقط تولید شده با AI', 'gemini-ai-writer' ); ?></option>
            <option value="not_generated" <?php selected( $current_filter, 'not_generated' ); ?>><?php _e( 'فقط نوشته‌های عادی', 'gemini-ai-writer' ); ?></option>
        </select>
        <?php
    }
}
// اتصال تابع به هوک restrict_manage_posts.
add_action( 'restrict_manage_posts', 'gemini_ai_writer_add_generated_filter_dropdown' );

/**
 * اضافه کردن فیلتر "تولید شده با AI" به صفحه محصولات ووکامرس.
 */
function gemini_ai_writer_add_generated_filter_dropdown_products() {
    $screen = get_current_screen();

    if ( $screen->id === 'edit-product' && $screen->post_type === 'product' ) {
        $current_filter = isset( $_GET['gemini_generated_filter'] ) ? sanitize_text_field( $_GET['gemini_generated_filter'] ) : '';
        ?>
        <select name="gemini_generated_filter" id="gemini-generated-filter-dropdown">
            <option value=""><?php _e( 'نمایش همه محصولات', 'gemini-ai-writer' ); ?></option>
            <option value="generated" <?php selected( $current_filter, 'generated' ); ?>><?php _e( 'فقط تولید شده با AI', 'gemini-ai-writer' ); ?></option>
            <option value="not_generated" <?php selected( $current_filter, 'not_generated' ); ?>><?php _e( 'فقط محصولات عادی', 'gemini-ai-writer' ); ?></option>
        </select>
        <?php
    }
}
add_action( 'restrict_manage_posts', 'gemini_ai_writer_add_generated_filter_dropdown_products' );


/**
 * فیلتر کردن کوئری لیست نوشته‌ها بر اساس فیلتر سفارشی "تولید شده با AI" یا لینک منوی "همه تولیدات".
 *
 * @param WP_Query $query آبجکت کوئری وردپرس (passed by reference).
 */
function gemini_ai_writer_filter_admin_posts_list( $query ) {
    // اطمینان حاصل شود که فقط در بخش مدیریت، برای کوئری اصلی، و در صفحه لیست نوشته‌های عادی اجرا می‌شود.
    // از get_current_screen() برای اطمینان از نوع پست استفاده می‌کنیم.
    if ( ! is_admin() || ! $query->is_main_query() ) {
        return;
    }

    $screen = get_current_screen();
    if ( $screen && $screen->id === 'edit-post' && $screen->post_type === 'post' ) {

        // --- مدیریت فیلتر سفارشی (منوی کشویی) ---
        $selected_filter = isset( $_GET['gemini_generated_filter'] ) ? sanitize_text_field( $_GET['gemini_generated_filter'] ) : '';

        if ( ! empty( $selected_filter ) ) {
            $meta_query = $query->get('meta_query', []);
            if ( 'generated' === $selected_filter ) {
                $meta_query[] = [
                    'key'     => '_generated_by_gemini',
                    'compare' => 'EXISTS',
                ];
            } elseif ( 'not_generated' === $selected_filter ) {
                 $meta_query[] = [
                    'key'     => '_generated_by_gemini',
                    'compare' => 'NOT EXISTS',
                 ];
            }
             $query->set( 'meta_query', $meta_query );

        } else {
            // --- مدیریت فیلتر برای منوی "همه تولیدات" ---
            // اگر فیلتر کشویی انتخاب نشده، بررسی می‌کنیم آیا از لینک منوی "همه تولیدات" آمده‌ایم؟
            // لینک منو شامل meta_key=_generated_by_gemini است.
            // در این حالت، کوئری نباید تغییر کند چون لینک خودش فیلتر را اعمال کرده است.
            // اگر پارامتر meta_key=_generated_by_gemini در URL *نیست* (یعنی در لیست عادی "همه نوشته‌ها" هستیم)
            if ( ! isset( $_GET['meta_key'] ) || '_generated_by_gemini' !== $_GET['meta_key'] ) {
                 // نوشته‌هایی که توسط افزونه ما تولید شده‌اند را پنهان کن.
                 $meta_query = $query->get('meta_query', []);
                 $meta_query[] = [
                    'key'     => '_generated_by_gemini',
                    'compare' => 'NOT EXISTS',
                 ];
                 $query->set( 'meta_query', $meta_query );
            }
             // اگر از لینک منوی "همه تولیدات" آمده باشیم (meta_key=_generated_by_gemini وجود دارد)،
             // این بخش else اجرا نمی‌شود و کوئری به صورت پیش‌فرض (فیلتر شده) باقی می‌ماند که صحیح است.
        }
    }
}
// اتصال به هوک pre_get_posts
add_action( 'pre_get_posts', 'gemini_ai_writer_filter_admin_posts_list' );

/**
 * فیلتر کردن لیست محصولات بر اساس فیلتر سفارشی.
 */
function gemini_ai_writer_filter_admin_products_list( $query ) {
    if ( ! is_admin() || ! $query->is_main_query() ) {
        return;
    }

    $screen = get_current_screen();
    if ( $screen && $screen->id === 'edit-product' && $screen->post_type === 'product' ) {
        $selected_filter = isset( $_GET['gemini_generated_filter'] ) ? sanitize_text_field( $_GET['gemini_generated_filter'] ) : '';

        if ( ! empty( $selected_filter ) ) {
            $meta_query = $query->get( 'meta_query', [] );
            if ( 'generated' === $selected_filter ) {
                $meta_query[] = [
                    'key'     => '_generated_by_gemini',
                    'compare' => 'EXISTS',
                ];
            } elseif ( 'not_generated' === $selected_filter ) {
                $meta_query[] = [
                    'key'     => '_generated_by_gemini',
                    'compare' => 'NOT EXISTS',
                ];
            }
            $query->set( 'meta_query', $meta_query );
        } else {
            // "نمایش همه محصولات" انتخاب شده است، بنابراین هیچ فیلتری اعمال نمی‌شود.
        }
    }
}
add_action( 'pre_get_posts', 'gemini_ai_writer_filter_admin_products_list' );

// (اختیاری) افزودن ستون "تولید شده با AI" به لیست نوشته‌های عادی
function gemini_ai_writer_add_generated_column($columns) {
    $date_column = $columns['date'];
    unset($columns['date']);
    $columns['generated_by_ai'] = __('تولید شده با AI', 'gemini-ai-writer');
    $columns['date'] = $date_column;
    return $columns;
}
add_filter('manage_post_posts_columns', 'gemini_ai_writer_add_generated_column');
add_filter('manage_product_posts_columns', 'gemini_ai_writer_add_generated_column');

function gemini_ai_writer_display_generated_column($column, $post_id) {
    if ($column === 'generated_by_ai') {
        $is_generated = get_post_meta($post_id, '_generated_by_gemini', true);
        if ($is_generated) {
            echo '<span class="dashicons dashicons-lightbulb" title="' . esc_attr__( 'تولید شده با Gemini AI', 'gemini-ai-writer' ) . '"></span>';
        }
    }
}
add_action('manage_post_posts_custom_column', 'gemini_ai_writer_display_generated_column', 10, 2);
add_action('manage_product_posts_custom_column', 'gemini_ai_writer_display_generated_column', 10, 2);

/**
 * Add custom "Generate with AI" action link to WooCommerce products list.
 *
 * @param array   $actions Existing row actions.
 * @param WP_Post $post    Current post object.
 *
 * @return array Modified actions array.
 */
function gemini_ai_writer_product_row_actions( $actions, $post ) {
    if ( 'product' === $post->post_type ) {
        if ( ! class_exists( 'WooCommerce' ) && ! function_exists( 'wc_get_product' ) ) {
            return $actions;
        }

        $product    = function_exists( 'wc_get_product' ) ? wc_get_product( $post->ID ) : null;
        $sku        = $product ? $product->get_sku() : '';
        $brand_name = get_post_meta( $post->ID, '_gemini_brand_name', true );

        $link  = '<a href="#" class="gemini-generate-product" ';
        $link .= 'data-id="' . absint( $post->ID ) . '" ';
        $link .= 'data-sku="' . esc_attr( $sku ) . '" ';
        $link .= 'data-name="' . esc_attr( $post->post_title ) . '" ';
        $link .= 'data-brand="' . esc_attr( $brand_name ) . '">';
        $link .= esc_html__( 'تولید یا بازنویسی با AI', 'gemini-ai-writer' ) . '</a>';
        $actions['gemini_generate_product'] = $link;
    }
    return $actions;
}

function gemini_ai_writer_maybe_add_product_row_actions() {
    if ( class_exists( 'WooCommerce' ) || function_exists( 'wc_get_product' ) ) {
        add_filter( 'post_row_actions', 'gemini_ai_writer_product_row_actions', 10, 2 );
    }
}
add_action( 'admin_init', 'gemini_ai_writer_maybe_add_product_row_actions' );

/**
 * Add row action for regular posts.
 */
function gemini_ai_writer_post_row_actions( $actions, $post ) {
    if ( 'post' === $post->post_type ) {
        $link  = '<a href="#" class="gemini-ai-open-modal"';
        $link .= ' data-content-type="blog-post"';
        $link .= ' data-rewrite-id="' . absint( $post->ID ) . '"';
        $link .= '>' . esc_html__( 'تولید یا بازنویسی با AI', 'gemini-ai-writer' ) . '</a>';
        $actions['gemini_generate_post'] = $link;
    }
    return $actions;
}
add_filter( 'post_row_actions', 'gemini_ai_writer_post_row_actions', 20, 2 );

/**
 * Add row action for categories and custom taxonomies.
 */
function gemini_ai_writer_taxonomy_row_actions( $actions, $tag ) {
    $taxonomy = $tag->taxonomy;
    $supported = [
        'category'     => 'blog-category',
        'product_cat'  => 'product-category',
        'product_brand' => 'brand-content',
        'pwb-brand'    => 'brand-content',
    ];

    if ( isset( $supported[ $taxonomy ] ) ) {
        $type = $supported[ $taxonomy ];
        $link  = '<a href="#" class="gemini-ai-open-modal"';
        $link .= ' data-content-type="' . esc_attr( $type ) . '"';
        $link .= ' data-term-id="' . absint( $tag->term_id ) . '"';
        $link .= '>' . esc_html__( 'تولید یا بازنویسی با AI', 'gemini-ai-writer' ) . '</a>';
        $actions['gemini_generate_term'] = $link;
    }

    return $actions;
}
add_filter( 'tag_row_actions', 'gemini_ai_writer_taxonomy_row_actions', 20, 2 );

?>

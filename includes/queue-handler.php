<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Queue handling functions with basic rate limiting.
 *
 * Two transients track API usage:
 * - `gemini_ai_writer_minute_count` resets every minute.
 * - `gemini_ai_writer_daily_count` lasts for 24 hours.
 * Processing pauses when 10 requests per minute or 500 per day are reached.
 */

if ( ! defined( 'GEMINI_AI_WRITER_MINUTE_LIMIT' ) ) {
    define( 'GEMINI_AI_WRITER_MINUTE_LIMIT', 10 );
}
if ( ! defined( 'GEMINI_AI_WRITER_DAILY_LIMIT' ) ) {
    define( 'GEMINI_AI_WRITER_DAILY_LIMIT', 500 );
}

/**
 * Register queue item post type.
 */
function gemini_ai_writer_register_queue_cpt() {
    register_post_type(
        'gemini_queue_item',
        [
            'label'  => 'Gemini Queue Item',
            'public' => false,
            'show_ui' => false,
            'supports' => [ 'custom-fields' ],
        ]
    );
}
add_action( 'init', 'gemini_ai_writer_register_queue_cpt' );

/**
 * Enqueue a new item.
 *
 * @param array $params Parameters for generation.
 * @return int|WP_Error Post ID on success.
 */
function gemini_ai_writer_enqueue_item( $params ) {
    $post_id = wp_insert_post(
        [
            'post_type'   => 'gemini_queue_item',
            'post_status' => 'private',
            'post_title'  => 'Gemini Queue Item',
            'post_author' => $params['user_id'] ?? get_current_user_id(),
        ],
        true
    );

    if ( ! is_wp_error( $post_id ) ) {
        update_post_meta( $post_id, '_queue_params', $params );
        update_post_meta( $post_id, '_status', 'pending' );
        gemini_ai_writer_log_message( "Enqueued item {$post_id}" );
    } else {
        gemini_ai_writer_log_message( 'Failed to enqueue item: ' . $post_id->get_error_message() );
    }

    return $post_id;
}

/**
 * Get next pending queue item ID.
 *
 * @return int Item ID or 0 if none.
 */
function gemini_ai_writer_get_next_queue_item() {
    $q = new WP_Query([
        'post_type'      => 'gemini_queue_item',
        'posts_per_page' => 1,
        'orderby'        => 'ID',
        'order'          => 'ASC',
        'meta_query'     => [
            [
                'key'   => '_status',
                'value' => 'pending',
            ],
        ],
        'fields' => 'ids',
    ]);

    return $q->posts ? (int) $q->posts[0] : 0;
}

/**
 * Check if rate limits are exceeded.
 *
 * @return bool
 */
function gemini_ai_writer_rate_limit_exceeded() {
    $minute = (int) get_transient( 'gemini_ai_writer_minute_count' );
    $daily  = (int) get_transient( 'gemini_ai_writer_daily_count' );

    return ( $minute >= GEMINI_AI_WRITER_MINUTE_LIMIT ) || ( $daily >= GEMINI_AI_WRITER_DAILY_LIMIT );
}

/**
 * Increment usage counters stored in transients.
 */
function gemini_ai_writer_increment_usage_counters() {
    $minute = (int) get_transient( 'gemini_ai_writer_minute_count' );
    set_transient( 'gemini_ai_writer_minute_count', $minute + 1, MINUTE_IN_SECONDS );

    $daily = (int) get_transient( 'gemini_ai_writer_daily_count' );
    set_transient( 'gemini_ai_writer_daily_count', $daily + 1, DAY_IN_SECONDS );
}

/**
 * Retrieve basic queue statistics and today's API usage.
 *
 * @return array Associative array with processed, failed, pending and daily_usage counts.
 */
function gemini_ai_writer_get_queue_stats() {
    $base_args = [
        'post_type'      => 'gemini_queue_item',
        'post_status'    => 'private',
        'posts_per_page' => -1,
        'fields'         => 'ids',
    ];

    $processed_q = new WP_Query( array_merge( $base_args, [
        'meta_key'   => '_status',
        'meta_value' => 'complete',
    ] ) );

    $failed_q = new WP_Query( array_merge( $base_args, [
        'meta_key'   => '_status',
        'meta_value' => 'failed',
    ] ) );

    $pending_q = new WP_Query( array_merge( $base_args, [
        'meta_query' => [
            [
                'key'     => '_status',
                'value'   => [ 'pending', 'processing' ],
                'compare' => 'IN',
            ],
        ],
    ] ) );

    return [
        'processed'   => count( $processed_q->posts ),
        'failed'      => count( $failed_q->posts ),
        'pending'     => count( $pending_q->posts ),
        'daily_usage' => (int) get_transient( 'gemini_ai_writer_daily_count' ),
    ];
}

/**
 * Process a single queue item by ID.
 *
 * @param int $item_id Queue item ID.
 * @return array|false Result array or false on failure.
 */
function gemini_ai_writer_process_queue_item( $item_id ) {
    $params = get_post_meta( $item_id, '_queue_params', true );
    if ( ! is_array( $params ) ) {
        update_post_meta( $item_id, '_status', 'failed' );
        gemini_ai_writer_log_message( "Queue item {$item_id} missing params" );
        return false;
    }

    gemini_ai_writer_log_message( "Processing queue item {$item_id}" );

    update_post_meta( $item_id, '_status', 'processing' );
    $result = gemini_ai_writer_generate_content_from_queue( $params );
    gemini_ai_writer_increment_usage_counters();

    update_post_meta( $item_id, '_result', $result );
    update_post_meta( $item_id, '_status', $result['success'] ? 'complete' : 'failed' );

    if ( ! $result['success'] ) {
        gemini_ai_writer_log_message( "Queue item {$item_id} failed: " . $result['message'] );
    } else {
        gemini_ai_writer_log_message( "Queue item {$item_id} processed successfully" );
    }

    return $result;
}

/**
 * Process a specific queue item respecting rate limits.
 *
 * @param int $item_id Queue item ID.
 * @return bool True on success, false otherwise.
 */
function gemini_ai_writer_process_single_item( $item_id ) {
    if ( gemini_ai_writer_rate_limit_exceeded() ) {
        gemini_ai_writer_log_message( 'Rate limit hit while processing single item' );
        wp_schedule_single_event( time() + 60, 'gemini_ai_writer_process_queue_event' );
        return false;
    }

    if ( ! $item_id ) {
        return false;
    }

    gemini_ai_writer_process_queue_item( $item_id );

    return true;
}

/**
 * Process next queue item when cron fires.
 */
function gemini_ai_writer_process_queue() {
    // Pause processing when usage limits are reached.
    if ( gemini_ai_writer_rate_limit_exceeded() ) {
        gemini_ai_writer_log_message( 'Rate limit hit while processing queue' );
        wp_schedule_single_event( time() + 60, 'gemini_ai_writer_process_queue_event' );
        return;
    }

    $item_id = gemini_ai_writer_get_next_queue_item();
    if ( ! $item_id ) {
        return;
    }

    gemini_ai_writer_log_message( "Processing queue event item {$item_id}" );
    gemini_ai_writer_process_queue_item( $item_id );
}
add_action( 'gemini_ai_writer_process_queue_event', 'gemini_ai_writer_process_queue' );

/**
 * Cron interval every minute.
 */
function gemini_ai_writer_queue_cron_schedules( $schedules ) {
    $schedules['gemini_queue_minute'] = [
        'interval' => 60,
        'display'  => 'Gemini Queue Minute',
    ];
    return $schedules;
}
add_filter( 'cron_schedules', 'gemini_ai_writer_queue_cron_schedules' );

/**
 * Schedule cron event.
 */
function gemini_ai_writer_schedule_queue_cron() {
    if ( ! wp_next_scheduled( 'gemini_ai_writer_process_queue_event' ) ) {
        wp_schedule_event( time(), 'gemini_queue_minute', 'gemini_ai_writer_process_queue_event' );
    }
}

/**
 * Unschedule cron event.
 */
function gemini_ai_writer_unschedule_queue_cron() {
    $timestamp = wp_next_scheduled( 'gemini_ai_writer_process_queue_event' );
    if ( $timestamp ) {
        wp_unschedule_event( $timestamp, 'gemini_ai_writer_process_queue_event' );
    }
}

/**
 * Generate content for a queued item using existing logic.
 *
 * @param array $params Stored parameters.
 * @return array Result array with success, message and edit_link keys.
 */
function gemini_ai_writer_generate_content_from_queue( $params ) {
    $result = [
        'success' => false,
        'message' => '',
        'edit_link' => '',
    ];

    $encrypted_api_key = get_option( 'gemini_ai_writer_api_key', '' );
    $api_key = $encrypted_api_key ? gemini_ai_writer_decrypt( $encrypted_api_key ) : '';
    if ( empty( $api_key ) ) {
        $result['message'] = __( 'کلید API موجود نیست.', 'gemini-ai-writer' );
        return $result;
    }

    $content_type = $params['content_type'] ?? '';
    $system_instruction = $params['system_instruction'] ?? '';
    $user_request_prompt = $params['user_request_prompt'] ?? '';
    $internet_usage_setting = $params['internet_usage_setting'] ?? 'enabled';
    $google_model = $params['google_model'] ?? 'gemini-2.5-flash';
    $generated_post_title = $params['generated_post_title'] ?? '';
    $meta_data_to_save = $params['meta_data_to_save'] ?? [];

    $proxy = '';
    if ( get_option( 'gemini_ai_writer_use_proxies' ) && get_option( 'gemini_ai_writer_selected_proxy' ) ) {
        $proxy = get_option( 'gemini_ai_writer_selected_proxy' );
    }
    $markdown = gemini_ai_writer_call_api( $api_key, $system_instruction, $user_request_prompt, $internet_usage_setting, $google_model, $proxy );
    if ( is_wp_error( $markdown ) ) {
        $result['message'] = $markdown->get_error_message();
        return $result;
    }

    $html_content = $markdown;
    if ( class_exists( 'Parsedown' ) ) {
        $Parser = new Parsedown();
        $html_content = $Parser->text( $markdown );
    }
    $html_content = wp_kses_post( $html_content );

    if ( 'single-paragraph' === $content_type ) {
        $result['success'] = true;
        $result['message'] = __( 'پاراگراف با موفقیت تولید شد.', 'gemini-ai-writer' );
        $result['content_html'] = $html_content;
        return $result;
    }

    if ( 'blog-category' === $content_type ) {
        $category_mode     = $meta_data_to_save['_gemini_category_mode'] ?? 'new';
        $category_name     = $meta_data_to_save['_gemini_category_name'] ?? '';
        $category_slug     = $meta_data_to_save['_gemini_category_slug'] ?? '';
        $category_parent   = intval( $meta_data_to_save['_gemini_category_parent'] ?? 0 );
        $existing_category = intval( $meta_data_to_save['_gemini_existing_category'] ?? 0 );

        if ( 'existing' === $category_mode && $existing_category > 0 ) {
            $term_result = wp_update_term( $existing_category, 'category', [ 'description' => $html_content ] );
            if ( is_wp_error( $term_result ) ) {
                $result['message'] = __( 'خطا در به‌روزرسانی دسته‌بندی: ', 'gemini-ai-writer' ) . $term_result->get_error_message();
                return $result;
            }
            $result['success'] = true;
            $result['message'] = __( 'دسته‌بندی با موفقیت به‌روزرسانی شد.', 'gemini-ai-writer' );
            $result['edit_link'] = get_edit_term_link( $existing_category, 'category', '' );
            return $result;
        }

        $args = [
            'cat_name'             => $category_name,
            'category_description' => $html_content,
            'category_nicename'    => $category_slug,
            'category_parent'      => $category_parent,
        ];
        $cat_id = wp_insert_category( $args );
        if ( is_wp_error( $cat_id ) || empty( $cat_id ) ) {
            $message = is_wp_error( $cat_id ) ? $cat_id->get_error_message() : __( 'خطای نامشخص هنگام ایجاد دسته‌بندی.', 'gemini-ai-writer' );
            $result['message'] = __( 'خطا در ایجاد دسته‌بندی: ', 'gemini-ai-writer' ) . $message;
            return $result;
        }
        $result['success'] = true;
        $result['message'] = __( 'دسته‌بندی با موفقیت ایجاد شد.', 'gemini-ai-writer' );
        $result['edit_link'] = get_edit_term_link( $cat_id, 'category', '' );
        return $result;
    }

    if ( 'product-category' === $content_type && taxonomy_exists( 'product_cat' ) ) {
        $category_mode     = $meta_data_to_save['_gemini_category_mode'] ?? 'new';
        $category_name     = $meta_data_to_save['_gemini_category_name'] ?? '';
        $category_slug     = $meta_data_to_save['_gemini_category_slug'] ?? '';
        $category_parent   = intval( $meta_data_to_save['_gemini_category_parent'] ?? 0 );
        $existing_category = intval( $meta_data_to_save['_gemini_existing_category'] ?? 0 );

        if ( 'existing' === $category_mode && $existing_category > 0 ) {
            $term_result = wp_update_term( $existing_category, 'product_cat', [ 'description' => $html_content ] );
            if ( is_wp_error( $term_result ) ) {
                $result['message'] = __( 'خطا در به‌روزرسانی دسته‌بندی: ', 'gemini-ai-writer' ) . $term_result->get_error_message();
                return $result;
            }
            $result['success'] = true;
            $result['message'] = __( 'دسته‌بندی با موفقیت به‌روزرسانی شد.', 'gemini-ai-writer' );
            $result['edit_link'] = get_edit_term_link( $existing_category, 'product_cat', '' );
            return $result;
        }

        $args = [
            'slug'        => $category_slug,
            'parent'      => $category_parent,
            'description' => $html_content,
        ];
        $term = wp_insert_term( $category_name, 'product_cat', $args );
        if ( is_wp_error( $term ) || empty( $term['term_id'] ) ) {
            $message = is_wp_error( $term ) ? $term->get_error_message() : __( 'خطای نامشخص هنگام ایجاد دسته‌بندی.', 'gemini-ai-writer' );
            $result['message'] = __( 'خطا در ایجاد دسته‌بندی: ', 'gemini-ai-writer' ) . $message;
            return $result;
        }
        $cat_id = $term['term_id'];
        $result['success'] = true;
        $result['message'] = __( 'دسته‌بندی با موفقیت ایجاد شد.', 'gemini-ai-writer' );
        $result['edit_link'] = get_edit_term_link( $cat_id, 'product_cat', '' );
        return $result;
    }

    if ( 'brand-content' === $content_type && ( taxonomy_exists( 'product_brand' ) || taxonomy_exists( 'pwb-brand' ) ) ) {
        $brand_tax        = taxonomy_exists( 'product_brand' ) ? 'product_brand' : 'pwb-brand';
        $brand_mode       = $meta_data_to_save['_gemini_brand_mode'] ?? 'new';
        $brand_content    = $meta_data_to_save['_gemini_brand_content_name'] ?? '';
        $brand_slug       = $meta_data_to_save['_gemini_brand_slug'] ?? '';
        $brand_parent     = intval( $meta_data_to_save['_gemini_brand_parent'] ?? 0 );
        $existing_brand   = intval( $meta_data_to_save['_gemini_existing_brand'] ?? 0 );

        if ( 'existing' === $brand_mode && $existing_brand > 0 ) {
            $term_result = wp_update_term( $existing_brand, $brand_tax, [
                'name'        => $brand_content,
                'description' => $html_content,
                'slug'        => $brand_slug,
                'parent'      => $brand_parent,
            ] );
            if ( is_wp_error( $term_result ) ) {
                $result['message'] = __( 'خطا در به‌روزرسانی برند: ', 'gemini-ai-writer' ) . $term_result->get_error_message();
                return $result;
            }
            $result['success'] = true;
            $result['message'] = __( 'برند با موفقیت به‌روزرسانی شد.', 'gemini-ai-writer' );
            $result['edit_link'] = get_edit_term_link( $existing_brand, $brand_tax, '' );
            return $result;
        }

        $args = [
            'slug'        => $brand_slug,
            'parent'      => $brand_parent,
            'description' => $html_content,
        ];
        $term = wp_insert_term( $brand_content, $brand_tax, $args );
        if ( is_wp_error( $term ) || empty( $term['term_id'] ) ) {
            $message = is_wp_error( $term ) ? $term->get_error_message() : __( 'خطای نامشخص هنگام ایجاد برند.', 'gemini-ai-writer' );
            $result['message'] = __( 'خطا در ایجاد برند: ', 'gemini-ai-writer' ) . $message;
            return $result;
        }
        $brand_id = $term['term_id'];
        $result['success'] = true;
        $result['message'] = __( 'برند با موفقیت ایجاد شد.', 'gemini-ai-writer' );
        $result['edit_link'] = get_edit_term_link( $brand_id, $brand_tax, '' );
        return $result;
    }

    if ( 'product' === $content_type && class_exists( 'WooCommerce' ) ) {
        $product_identifier = $meta_data_to_save['_gemini_product_identifier'] ?? '';

        $new_post_data = [
            'post_title'   => wp_strip_all_tags( $generated_post_title ),
            'post_content' => $html_content,
            'post_status'  => 'draft',
            'post_type'    => 'product',
            'post_author'  => $params['user_id'] ?? get_current_user_id(),
        ];

        $post_id = 0;
        if ( ! empty( $product_identifier ) ) {
            if ( is_numeric( $product_identifier ) ) {
                $post_id = absint( $product_identifier );
            } else {
                $post_id = wc_get_product_id_by_sku( $product_identifier );
            }
        }

        if ( $post_id ) {
            $new_post_data['ID'] = $post_id;
            $post_id = wp_update_post( $new_post_data, true );
        } else {
            $post_id = wp_insert_post( $new_post_data, true );
            if ( ! is_wp_error( $post_id ) && ! empty( $product_identifier ) ) {
                update_post_meta( $post_id, '_sku', $product_identifier );
            }
        }

        if ( is_wp_error( $post_id ) ) {
            $result['message'] = __( 'خطا در ذخیره محتوای تولید شده: ', 'gemini-ai-writer' ) . $post_id->get_error_message();
            return $result;
        }

        update_post_meta( $post_id, '_generated_by_gemini', true );
        update_post_meta( $post_id, '_gemini_content_type', $content_type );
        foreach ( $meta_data_to_save as $meta_key => $meta_value ) {
            if ( ! empty( $meta_value ) || ( is_numeric( $meta_value ) && 0 === $meta_value ) ) {
                update_post_meta( $post_id, $meta_key, $meta_value );
            }
        }
        $result['success'] = true;
        $result['message'] = __( 'محتوا با موفقیت تولید و ذخیره شد.', 'gemini-ai-writer' );
        $result['edit_link'] = get_edit_post_link( $post_id, 'raw' );
        return $result;
    }

    $new_post_data = [
        'post_title'   => wp_strip_all_tags( $generated_post_title ),
        'post_content' => $html_content,
        'post_status'  => 'draft',
        'post_type'    => 'post',
        'post_author'  => $params['user_id'] ?? get_current_user_id(),
    ];

    $post_id = wp_insert_post( $new_post_data, true );
    if ( is_wp_error( $post_id ) ) {
        $result['message'] = __( 'خطا در ذخیره محتوای تولید شده: ', 'gemini-ai-writer' ) . $post_id->get_error_message();
        return $result;
    }

    update_post_meta( $post_id, '_generated_by_gemini', true );
    update_post_meta( $post_id, '_gemini_content_type', $content_type );
    foreach ( $meta_data_to_save as $meta_key => $meta_value ) {
        if ( ! empty( $meta_value ) || ( is_numeric( $meta_value ) && 0 === $meta_value ) ) {
            update_post_meta( $post_id, $meta_key, $meta_value );
        }
    }

    $result['success'] = true;
    $result['message'] = __( 'محتوا با موفقیت تولید و ذخیره شد.', 'gemini-ai-writer' );
    $result['edit_link'] = get_edit_post_link( $post_id, 'raw' );
    return $result;
}

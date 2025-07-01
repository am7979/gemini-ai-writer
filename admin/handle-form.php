<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}
// admin/handle-form.php
// (Parsedown include and other initial checks remain the same)
if ( ! class_exists( 'Parsedown' ) ) {
    $parsedown_path = GEMINI_AI_WRITER_PATH . 'includes/lib/Parsedown.php';
    if ( file_exists( $parsedown_path ) ) {
        require_once $parsedown_path;
    } else {
         if ( is_admin() && gemini_ai_writer_user_can() ) {
             add_action( 'admin_notices', function() {
                 echo '<div class="notice notice-error"><p>';
                 echo __( 'Error: Parsedown library not found. Markdown to HTML conversion will be skipped.', 'gemini-ai-writer' );
                 echo '</p></div>';
             });
         }
    }
}

/**
 * Helper function to get system instruction from a file.
 *
 * @param string $content_type_slug The slug for the content type (e.g., 'blog-post').
 * @return string The system instruction string or an empty string if not found.
 */
function gemini_ai_writer_get_system_instruction_from_file( $content_type_slug ) {
    $slug          = sanitize_key( $content_type_slug );
    $transient_key = 'gemini_instruction_' . $slug;
    $cached        = get_transient( $transient_key );

    if ( false !== $cached ) {
        return $cached;
    }

    $file_path = GEMINI_AI_WRITER_PATH . 'includes/system-instructions/' . $slug . '.txt';
    if ( file_exists( $file_path ) ) {
        $instruction = file_get_contents( $file_path );
        if ( false !== $instruction ) {
            $instruction = trim( $instruction );
            set_transient( $transient_key, $instruction, HOUR_IN_SECONDS * 12 );
            return $instruction;
        }
    }

    error_log( 'MohtavaKav: System instruction file not found for ' . $slug . ' at ' . $file_path );
    return ''; // Return empty or a default fallback if file not found
}

/**
 * Retrieve instruction from saved option or fallback to file.
 *
 * @param string $slug Instruction slug.
 * @return string
 */
function gemini_ai_writer_get_system_instruction( $slug ) {
    $option = get_option( 'gemini_ai_writer_instruction_' . sanitize_key( $slug ), '' );
    if ( '' !== $option ) {
        return $option;
    }
    return gemini_ai_writer_get_system_instruction_from_file( $slug );
}


function gemini_ai_writer_ajax_generate_content() {
    $response = [
        'success' => false,
        'message' => __( 'خطای ناشناخته هنگام پردازش.', 'gemini-ai-writer' ),
        'edit_link' => '',
    ];

    if ( ! isset( $_POST['gemini_generate_nonce'] ) || ! wp_verify_nonce( $_POST['gemini_generate_nonce'], 'gemini_generate_action' ) ) {
        $response['message'] = __( 'خطای امنیتی! Nonce نامعتبر است.', 'gemini-ai-writer' );
        wp_send_json( $response );
    }
    if ( ! gemini_ai_writer_user_can() ) {
        $response['message'] = __( 'شما اجازه انجام این عملیات را ندارید.', 'gemini-ai-writer' );
        wp_send_json( $response );
    }

    $encrypted_api_key = get_option( 'gemini_ai_writer_api_key', '' );
    $api_key = $encrypted_api_key ? gemini_ai_writer_decrypt( $encrypted_api_key ) : '';
    $instructions = isset( $_POST['prompt_instructions'] ) ? sanitize_textarea_field( trim( $_POST['prompt_instructions'] ) ) : '';
    $content_type = isset( $_POST['gemini_content_type'] ) ? sanitize_text_field( trim( $_POST['gemini_content_type'] ) ) : '';
    $ai_provider = isset( $_POST['gemini_ai_provider'] ) ? sanitize_text_field( trim( $_POST['gemini_ai_provider'] ) ) : 'google';
    $google_model = isset( $_POST['gemini_google_model'] ) ? sanitize_text_field( trim( $_POST['gemini_google_model'] ) ) : 'gemini-2.5-flash';

    // Supported Google models
    $supported_models = [
        'gemini-2.0-flash-lite',
        'gemini-2.0-flash',
        'gemini-2.5-flash',
    ];

    if ( ! in_array( $google_model, $supported_models, true ) ) {
        $google_model = 'gemini-2.5-flash';
        if ( is_admin() && gemini_ai_writer_user_can() ) {
            add_action( 'admin_notices', function() {
                echo '<div class="notice notice-warning"><p>';
                echo __( 'مدل انتخابی پشتیبانی نمی‌شود. Gemini 2.5 Flash به طور پیش‌فرض انتخاب شد.', 'gemini-ai-writer' );
                echo '</p></div>';
            });
        }
    }

    // NEW: دریافت تنظیمات استفاده از اینترنت (از فرم یا مقدار ذخیره شده)
    $internet_usage_setting = isset( $_POST['gemini_internet_usage'] ) ? sanitize_text_field( trim( $_POST['gemini_internet_usage'] ) ) : get_option( 'gemini_ai_writer_internet_usage', 'enabled' );
    if ( ! in_array( $internet_usage_setting, ['enabled', 'disabled'], true ) ) {
        $internet_usage_setting = 'enabled';
    }

    if ( empty( $api_key ) ) {
         $response['message'] = __( 'لطفاً ابتدا کلید API خود را ذخیره کنید.', 'gemini-ai-writer' ) ;
         wp_send_json( $response );
    }
    if ( empty( $content_type ) ) {
         $response['message'] = __( 'لطفاً یک نوع محتوا انتخاب کنید.', 'gemini-ai-writer' );
         wp_send_json( $response );
    }

    if ( $ai_provider !== 'google' ) {
         $response['message'] = __( 'ارائه‌دهنده هوش مصنوعی نامعتبر است.', 'gemini-ai-writer' );
         wp_send_json( $response );
    }

    $user_request_prompt_details = '';
    $generated_post_title = '';
    $system_instruction = ''; // Will be loaded from file
    $validation_error = '';
    $meta_data_to_save = [];
    $prompt_goal_for_user_request = '';

    // Load system instruction from option or file based on content_type
    $system_instruction = gemini_ai_writer_get_system_instruction( $content_type );

    if ( empty( $system_instruction ) ) {
        // Fallback or error if system instruction file is missing or empty
        $response['message'] = sprintf( __( 'دستورالعمل سیستم برای نوع محتوای "%s" یافت نشد یا خالی است. لطفاً فایل‌های دستور را بررسی کنید.', 'gemini-ai-writer' ), $content_type );
        wp_send_json( $response );
        return; // Important to stop execution
    }


    switch ($content_type) {
        case 'blog-post':
            $prompt_goal_for_user_request = __( 'Generate a complete blog post based on the following details.', 'gemini-ai-writer' );
            // $system_instruction is already loaded from 'blog-post.txt'

            $keywords_str = isset($_POST['blog_keywords']) ? sanitize_text_field(trim($_POST['blog_keywords'])) : '';
            $suggested_title = isset($_POST['blog_suggested_title']) ? sanitize_text_field(trim($_POST['blog_suggested_title'])) : '';
            $site_name = isset($_POST['site_name']) ? sanitize_text_field(trim($_POST['site_name'])) : '';

            if (empty($keywords_str)) { $validation_error = __( 'لطفاً برای این نوع محتوا کلمات کلیدی وارد کنید.', 'gemini-ai-writer' ); break; }

            $user_request_prompt_details = "Keywords: {$keywords_str}";
            if (!empty($suggested_title)) { $user_request_prompt_details .= "\nSuggested Title: {$suggested_title}"; }
            if (!empty($site_name)) { $user_request_prompt_details .= "\nTarget Website Name (for context): {$site_name}"; }

            $generated_post_title = !empty($suggested_title) ? $suggested_title : __( 'پیش‌نویس مقاله بلاگ با هوش مصنوعی', 'gemini-ai-writer' ) . ' - ' . $keywords_str;

            $meta_data_to_save['_gemini_keywords'] = $keywords_str;
            $meta_data_to_save['_gemini_suggested_title'] = $suggested_title;
            $meta_data_to_save['_gemini_site_name'] = $site_name;
            break;

        case 'blog-category':
            $prompt_goal_for_user_request = __( 'Generate a complete description for a blog category based on the following details.', 'gemini-ai-writer' );
            // $system_instruction is already loaded from 'blog-category.txt'

            $keywords_str = isset($_POST['blog_keywords']) ? sanitize_text_field(trim($_POST['blog_keywords'])) : '';
            $site_name = isset($_POST['site_name']) ? sanitize_text_field(trim($_POST['site_name'])) : '';
            $category_mode = isset($_POST['blog_category_mode']) ? sanitize_text_field($_POST['blog_category_mode']) : 'new';
            $category_name = isset($_POST['blog_category_name']) ? sanitize_text_field(trim($_POST['blog_category_name'])) : '';
            $category_slug = isset($_POST['blog_category_slug']) ? sanitize_title(trim($_POST['blog_category_slug'])) : '';
            $category_parent = isset($_POST['blog_category_parent']) ? intval($_POST['blog_category_parent']) : 0;
            $existing_category = isset($_POST['existing_blog_category']) ? intval($_POST['existing_blog_category']) : 0;
            if (empty($keywords_str)) { $validation_error = __( 'لطفاً برای این نوع محتوا کلمات کلیدی وارد کنید.', 'gemini-ai-writer' ); break; }
            $user_request_prompt_details = "Category Topic (based on keywords): {$keywords_str}";
            if (!empty($site_name)) { $user_request_prompt_details .= "\nTarget Website Name (for context): {$site_name}"; }
            $generated_post_title = __( 'پیش‌نویس دسته‌بندی بلاگ با هوش مصنوعی', 'gemini-ai-writer' ) . ' - ' . $keywords_str;
            $meta_data_to_save['_gemini_keywords'] = $keywords_str;
            $meta_data_to_save['_gemini_site_name'] = $site_name;
            $meta_data_to_save['_gemini_category_mode'] = $category_mode;
            $meta_data_to_save['_gemini_category_name'] = $category_name;
            $meta_data_to_save['_gemini_category_slug'] = $category_slug;
            $meta_data_to_save['_gemini_category_parent'] = $category_parent;
            $meta_data_to_save['_gemini_existing_category'] = $existing_category;
            break;

        case 'product':
            $prompt_goal_for_user_request = __( 'Generate a complete and compelling product description based on the following details.', 'gemini-ai-writer' );
            // $system_instruction is already loaded from 'product.txt'
            $product_name = isset($_POST['product_name']) ? sanitize_text_field(trim($_POST['product_name'])) : '';
            $brand_name = isset($_POST['brand_name']) ? sanitize_text_field(trim($_POST['brand_name'])) : '';
            $product_keywords_str = isset($_POST['product_keywords']) ? sanitize_text_field(trim($_POST['product_keywords'])) : '';
            $product_site_name = isset($_POST['product_site_name']) ? sanitize_text_field(trim($_POST['product_site_name'])) : '';
            $product_identifier = isset($_POST['product_identifier']) ? sanitize_text_field(trim($_POST['product_identifier'])) : '';
             if (empty($product_name) || empty($brand_name)) { $validation_error = __( 'لطفاً نام محصول و نام برند را وارد کنید.', 'gemini-ai-writer' ); break; }
            $user_request_prompt_details = "Product Name: {$product_name}\nBrand: {$brand_name}";
            if (!empty($product_keywords_str)) { $user_request_prompt_details .= "\nProduct Keywords/Features: {$product_keywords_str}"; }
            if (!empty($product_site_name)) { $user_request_prompt_details .= "\nTarget Website Name (for context): {$product_site_name}"; }
            $generated_post_title = __( 'پیش‌نویس توضیحات محصول با هوش مصنوعی', 'gemini-ai-writer' ) . ' - ' . $product_name;
            $meta_data_to_save['_gemini_product_name'] = $product_name;
            $meta_data_to_save['_gemini_brand_name'] = $brand_name;
            $meta_data_to_save['_gemini_product_keywords'] = $product_keywords_str;
            $meta_data_to_save['_gemini_product_site_name'] = $product_site_name;
            $meta_data_to_save['_gemini_product_identifier'] = $product_identifier;
            break;

        case 'product-category':
            $prompt_goal_for_user_request = __( 'Generate a complete description for a product category based on the following details.', 'gemini-ai-writer' );
            // $system_instruction is already loaded from 'product-category.txt'
            $keywords_str = isset($_POST['blog_keywords']) ? sanitize_text_field(trim($_POST['blog_keywords'])) : '';
            $site_name = isset($_POST['site_name']) ? sanitize_text_field(trim($_POST['site_name'])) : '';
            $category_mode = isset($_POST['product_category_mode']) ? sanitize_text_field($_POST['product_category_mode']) : 'new';
            $category_name = isset($_POST['product_category_name']) ? sanitize_text_field(trim($_POST['product_category_name'])) : '';
            $category_slug = isset($_POST['product_category_slug']) ? sanitize_title(trim($_POST['product_category_slug'])) : '';
            $category_parent = isset($_POST['product_category_parent']) ? intval($_POST['product_category_parent']) : 0;
            $existing_category = isset($_POST['existing_product_category']) ? intval($_POST['existing_product_category']) : 0;
            if (empty($keywords_str)) { $validation_error = __( 'لطفاً برای این نوع محتوا کلمات کلیدی وارد کنید.', 'gemini-ai-writer' ); break; }
            $user_request_prompt_details = "Product Category Topic (based on keywords): {$keywords_str}";
            if (!empty($site_name)) { $user_request_prompt_details .= "\nTarget Website Name (for context): {$site_name}"; }
            $generated_post_title = __( 'پیش‌نویس دسته‌بندی محصول با هوش مصنوعی', 'gemini-ai-writer' ) . ' - ' . $keywords_str;
            $meta_data_to_save['_gemini_keywords'] = $keywords_str;
            $meta_data_to_save['_gemini_site_name'] = $site_name;
            $meta_data_to_save['_gemini_category_mode'] = $category_mode;
            $meta_data_to_save['_gemini_category_name'] = $category_name;
            $meta_data_to_save['_gemini_category_slug'] = $category_slug;
            $meta_data_to_save['_gemini_category_parent'] = $category_parent;
            $meta_data_to_save['_gemini_existing_category'] = $existing_category;
            break;

        case 'brand-content':
            $prompt_goal_for_user_request = __( 'Generate complete content about the brand based on the following details.', 'gemini-ai-writer' );
            // $system_instruction is already loaded from 'brand-content.txt'
            $brand_content_name = isset($_POST['brand_content_name']) ? sanitize_text_field(trim($_POST['brand_content_name'])) : '';
            $brand_english_name = isset($_POST['brand_english_name']) ? sanitize_text_field(trim($_POST['brand_english_name'])) : '';
            $brand_site_name = isset($_POST['brand_site_name']) ? sanitize_text_field(trim($_POST['brand_site_name'])) : '';
            $brand_mode = isset($_POST['brand_mode']) ? sanitize_text_field($_POST['brand_mode']) : 'new';
            $brand_slug = isset($_POST['brand_slug']) ? sanitize_title(trim($_POST['brand_slug'])) : '';
            $brand_parent = isset($_POST['brand_parent']) ? intval($_POST['brand_parent']) : 0;
            $existing_brand = isset($_POST['existing_brand']) ? intval($_POST['existing_brand']) : 0;
            if (empty($brand_content_name)) { $validation_error = __( 'لطفاً نام برند را وارد کنید.', 'gemini-ai-writer' ); break; }
            $user_request_prompt_details = "Brand Name: {$brand_content_name}";
            if (!empty($brand_english_name)) { $user_request_prompt_details .= "\nBrand English Name: {$brand_english_name}"; }
            if (!empty($brand_site_name)) { $user_request_prompt_details .= "\nTarget Website Name (for context): {$brand_site_name}"; }
            $generated_post_title = __( 'پیش‌نویس محتوای برند با هوش مصنوعی', 'gemini-ai-writer' ) . ' - ' . $brand_content_name;
            $meta_data_to_save['_gemini_brand_content_name'] = $brand_content_name;
            $meta_data_to_save['_gemini_brand_english_name'] = $brand_english_name;
            $meta_data_to_save['_gemini_brand_site_name'] = $brand_site_name;
            $meta_data_to_save['_gemini_brand_mode'] = $brand_mode;
            $meta_data_to_save['_gemini_brand_slug'] = $brand_slug;
            $meta_data_to_save['_gemini_brand_parent'] = $brand_parent;
            $meta_data_to_save['_gemini_existing_brand'] = $existing_brand;
            break;

        case 'single-paragraph':
            $prompt_goal_for_user_request = __( 'Generate a concise single paragraph, or when a heading type is specified, produce that heading followed by a paragraph based on the following details.', 'gemini-ai-writer' );
            // $system_instruction is already loaded from 'single-paragraph.txt'
            $paragraph_type = isset($_POST['paragraph_type']) ? sanitize_text_field(trim($_POST['paragraph_type'])) : '';
            $paragraph_title = isset($_POST['paragraph_title']) ? sanitize_text_field(trim($_POST['paragraph_title'])) : '';
            $paragraph_keywords_str = isset($_POST['paragraph_keywords']) ? sanitize_text_field(trim($_POST['paragraph_keywords'])) : '';
            if (empty($paragraph_title)) { $validation_error = __( 'لطفاً موضوع یا عنوان پاراگراف را وارد کنید.', 'gemini-ai-writer' ); break; }
            $user_request_prompt_details = "Topic/Title for paragraph: {$paragraph_title}";
            if (!empty($paragraph_keywords_str)) { $user_request_prompt_details .= "\nKeywords: {$paragraph_keywords_str}"; }
            if (!empty($paragraph_type)) {
                 $user_request_prompt_details .= "\nExpected output HTML element type: " . $paragraph_type;
                 $meta_data_to_save['_gemini_paragraph_type'] = $paragraph_type;
                 // Optionally refine the prompt goal if a specific type is given
                 $prompt_goal_for_user_request = sprintf(__( 'Generate a single text suitable for an %s HTML element based on the following details.', 'gemini-ai-writer' ), $paragraph_type);
            }
            $generated_post_title = __( 'پیش‌نویس پاراگراف با هوش مصنوعی', 'gemini-ai-writer' ) . ' - ' . $paragraph_title;
            $meta_data_to_save['_gemini_paragraph_title'] = $paragraph_title;
            $meta_data_to_save['_gemini_paragraph_keywords'] = $paragraph_keywords_str;
            break;

        default:
            $validation_error = __( 'نوع محتوای انتخاب‌شده نامعتبر است.', 'gemini-ai-writer' ) ;
            break;
    }

    if (!empty($validation_error)) {
         $response['message'] = $validation_error;
         wp_send_json( $response );
    }

    $user_request_prompt = $prompt_goal_for_user_request . "\n\n" . "Details:\n" . $user_request_prompt_details;

    if (!empty($instructions)) {
        $user_request_prompt .= "\n\n" . __( 'دستورالعمل‌های تکمیلی کاربر:', 'gemini-ai-writer' ) . "\n" . $instructions;
        $meta_data_to_save['_gemini_prompt_instructions'] = sanitize_textarea_field($instructions);
    }

    // Log prompts for debugging (optional)
    // error_log("Gemini System Instruction for {$content_type} from file: " . $system_instruction);
    // error_log("Gemini User Request Prompt for {$content_type}: " . $user_request_prompt);

    // Instead of generating immediately, store a queue item
    $queue_params = [
        'user_id'               => get_current_user_id(),
        'content_type'          => $content_type,
        'system_instruction'    => $system_instruction,
        'user_request_prompt'   => $user_request_prompt,
        'internet_usage_setting'=> $internet_usage_setting,
        'google_model'          => $google_model,
        'generated_post_title'  => $generated_post_title,
        'meta_data_to_save'     => $meta_data_to_save,
    ];

    $process_immediately = isset( $_POST['process_immediately'] ) && '1' === $_POST['process_immediately'];

    $queue_id = gemini_ai_writer_enqueue_item( $queue_params );

    if ( is_wp_error( $queue_id ) || ! $queue_id ) {
        $response['message'] = __( 'صف‌بندی درخواست انجام نشد.', 'gemini-ai-writer' );
    } else {
        if ( $process_immediately ) {
            $result = gemini_ai_writer_generate_content_from_queue( $queue_params );
            gemini_ai_writer_increment_usage_counters();
            update_post_meta( $queue_id, '_result', $result );
            update_post_meta( $queue_id, '_status', $result['success'] ? 'complete' : 'failed' );
            $response = $result;
        } else {
            $response['success'] = true;
            $response['message'] = __( 'درخواست در صف قرار گرفت.', 'gemini-ai-writer' );
        }
    }
    wp_send_json( $response );
}
add_action( 'wp_ajax_gemini_generate_content', 'gemini_ai_writer_ajax_generate_content' );


// NEW: تابع AJAX برای ذخیره تنظیمات استفاده از اینترنت
function gemini_ai_writer_ajax_save_internet_setting() {
    $response = [
        'success' => false,
        'data'    => __( 'خطای ناشناخته.', 'gemini-ai-writer' ),
    ];

    if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( $_POST['nonce'], 'gemini-save-internet-usage-nonce' ) ) {
        $response['data'] = __( 'خطای امنیتی! Nonce نامعتبر است.', 'gemini-ai-writer' );
        wp_send_json( $response );
    }

    if ( ! gemini_ai_writer_user_can() ) {
        $response['data'] = __( 'شما اجازه انجام این عملیات را ندارید.', 'gemini-ai-writer' );
        wp_send_json( $response );
    }

    $internet_usage = isset( $_POST['internet_usage'] ) ? sanitize_text_field( trim( $_POST['internet_usage'] ) ) : 'disabled'; // Default to 'disabled' if not set

    // Validate input to ensure it's one of the expected values
    if ( ! in_array( $internet_usage, ['enabled', 'disabled'] ) ) {
        $response['data'] = __( 'مقدار استفاده از اینترنت نامعتبر است.', 'gemini-ai-writer' );
        wp_send_json( $response );
    }

    $updated = update_option( 'gemini_ai_writer_internet_usage', $internet_usage );

    if ( $updated !== false || get_option( 'gemini_ai_writer_internet_usage' ) === $internet_usage ) {
        $response['success'] = true;
        $response['data']    = __( 'ذخیره شد.', 'gemini-ai-writer' );
    } else {
        $response['data'] = __( 'تنظیمات استفاده از اینترنت ذخیره نشد (ممکن است مقدار همان باشد یا خطای پایگاه داده رخ داده باشد).', 'gemini-ai-writer' );
    }

    wp_send_json( $response );
}
add_action( 'wp_ajax_gemini_save_internet_setting', 'gemini_ai_writer_ajax_save_internet_setting' );

// NEW: AJAX handler for saving generation config parameters
function gemini_ai_writer_ajax_save_generation_config() {
    $response = [
        'success' => false,
        'data'    => __( 'خطای ناشناخته.', 'gemini-ai-writer' ),
    ];

    if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( $_POST['nonce'], 'gemini-save-generation-config-nonce' ) ) {
        $response['data'] = __( 'خطای امنیتی! Nonce نامعتبر است.', 'gemini-ai-writer' );
        wp_send_json( $response );
    }

    if ( ! gemini_ai_writer_user_can() ) {
        $response['data'] = __( 'شما اجازه انجام این عملیات را ندارید.', 'gemini-ai-writer' );
        wp_send_json( $response );
    }

    $temperature = isset( $_POST['temperature'] ) ? floatval( $_POST['temperature'] ) : 0.7;
    $top_k       = isset( $_POST['top_k'] ) ? intval( $_POST['top_k'] ) : 40;
    $top_p       = isset( $_POST['top_p'] ) ? floatval( $_POST['top_p'] ) : 0.95;
    $max_tokens_raw = isset( $_POST['max_tokens'] ) ? sanitize_text_field( $_POST['max_tokens'] ) : '8192';
    if ( 'dynamic' === $max_tokens_raw ) {
        $max_tokens = 'dynamic';
    } else {
        $max_tokens = intval( $max_tokens_raw );
        if ( $max_tokens <= 0 ) {
            $max_tokens = 8192;
        }
    }

    update_option( 'gemini_ai_writer_temperature', $temperature );
    update_option( 'gemini_ai_writer_top_k', $top_k );
    update_option( 'gemini_ai_writer_top_p', $top_p );
    update_option( 'gemini_ai_writer_max_output_tokens', $max_tokens );

    $roles_with_cap = isset( $_POST['roles_with_cap'] ) ? array_map( 'sanitize_key', (array) $_POST['roles_with_cap'] ) : [];
    update_option( 'gemini_ai_writer_roles_with_cap', $roles_with_cap );
    if ( function_exists( 'gemini_ai_writer_sync_role_caps' ) ) {
        gemini_ai_writer_sync_role_caps( $roles_with_cap );
    }

    $response['success'] = true;
    $response['data']    = __( 'ذخیره شد.', 'gemini-ai-writer' );

    wp_send_json( $response );
}
add_action( 'wp_ajax_gemini_save_generation_config', 'gemini_ai_writer_ajax_save_generation_config' );

// NEW: Save all settings in one request
function gemini_ai_writer_ajax_save_all_settings() {
    $response = [
        'success' => false,
        'data'    => __( 'خطای ناشناخته.', 'gemini-ai-writer' ),
    ];

    if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( $_POST['nonce'], 'gemini-save-all-settings-nonce' ) ) {
        $response['data'] = __( 'خطای امنیتی! Nonce نامعتبر است.', 'gemini-ai-writer' );
        wp_send_json( $response );
    }

    if ( ! gemini_ai_writer_user_can() ) {
        $response['data'] = __( 'شما اجازه انجام این عملیات را ندارید.', 'gemini-ai-writer' );
        wp_send_json( $response );
    }

    $ai_provider   = isset( $_POST['ai_provider'] ) ? sanitize_text_field( $_POST['ai_provider'] ) : get_option( 'gemini_ai_writer_ai_provider', 'google' );
    $google_model  = isset( $_POST['google_model'] ) ? sanitize_text_field( $_POST['google_model'] ) : get_option( 'gemini_ai_writer_google_model', 'gemini-2.5-flash' );
    $internet_usage = isset( $_POST['internet_usage'] ) ? sanitize_text_field( $_POST['internet_usage'] ) : get_option( 'gemini_ai_writer_internet_usage', 'enabled' );
    $dns_enabled   = isset( $_POST['dns_enabled'] ) ? sanitize_text_field( $_POST['dns_enabled'] ) : get_option( 'gemini_ai_writer_dns_enabled', 'disabled' );
    $dns_mode      = isset( $_POST['dns_mode'] ) ? sanitize_text_field( $_POST['dns_mode'] ) : get_option( 'gemini_ai_writer_dns_mode', 'servers' );
    $dns_servers   = isset( $_POST['dns_servers'] ) ? sanitize_text_field( $_POST['dns_servers'] ) : get_option( 'gemini_ai_writer_dns_servers', '' );
    $doh_url       = isset( $_POST['doh_url'] ) ? esc_url_raw( $_POST['doh_url'] ) : get_option( 'gemini_ai_writer_doh_url', '' );
    $nslookup_dns  = isset( $_POST['nslookup_dns'] ) ? sanitize_text_field( $_POST['nslookup_dns'] ) : get_option( 'gemini_ai_writer_nslookup_dns', '' );
    $temperature   = isset( $_POST['temperature'] ) ? floatval( $_POST['temperature'] ) : get_option( 'gemini_ai_writer_temperature', 0.7 );
    $top_k         = isset( $_POST['top_k'] ) ? intval( $_POST['top_k'] ) : get_option( 'gemini_ai_writer_top_k', 40 );
    $top_p         = isset( $_POST['top_p'] ) ? floatval( $_POST['top_p'] ) : get_option( 'gemini_ai_writer_top_p', 0.95 );
    $max_tokens_raw = isset( $_POST['max_tokens'] ) ? sanitize_text_field( $_POST['max_tokens'] ) : get_option( 'gemini_ai_writer_max_output_tokens', '8192' );
    $max_tokens    = ( 'dynamic' === $max_tokens_raw ) ? 'dynamic' : intval( $max_tokens_raw );

    $supported_models = [ 'gemini-2.0-flash-lite', 'gemini-2.0-flash', 'gemini-2.5-flash' ];
    if ( ! in_array( $google_model, $supported_models, true ) ) {
        $google_model = 'gemini-2.5-flash';
    }
    if ( ! in_array( $internet_usage, ['enabled', 'disabled'], true ) ) {
        $internet_usage = 'enabled';
    }
    if ( ! in_array( $dns_enabled, [ 'enabled', 'disabled' ], true ) ) {
        $dns_enabled = 'disabled';
    }
    if ( ! in_array( $dns_mode, [ 'servers', 'doh', 'resolve' ], true ) ) {
        $dns_mode = 'servers';
    }

    update_option( 'gemini_ai_writer_ai_provider', $ai_provider );
    update_option( 'gemini_ai_writer_google_model', $google_model );
    update_option( 'gemini_ai_writer_internet_usage', $internet_usage );
    update_option( 'gemini_ai_writer_dns_enabled', $dns_enabled );
    if ( 'enabled' === $dns_enabled ) {
        update_option( 'gemini_ai_writer_dns_mode', $dns_mode );
        if ( 'servers' === $dns_mode ) {
            update_option( 'gemini_ai_writer_dns_servers', $dns_servers );
            update_option( 'gemini_ai_writer_doh_url', '' );
            update_option( 'gemini_ai_writer_nslookup_dns', '' );
        } elseif ( 'doh' === $dns_mode ) {
            update_option( 'gemini_ai_writer_doh_url', $doh_url );
            update_option( 'gemini_ai_writer_dns_servers', '' );
            update_option( 'gemini_ai_writer_nslookup_dns', '' );
        } else { // resolve
            update_option( 'gemini_ai_writer_nslookup_dns', $nslookup_dns );
            update_option( 'gemini_ai_writer_dns_servers', '' );
            update_option( 'gemini_ai_writer_doh_url', '' );
        }
    } else {
        update_option( 'gemini_ai_writer_dns_servers', '' );
        update_option( 'gemini_ai_writer_doh_url', '' );
        update_option( 'gemini_ai_writer_nslookup_dns', '' );
    }
    update_option( 'gemini_ai_writer_temperature', $temperature );
    update_option( 'gemini_ai_writer_top_k', $top_k );
    update_option( 'gemini_ai_writer_top_p', $top_p );
    update_option( 'gemini_ai_writer_max_output_tokens', $max_tokens );

    $response['success'] = true;
    $response['data']    = __( 'تنظیمات ذخیره شد.', 'gemini-ai-writer' );
    wp_send_json( $response );
}
add_action( 'wp_ajax_gemini_save_all_settings', 'gemini_ai_writer_ajax_save_all_settings' );


// (gemini_ai_writer_ajax_save_api_key function remains the same)
function gemini_ai_writer_ajax_save_api_key() {
     $response = [
         'success' => false,
         'data'    => __( 'خطای ناشناخته.', 'gemini-ai-writer' ),
     ];
     if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( $_POST['nonce'], 'gemini-save-api-key-nonce' ) ) {
         $response['data'] = __( 'خطای امنیتی! Nonce نامعتبر است.', 'gemini-ai-writer' );
         wp_send_json( $response );
     }
     if ( ! gemini_ai_writer_user_can() ) {
        $response['data'] = __( 'شما اجازه انجام این عملیات را ندارید.', 'gemini-ai-writer' );
        wp_send_json( $response );
    }
     $api_key = isset( $_POST['api_key'] ) ? sanitize_text_field( trim( $_POST['api_key'] ) ) : '';
     if ( empty( $api_key ) ) {
         $response['data'] = __( 'کلید API نمی‌تواند خالی باشد.', 'gemini-ai-writer' );
         wp_send_json( $response );
     }
    $encrypted_key = gemini_ai_writer_encrypt( $api_key );
    $updated = update_option( 'gemini_ai_writer_api_key', $encrypted_key );
    if ( $updated !== false || get_option( 'gemini_ai_writer_api_key' ) === $encrypted_key ) {
        $response['success'] = true;
        $response['data']    = __( 'کلید API ذخیره شد.', 'gemini-ai-writer' );
    } else {
          $response['data'] = __( 'کلید API ذخیره نشد (ممکن است مقدار تکراری باشد یا خطای پایگاه داده رخ داده باشد).', 'gemini-ai-writer' );
     }
     wp_send_json( $response );
}
add_action( 'wp_ajax_gemini_save_api_key', 'gemini_ai_writer_ajax_save_api_key' );

function gemini_ai_writer_ajax_test_api_key() {
    $response = [
        'success' => false,
        'data'    => __( 'خطای ناشناخته.', 'gemini-ai-writer' ),
    ];

    if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( $_POST['nonce'], 'gemini-test-api-key-nonce' ) ) {
        $response['data'] = __( 'خطای امنیتی! Nonce نامعتبر است.', 'gemini-ai-writer' );
        wp_send_json( $response );
    }
    if ( ! gemini_ai_writer_user_can() ) {
        $response['data'] = __( 'شما اجازه انجام این عملیات را ندارید.', 'gemini-ai-writer' );
        wp_send_json( $response );
    }

    $api_key = isset( $_POST['api_key'] ) ? sanitize_text_field( trim( $_POST['api_key'] ) ) : '';
    if ( empty( $api_key ) ) {
        $response['data'] = __( 'کلید API نمی‌تواند خالی باشد.', 'gemini-ai-writer' );
        wp_send_json( $response );
    }

    $result = gemini_ai_writer_test_api_key( $api_key );
    if ( is_wp_error( $result ) ) {
        $response['data'] = $result->get_error_message();
        wp_send_json( $response );
    }

    $response['success'] = true;
    $response['data']    = __( 'کلید معتبر است.', 'gemini-ai-writer' );
    wp_send_json( $response );
}
add_action( 'wp_ajax_gemini_test_api_key', 'gemini_ai_writer_ajax_test_api_key' );

function gemini_ai_writer_ajax_test_dns() {
    $response = [
        'success' => false,
        'data'    => __( 'خطای ناشناخته.', 'gemini-ai-writer' ),
    ];

    if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( $_POST['nonce'], 'gemini-test-dns-nonce' ) ) {
        $response['data'] = __( 'خطای امنیتی! Nonce نامعتبر است.', 'gemini-ai-writer' );
        wp_send_json( $response );
    }
    if ( ! gemini_ai_writer_user_can() ) {
        $response['data'] = __( 'شما اجازه انجام این عملیات را ندارید.', 'gemini-ai-writer' );
        wp_send_json( $response );
    }

    $mode  = isset( $_POST['mode'] ) ? sanitize_text_field( $_POST['mode'] ) : 'servers';
    $check = gemini_ai_writer_dns_requirements_met( $mode );
    if ( is_wp_error( $check ) ) {
        $response['data'] = $check->get_error_message();
        wp_send_json( $response );
    }

    $hook = null;
    if ( 'servers' === $mode ) {
        $dns1 = isset( $_POST['dns1'] ) ? sanitize_text_field( $_POST['dns1'] ) : '';
        $dns2 = isset( $_POST['dns2'] ) ? sanitize_text_field( $_POST['dns2'] ) : '';
        $servers = trim( $dns1 . ',' . $dns2, ',' );
        if ( empty( $servers ) ) {
            $response['data'] = __( 'مقدار DNS نامعتبر است.', 'gemini-ai-writer' );
            wp_send_json( $response );
        }
        $hook = function ( $handle ) use ( $servers ) {
            curl_setopt( $handle, CURLOPT_DNS_SERVERS, $servers );
        };
    } elseif ( 'doh' === $mode ) {
        $doh_url = isset( $_POST['doh_url'] ) ? esc_url_raw( $_POST['doh_url'] ) : '';
        if ( empty( $doh_url ) ) {
            $response['data'] = __( 'آدرس DoH نامعتبر است.', 'gemini-ai-writer' );
            wp_send_json( $response );
        }
        $hook = function ( $handle ) use ( $doh_url ) {
            if ( defined( 'CURLOPT_DOH_URL' ) ) {
                curl_setopt( $handle, CURLOPT_DOH_URL, $doh_url );
            }
        };
    } elseif ( 'resolve' === $mode ) {
        $ns_server = isset( $_POST['ns_server'] ) ? sanitize_text_field( $_POST['ns_server'] ) : '';
        if ( empty( $ns_server ) ) {
            $response['data'] = __( 'مقدار DNS نامعتبر است.', 'gemini-ai-writer' );
            wp_send_json( $response );
        }
        $hook = function ( $handle, $args, $url ) use ( $ns_server ) {
            $host   = parse_url( $url, PHP_URL_HOST );
            $scheme = parse_url( $url, PHP_URL_SCHEME );
            $port   = ( 'https' === $scheme ) ? 443 : 80;
            $cmd    = 'nslookup ' . escapeshellarg( $host ) . ' ' . escapeshellarg( $ns_server );
            @exec( $cmd, $out, $ret );
            if ( 0 === $ret ) {
                $ip = '';
                foreach ( $out as $line ) {
                    if ( preg_match( '/^Address:\s*([0-9a-fA-F\.:]+)/', trim( $line ), $m ) ) {
                        $ip = $m[1];
                        break;
                    }
                }
                if ( $ip && defined( 'CURLOPT_RESOLVE' ) ) {
                    curl_setopt( $handle, CURLOPT_RESOLVE, [ "$host:$port:$ip" ] );
                    curl_setopt( $handle, CURLOPT_HTTPHEADER, [ 'Host: ' . $host ] );
                }
            }
        };
    }
    if ( $hook ) {
        add_action( 'http_api_curl', $hook, 10, 3 );
    }
    $result = wp_remote_get( 'https://generativelanguage.googleapis.com' );
    if ( $hook ) {
        remove_action( 'http_api_curl', $hook, 10 );
    }

    if ( is_wp_error( $result ) ) {
        $response['data'] = $result->get_error_message();
        wp_send_json( $response );
    }

    $response['success'] = true;
    $response['data']    = __( 'ارتباط برقرار شد.', 'gemini-ai-writer' );
    wp_send_json( $response );
}
add_action( 'wp_ajax_gemini_test_dns', 'gemini_ai_writer_ajax_test_dns' );

/**
 * AJAX handler to generate or rewrite product content.
 */
function gemini_ai_writer_ajax_generate_product_content() {
    $response = [
        'success'   => false,
        'message'   => __( 'خطای ناشناخته.', 'gemini-ai-writer' ),
        'edit_link' => '',
    ];

    if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( $_POST['nonce'], 'gemini_generate_product_content' ) ) {
        $response['message'] = __( 'خطای امنیتی! Nonce نامعتبر است.', 'gemini-ai-writer' );
        wp_send_json( $response );
    }

    if ( ! gemini_ai_writer_user_can() ) {
        $response['message'] = __( 'شما اجازه انجام این عملیات را ندارید.', 'gemini-ai-writer' );
        wp_send_json( $response );
    }

    if ( ! class_exists( 'WooCommerce' ) ) {
        $response['message'] = __( 'برای این عملیات نیاز به ووکامرس است.', 'gemini-ai-writer' );
        wp_send_json( $response );
    }

    $product_id = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
    $mode       = isset( $_POST['mode'] ) ? sanitize_text_field( $_POST['mode'] ) : 'new';

    if ( ! $product_id ) {
        $response['message'] = __( 'شناسه محصول نامعتبر است.', 'gemini-ai-writer' );
        wp_send_json( $response );
    }

    $product = wc_get_product( $product_id );
    if ( ! $product ) {
        $response['message'] = __( 'محصول پیدا نشد.', 'gemini-ai-writer' );
        wp_send_json( $response );
    }

    $encrypted_api_key = get_option( 'gemini_ai_writer_api_key', '' );
    $api_key = $encrypted_api_key ? gemini_ai_writer_decrypt( $encrypted_api_key ) : '';
    if ( empty( $api_key ) ) {
        $response['message'] = __( 'لطفاً ابتدا کلید API خود را ذخیره کنید.', 'gemini-ai-writer' );
        wp_send_json( $response );
    }

    $google_model = isset( $_POST['gemini_google_model'] ) ? sanitize_text_field( trim( $_POST['gemini_google_model'] ) ) : 'gemini-2.5-flash';
    $supported_models = [ 'gemini-2.0-flash-lite', 'gemini-2.0-flash', 'gemini-2.5-flash' ];
    if ( ! in_array( $google_model, $supported_models, true ) ) {
        $google_model = 'gemini-2.5-flash';
    }

    $internet_usage_setting = isset( $_POST['gemini_internet_usage'] ) ? sanitize_text_field( trim( $_POST['gemini_internet_usage'] ) ) : get_option( 'gemini_ai_writer_internet_usage', 'enabled' );
    if ( ! in_array( $internet_usage_setting, ['enabled', 'disabled'], true ) ) {
        $internet_usage_setting = 'enabled';
    }

    $product_name        = get_post_meta( $product_id, '_gemini_product_name', true );
    $brand_name          = get_post_meta( $product_id, '_gemini_brand_name', true );
    $product_keywords    = get_post_meta( $product_id, '_gemini_product_keywords', true );
    $product_site_name   = get_post_meta( $product_id, '_gemini_product_site_name', true );
    $product_identifier  = $product->get_sku();

    if ( empty( $product_name ) ) {
        $product_name = $product->get_name();
    }

    if ( empty( $product_site_name ) ) {
        $product_site_name = get_bloginfo( 'name' );
    }

    $meta_data_to_save = [
        '_gemini_product_name'       => $product_name,
        '_gemini_brand_name'        => $brand_name,
        '_gemini_product_keywords'  => $product_keywords,
        '_gemini_product_site_name' => $product_site_name,
        '_gemini_product_identifier' => $product_identifier,
    ];

    $system_instruction = gemini_ai_writer_get_system_instruction( 'product' );
    if ( empty( $system_instruction ) ) {
        $response['message'] = __( 'دستورالعمل محصول موجود نیست یا خالی است.', 'gemini-ai-writer' );
        wp_send_json( $response );
    }

    if ( 'rewrite' === $mode ) {
        $prompt_goal_for_user_request = __( 'Rewrite the following product description based on the provided details.', 'gemini-ai-writer' );
        $existing_description        = strip_tags( $product->get_description() );
    } else {
        $prompt_goal_for_user_request = __( 'Generate a complete and compelling product description based on the following details.', 'gemini-ai-writer' );
        $existing_description        = '';
    }

    $user_request_prompt_details = "Product Name: {$product_name}";
    if ( ! empty( $brand_name ) ) {
        $user_request_prompt_details .= "\nBrand: {$brand_name}";
    }
    if ( ! empty( $product_keywords ) ) {
        $user_request_prompt_details .= "\nProduct Keywords/Features: {$product_keywords}";
    }
    if ( ! empty( $product_site_name ) ) {
        $user_request_prompt_details .= "\nTarget Website Name (for context): {$product_site_name}";
    }
    if ( ! empty( $existing_description ) ) {
        $user_request_prompt_details .= "\nExisting Description: {$existing_description}";
    }

    $user_request_prompt = $prompt_goal_for_user_request . "\n\n" . "Details:\n" . $user_request_prompt_details;

    $markdown_content_from_api = gemini_ai_writer_call_api( $api_key, $system_instruction, $user_request_prompt, $internet_usage_setting, $google_model );

    if ( is_wp_error( $markdown_content_from_api ) ) {
        $response['message'] = $markdown_content_from_api->get_error_message();
        $error_data = $markdown_content_from_api->get_error_data();
        if ( is_array( $error_data ) && isset( $error_data['debug_response_body'] ) ) {
            error_log( 'Gemini API Error - Full Response Body: ' . $error_data['debug_response_body'] );
        }
        wp_send_json( $response );
    }

    $html_content = $markdown_content_from_api;
    if ( class_exists( 'Parsedown' ) ) {
        $Parsedown    = new Parsedown();
        $html_content = $Parsedown->text( $markdown_content_from_api );
    } else {
        error_log( __( 'Warning: Parsedown library not found. Markdown to HTML conversion skipped.', 'gemini-ai-writer' ) );
    }
    // Sanitize generated HTML before updating the product
    $html_content = wp_kses_post( $html_content );

    $post_update = [
        'ID'           => $product_id,
        'post_content' => $html_content,
    ];

    $post_id = wp_update_post( $post_update, true );

    if ( is_wp_error( $post_id ) ) {
        $response['message'] = __( 'خطا در ذخیره محتوای تولید شده: ', 'gemini-ai-writer' ) . $post_id->get_error_message();
        wp_send_json( $response );
    }

    update_post_meta( $product_id, '_generated_by_gemini', true );
    update_post_meta( $product_id, '_gemini_content_type', 'product' );
    foreach ( $meta_data_to_save as $meta_key => $meta_value ) {
        if ( ! empty( $meta_value ) ) {
            update_post_meta( $product_id, $meta_key, $meta_value );
        }
    }

    $response['success']   = true;
    $response['message']   = __( 'محتوا با موفقیت تولید و ذخیره شد.', 'gemini-ai-writer' );
    $response['edit_link'] = get_edit_post_link( $product_id, 'raw' );

    wp_send_json( $response );
}
add_action( 'wp_ajax_gemini_generate_product_content', 'gemini_ai_writer_ajax_generate_product_content' );

/**
 * Save instruction text for a given slug.
 */
function gemini_ai_writer_save_instructions() {
    if ( ! gemini_ai_writer_user_can() ) {
        wp_die( __( 'شما اجازه انجام این عملیات را ندارید.', 'gemini-ai-writer' ) );
    }

    check_admin_referer( 'gemini_save_instructions', 'gemini_save_instructions_nonce' );

    $slug = isset( $_POST['instruction_slug'] ) ? sanitize_key( $_POST['instruction_slug'] ) : '';
    $text = isset( $_POST['instruction_text'] ) ? sanitize_textarea_field( wp_unslash( $_POST['instruction_text'] ) ) : '';

    if ( '' === $slug ) {
        wp_redirect( admin_url( 'admin.php?page=gemini-ai-writer-instructions' ) );
        exit;
    }

    $option_name = 'gemini_ai_writer_instruction_' . $slug;
    if ( '' === trim( $text ) ) {
        delete_option( $option_name );
    } else {
        update_option( $option_name, $text );
    }
    delete_transient( 'gemini_instruction_' . $slug );

    wp_redirect( admin_url( 'admin.php?page=gemini-ai-writer-instructions&tab=' . $slug . '&updated=1' ) );
    exit;
}
add_action( 'admin_post_gemini_save_instructions', 'gemini_ai_writer_save_instructions' );

/**
 * AJAX handler to fetch an instruction text by slug.
 */
function gemini_ai_writer_ajax_fetch_instruction() {
    $response = [
        'success' => false,
        'data'    => '',
        'message' => __( 'خطای ناشناخته.', 'gemini-ai-writer' ),
    ];

    if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( $_POST['nonce'], 'gemini_fetch_instruction' ) ) {
        $response['message'] = __( 'خطای امنیتی! Nonce نامعتبر است.', 'gemini-ai-writer' );
        wp_send_json( $response );
    }

    if ( ! gemini_ai_writer_user_can() ) {
        $response['message'] = __( 'شما اجازه انجام این عملیات را ندارید.', 'gemini-ai-writer' );
        wp_send_json( $response );
    }

    $slug = isset( $_POST['slug'] ) ? sanitize_key( $_POST['slug'] ) : '';
    if ( '' === $slug ) {
        $response['message'] = __( 'نامک دستورالعمل نامعتبر است.', 'gemini-ai-writer' );
        wp_send_json( $response );
    }

    $instruction = gemini_ai_writer_get_system_instruction( $slug );
    if ( '' === $instruction ) {
        $response['message'] = __( 'دستورالعمل پیدا نشد.', 'gemini-ai-writer' );
        wp_send_json( $response );
    }

    $response['success'] = true;
    $response['data']    = $instruction;
    wp_send_json( $response );
}
add_action( 'wp_ajax_gemini_fetch_instruction', 'gemini_ai_writer_ajax_fetch_instruction' );

/**
 * Reset a custom instruction back to the bundled default.
 */
function gemini_ai_writer_reset_instruction() {
    if ( ! gemini_ai_writer_user_can() ) {
        wp_die( __( 'شما اجازه انجام این عملیات را ندارید.', 'gemini-ai-writer' ) );
    }

    check_admin_referer( 'gemini_reset_instruction', 'gemini_reset_instruction_nonce' );

    $slug = isset( $_POST['instruction_slug'] ) ? sanitize_key( $_POST['instruction_slug'] ) : '';
    if ( '' === $slug ) {
        wp_redirect( admin_url( 'admin.php?page=gemini-ai-writer-instructions' ) );
        exit;
    }

    $option_name = 'gemini_ai_writer_instruction_' . $slug;
    delete_option( $option_name );
    delete_transient( 'gemini_instruction_' . $slug );

    wp_redirect( admin_url( 'admin.php?page=gemini-ai-writer-instructions&tab=' . $slug . '&reset=1' ) );
    exit;
}
add_action( 'admin_post_gemini_reset_instruction', 'gemini_ai_writer_reset_instruction' );

/**
 * AJAX handler to rewrite a blog post directly.
 */
function gemini_ai_writer_ajax_rewrite_blog_post() {
    $response = [
        'success'   => false,
        'message'   => __( 'خطای ناشناخته.', 'gemini-ai-writer' ),
        'edit_link' => '',
    ];

    if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( $_POST['nonce'], 'gemini_generate_action' ) ) {
        $response['message'] = __( 'خطای امنیتی! Nonce نامعتبر است.', 'gemini-ai-writer' );
        wp_send_json( $response );
    }

    if ( ! gemini_ai_writer_user_can() ) {
        $response['message'] = __( 'شما اجازه انجام این عملیات را ندارید.', 'gemini-ai-writer' );
        wp_send_json( $response );
    }

    $post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
    if ( ! $post_id ) {
        $response['message'] = __( 'شناسه نوشته نامعتبر است.', 'gemini-ai-writer' );
        wp_send_json( $response );
    }

    $post = get_post( $post_id );
    if ( ! $post || 'post' !== $post->post_type ) {
        $response['message'] = __( 'نوشته پیدا نشد.', 'gemini-ai-writer' );
        wp_send_json( $response );
    }

    $encrypted_api_key = get_option( 'gemini_ai_writer_api_key', '' );
    $api_key = $encrypted_api_key ? gemini_ai_writer_decrypt( $encrypted_api_key ) : '';
    if ( empty( $api_key ) ) {
        $response['message'] = __( 'لطفاً ابتدا کلید API خود را ذخیره کنید.', 'gemini-ai-writer' );
        wp_send_json( $response );
    }

    $google_model = isset( $_POST['gemini_google_model'] ) ? sanitize_text_field( trim( $_POST['gemini_google_model'] ) ) : 'gemini-2.5-flash';
    $supported_models = [ 'gemini-2.0-flash-lite', 'gemini-2.0-flash', 'gemini-2.5-flash' ];
    if ( ! in_array( $google_model, $supported_models, true ) ) {
        $google_model = 'gemini-2.5-flash';
    }

    $internet_usage_setting = isset( $_POST['gemini_internet_usage'] ) ? sanitize_text_field( trim( $_POST['gemini_internet_usage'] ) ) : get_option( 'gemini_ai_writer_internet_usage', 'enabled' );
    if ( ! in_array( $internet_usage_setting, [ 'enabled', 'disabled' ], true ) ) {
        $internet_usage_setting = 'enabled';
    }

    $system_instruction = gemini_ai_writer_get_system_instruction( 'blog-post' );
    if ( empty( $system_instruction ) ) {
        $response['message'] = __( 'دستورالعمل نوشته موجود نیست یا خالی است.', 'gemini-ai-writer' );
        wp_send_json( $response );
    }

    $existing_content = strip_tags( $post->post_content );
    $prompt_goal_for_user_request = __( 'Rewrite the following blog post based on the provided details.', 'gemini-ai-writer' );
    $user_request_prompt_details = "Title: {$post->post_title}\nExisting Content: {$existing_content}";
    $user_request_prompt = $prompt_goal_for_user_request . "\n\n" . "Details:\n" . $user_request_prompt_details;

    $markdown = gemini_ai_writer_call_api( $api_key, $system_instruction, $user_request_prompt, $internet_usage_setting, $google_model );
    if ( is_wp_error( $markdown ) ) {
        $response['message'] = $markdown->get_error_message();
        $error_data = $markdown->get_error_data();
        if ( is_array( $error_data ) && isset( $error_data['debug_response_body'] ) ) {
            error_log( 'Gemini API Error - Full Response Body: ' . $error_data['debug_response_body'] );
        }
        wp_send_json( $response );
    }

    $html_content = $markdown;
    if ( class_exists( 'Parsedown' ) ) {
        $Parsedown = new Parsedown();
        $html_content = $Parsedown->text( $markdown );
    } else {
        error_log( __( 'Warning: Parsedown library not found. Markdown to HTML conversion skipped.', 'gemini-ai-writer' ) );
    }
    $html_content = wp_kses_post( $html_content );

    $post_update = [
        'ID'           => $post_id,
        'post_content' => $html_content,
    ];
    $result_id = wp_update_post( $post_update, true );
    if ( is_wp_error( $result_id ) ) {
        $response['message'] = __( 'خطا در ذخیره محتوای تولید شده: ', 'gemini-ai-writer' ) . $result_id->get_error_message();
        wp_send_json( $response );
    }

    update_post_meta( $post_id, '_generated_by_gemini', true );
    update_post_meta( $post_id, '_gemini_content_type', 'blog-post' );

    $response['success']   = true;
    $response['message']   = __( 'محتوا با موفقیت بازنویسی شد.', 'gemini-ai-writer' );
    $response['edit_link'] = get_edit_post_link( $post_id, 'raw' );

    wp_send_json( $response );
}
add_action( 'wp_ajax_gemini_rewrite_blog_post', 'gemini_ai_writer_ajax_rewrite_blog_post' );

/**
 * AJAX handler to fetch focus keywords from active SEO plugin.
 */
function gemini_ai_writer_ajax_get_focus_keywords() {
    $response = [
        'success' => false,
        'data'    => '',
    ];

    if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( $_POST['nonce'], 'gemini_get_focus_keywords' ) ) {
        wp_send_json( $response );
    }

    if ( ! gemini_ai_writer_user_can() ) {
        wp_send_json( $response );
    }

    $post_id = isset( $_POST['post_id'] ) ? intval( $_POST['post_id'] ) : 0;
    if ( $post_id <= 0 ) {
        wp_send_json( $response );
    }

    $keywords = '';
    if ( class_exists( 'WPSEO_Meta' ) ) {
        $keywords = WPSEO_Meta::get_value( 'focuskw', $post_id );
    } elseif ( defined( 'RANK_MATH_VERSION' ) || class_exists( 'RankMath' ) || function_exists( 'rank_math' ) ) {
        $keywords = get_post_meta( $post_id, 'rank_math_focus_keyword', true );
    }

    $response['success'] = true;
    $response['data']    = [ 'keywords' => $keywords ];
    wp_send_json( $response );
}
add_action( 'wp_ajax_gemini_get_focus_keywords', 'gemini_ai_writer_ajax_get_focus_keywords' );

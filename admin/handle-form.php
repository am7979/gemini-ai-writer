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
         if ( is_admin() && current_user_can( 'manage_options' ) ) {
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
    $file_path = GEMINI_AI_WRITER_PATH . 'includes/system-instructions/' . sanitize_key( $content_type_slug ) . '.txt';
    if ( file_exists( $file_path ) ) {
        $instruction = file_get_contents( $file_path );
        return $instruction ? trim( $instruction ) : '';
    }
    error_log( 'MohtavaKav: System instruction file not found for ' . $content_type_slug . ' at ' . $file_path );
    return ''; // Return empty or a default fallback if file not found
}
/**
 * Strip <pre><code> wrappers from generated HTML, decoding entities.
 *
 * @param string $html HTML possibly wrapped in code tags.
 * @return string Clean HTML without code fences.
 */
function gemini_ai_writer_strip_code_wrapper( $html ) {
    $trimmed = trim( $html );
    if ( preg_match( "#^<pre><code[^>]*>(.*)</code></pre>$#s", $trimmed, $m ) ) {
        $html = html_entity_decode( $m[1], ENT_QUOTES | ENT_HTML5, "UTF-8" );
    }
    return $html;
}



function gemini_ai_writer_ajax_generate_content() {
    $response = [
        'success' => false,
        'message' => __( 'Unknown error during processing.', 'gemini-ai-writer' ),
        'edit_link' => '',
    ];

    if ( ! isset( $_POST['gemini_generate_nonce'] ) || ! wp_verify_nonce( $_POST['gemini_generate_nonce'], 'gemini_generate_action' ) ) {
        $response['message'] = __( 'Security error! Invalid Nonce.', 'gemini-ai-writer' );
        wp_send_json( $response );
    }
    if ( ! current_user_can( 'manage_options' ) ) {
        $response['message'] = __( 'You do not have permission to perform this action.', 'gemini-ai-writer' );
        wp_send_json( $response );
    }

    $encrypted_api_key = get_option( 'gemini_ai_writer_api_key', '' );
    $api_key = $encrypted_api_key ? gemini_ai_writer_decrypt( $encrypted_api_key ) : '';
    $instructions = isset( $_POST['prompt_instructions'] ) ? sanitize_textarea_field( trim( $_POST['prompt_instructions'] ) ) : '';
    $content_type = isset( $_POST['gemini_content_type'] ) ? sanitize_text_field( trim( $_POST['gemini_content_type'] ) ) : '';
    $ai_provider = isset( $_POST['gemini_ai_provider'] ) ? sanitize_text_field( trim( $_POST['gemini_ai_provider'] ) ) : 'google';
    $google_model = isset( $_POST['gemini_google_model'] ) ? sanitize_text_field( trim( $_POST['gemini_google_model'] ) ) : 'gemini-2.0-flash';

    // Supported Google models
    $supported_models = [
        'gemini-2.5-flash-preview-05-20',
        'gemini-2.5-pro-preview-03-25',
        'gemini-2.0-flash',
    ];

    if ( ! in_array( $google_model, $supported_models, true ) ) {
        $google_model = 'gemini-2.0-flash';
        if ( is_admin() && current_user_can( 'manage_options' ) ) {
            add_action( 'admin_notices', function() {
                echo '<div class="notice notice-warning"><p>';
                echo __( 'Unsupported model selected. Defaulting to Gemini 2.0 Flash.', 'gemini-ai-writer' );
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
         $response['message'] = __( 'Please save your Gemini API Key first.', 'gemini-ai-writer' ) ;
         wp_send_json( $response );
    }
    if ( empty( $content_type ) ) {
         $response['message'] = __( 'Please select a content type.', 'gemini-ai-writer' ) ;
         wp_send_json( $response );
    }

    if ( $ai_provider !== 'google' ) {
         $response['message'] = __( 'Unsupported AI provider selected.', 'gemini-ai-writer' );
         wp_send_json( $response );
    }

    $user_request_prompt_details = '';
    $generated_post_title = '';
    $system_instruction = ''; // Will be loaded from file
    $validation_error = '';
    $meta_data_to_save = [];
    $prompt_goal_for_user_request = '';

    // Load system instruction from file based on content_type
    // The content_type value (e.g., 'blog-post') will be used as the filename slug.
    $system_instruction = gemini_ai_writer_get_system_instruction_from_file( $content_type );

    if ( empty( $system_instruction ) ) {
        // Fallback or error if system instruction file is missing or empty
        $response['message'] = sprintf( __( 'System instruction for content type "%s" is missing or empty. Please check the instruction files.', 'gemini-ai-writer' ), $content_type );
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

            if (empty($keywords_str)) { $validation_error = __( 'Please provide keywords for this content type.', 'gemini-ai-writer' ); break; }

            $user_request_prompt_details = "Keywords: {$keywords_str}";
            if (!empty($suggested_title)) { $user_request_prompt_details .= "\nSuggested Title: {$suggested_title}"; }
            if (!empty($site_name)) { $user_request_prompt_details .= "\nTarget Website Name (for context): {$site_name}"; }

            $generated_post_title = !empty($suggested_title) ? $suggested_title : __( 'AI Blog Post Draft', 'gemini-ai-writer' ) . ' - ' . $keywords_str;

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
            if (empty($keywords_str)) { $validation_error = __( 'Please provide keywords for this content type.', 'gemini-ai-writer' ); break; }
            $user_request_prompt_details = "Category Topic (based on keywords): {$keywords_str}";
            if (!empty($site_name)) { $user_request_prompt_details .= "\nTarget Website Name (for context): {$site_name}"; }
            $generated_post_title = __( 'AI Blog Category Draft', 'gemini-ai-writer' ) . ' - ' . $keywords_str;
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
             if (empty($product_name) || empty($brand_name)) { $validation_error = __( 'Please provide product name and brand.', 'gemini-ai-writer' ); break; }
            $user_request_prompt_details = "Product Name: {$product_name}\nBrand: {$brand_name}";
            if (!empty($product_keywords_str)) { $user_request_prompt_details .= "\nProduct Keywords/Features: {$product_keywords_str}"; }
            if (!empty($product_site_name)) { $user_request_prompt_details .= "\nTarget Website Name (for context): {$product_site_name}"; }
            $generated_post_title = __( 'AI Product Description Draft', 'gemini-ai-writer' ) . ' - ' . $product_name;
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
            if (empty($keywords_str)) { $validation_error = __( 'Please provide keywords for this content type.', 'gemini-ai-writer' ); break; }
            $user_request_prompt_details = "Product Category Topic (based on keywords): {$keywords_str}";
            if (!empty($site_name)) { $user_request_prompt_details .= "\nTarget Website Name (for context): {$site_name}"; }
            $generated_post_title = __( 'AI Product Category Draft', 'gemini-ai-writer' ) . ' - ' . $keywords_str;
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
            if (empty($brand_content_name)) { $validation_error = __( 'Please provide the brand name.', 'gemini-ai-writer' ); break; }
            $user_request_prompt_details = "Brand Name: {$brand_content_name}";
            if (!empty($brand_english_name)) { $user_request_prompt_details .= "\nBrand English Name: {$brand_english_name}"; }
            if (!empty($brand_site_name)) { $user_request_prompt_details .= "\nTarget Website Name (for context): {$brand_site_name}"; }
            $generated_post_title = __( 'AI Brand Content Draft', 'gemini-ai-writer' ) . ' - ' . $brand_content_name;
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
            if (empty($paragraph_title)) { $validation_error = __( 'Please provide the topic/title for the paragraph.', 'gemini-ai-writer' ); break; }
            $user_request_prompt_details = "Topic/Title for paragraph: {$paragraph_title}";
            if (!empty($paragraph_keywords_str)) { $user_request_prompt_details .= "\nKeywords: {$paragraph_keywords_str}"; }
            if (!empty($paragraph_type)) {
                 $user_request_prompt_details .= "\nExpected output HTML element type: " . $paragraph_type;
                 $meta_data_to_save['_gemini_paragraph_type'] = $paragraph_type;
                 // Optionally refine the prompt goal if a specific type is given
                 $prompt_goal_for_user_request = sprintf(__( 'Generate a single text suitable for an %s HTML element based on the following details.', 'gemini-ai-writer' ), $paragraph_type);
            }
            $generated_post_title = __( 'AI Paragraph Draft', 'gemini-ai-writer' ) . ' - ' . $paragraph_title;
            $meta_data_to_save['_gemini_paragraph_title'] = $paragraph_title;
            $meta_data_to_save['_gemini_paragraph_keywords'] = $paragraph_keywords_str;
            break;

        default:
            $validation_error = __( 'Invalid content type selected.', 'gemini-ai-writer' ) ;
            break;
    }

    if (!empty($validation_error)) {
         $response['message'] = $validation_error;
         wp_send_json( $response );
    }

    $user_request_prompt = $prompt_goal_for_user_request . "\n\n" . "Details:\n" . $user_request_prompt_details;

    if (!empty($instructions)) {
        $user_request_prompt .= "\n\n" . __( 'Additional User Instructions:', 'gemini-ai-writer' ) . "\n" . $instructions;
        $meta_data_to_save['_gemini_prompt_instructions'] = sanitize_textarea_field($instructions);
    }

    // Log prompts for debugging (optional)
    // error_log("Gemini System Instruction for {$content_type} from file: " . $system_instruction);
    // error_log("Gemini User Request Prompt for {$content_type}: " . $user_request_prompt);

    // NEW: پاس دادن internet_usage_setting و مدل انتخابی به تابع API
    $markdown_content_from_api = gemini_ai_writer_call_api( $api_key, $system_instruction, $user_request_prompt, $internet_usage_setting, $google_model );

    // ... (rest of the function: wp_insert_post, etc. remains the same as your last version)

    if ( is_wp_error( $markdown_content_from_api ) ) {
        $response['message'] = $markdown_content_from_api->get_error_message();
        // Log the detailed error from API if available
        $error_data = $markdown_content_from_api->get_error_data();
        if (is_string($error_data)) {
            error_log('Gemini API Error Data: ' . $error_data);
        } elseif (is_array($error_data) && isset($error_data['debug_response_body'])) {
            error_log('Gemini API Error - Full Response Body: ' . $error_data['debug_response_body']);
        }
        wp_send_json( $response );
    } else {
        $html_content = $markdown_content_from_api;
        if ( class_exists( 'Parsedown' ) ) {
            $Parsedown = new Parsedown();
            $html_content = $Parsedown->text( $markdown_content_from_api );
            $html_content = gemini_ai_writer_strip_code_wrapper( $html_content );
        } else {
            error_log(__( 'Warning: Parsedown library not found. Markdown to HTML conversion skipped.', 'gemini-ai-writer' ));
        }
        // Sanitize generated HTML before saving
        $html_content = wp_kses_post( $html_content );

        if ( $content_type === 'single-paragraph' ) {
            $response['success'] = true;
            $response['message'] = __( 'Paragraph generated successfully.', 'gemini-ai-writer' );
            $response['content_html'] = $html_content;
            wp_send_json( $response );
        }

        if ( $content_type === 'blog-category' ) {
            if ( $category_mode === 'existing' && $existing_category > 0 ) {
                $term_result = wp_update_term( $existing_category, 'category', [ 'description' => $html_content ] );
                if ( is_wp_error( $term_result ) ) {
                    $response['message'] = __( 'Error updating category: ', 'gemini-ai-writer' ) . $term_result->get_error_message();
                    wp_send_json( $response );
                } else {
                    $response['success'] = true;
                    $response['message'] = __( 'Category updated successfully.', 'gemini-ai-writer' );
                    $response['edit_link'] = get_edit_term_link( $existing_category, 'category', '' );
                    wp_send_json( $response );
                }
            } else {
                $args = [
                    'cat_name' => $category_name,
                    'category_description' => $html_content,
                    'category_nicename' => $category_slug,
                    'category_parent' => $category_parent,
                ];
                $cat_id = wp_insert_category( $args );
                if ( is_wp_error( $cat_id ) || empty( $cat_id ) ) {
                    $message = is_wp_error( $cat_id ) ? $cat_id->get_error_message() : __( 'Unknown error creating category.', 'gemini-ai-writer' );
                    $response['message'] = __( 'Error creating category: ', 'gemini-ai-writer' ) . $message;
                    wp_send_json( $response );
                } else {
                    $response['success'] = true;
                    $response['message'] = __( 'Category created successfully.', 'gemini-ai-writer' );
                    $response['edit_link'] = get_edit_term_link( $cat_id, 'category', '' );
                    wp_send_json( $response );
                }
            }
        } elseif ( $content_type === 'product-category' && taxonomy_exists( 'product_cat' ) ) {
            if ( $category_mode === 'existing' && $existing_category > 0 ) {
                $term_result = wp_update_term( $existing_category, 'product_cat', [ 'description' => $html_content ] );
                if ( is_wp_error( $term_result ) ) {
                    $response['message'] = __( 'Error updating category: ', 'gemini-ai-writer' ) . $term_result->get_error_message();
                    wp_send_json( $response );
                } else {
                    $response['success'] = true;
                    $response['message'] = __( 'Category updated successfully.', 'gemini-ai-writer' );
                    $response['edit_link'] = get_edit_term_link( $existing_category, 'product_cat', '' );
                    wp_send_json( $response );
                }
            } else {
                $args = [
                    'slug'        => $category_slug,
                    'parent'      => $category_parent,
                    'description' => $html_content,
                ];
                $term = wp_insert_term( $category_name, 'product_cat', $args );
                if ( is_wp_error( $term ) || empty( $term['term_id'] ) ) {
                    $message = is_wp_error( $term ) ? $term->get_error_message() : __( 'Unknown error creating category.', 'gemini-ai-writer' );
                    $response['message'] = __( 'Error creating category: ', 'gemini-ai-writer' ) . $message;
                    wp_send_json( $response );
                } else {
                    $cat_id = $term['term_id'];
                    $response['success'] = true;
                    $response['message'] = __( 'Category created successfully.', 'gemini-ai-writer' );
                    $response['edit_link'] = get_edit_term_link( $cat_id, 'product_cat', '' );
                    wp_send_json( $response );
                }
            }
        } elseif ( $content_type === 'brand-content' && ( taxonomy_exists( 'product_brand' ) || taxonomy_exists( 'pwb-brand' ) ) ) {
            $brand_tax = taxonomy_exists( 'product_brand' ) ? 'product_brand' : 'pwb-brand';
            if ( $brand_mode === 'existing' && $existing_brand > 0 ) {
                $term_result = wp_update_term( $existing_brand, $brand_tax, [
                    'name'        => $brand_content_name,
                    'description' => $html_content,
                    'slug'        => $brand_slug,
                    'parent'      => $brand_parent,
                ] );
                if ( is_wp_error( $term_result ) ) {
                    $response['message'] = __( 'Error updating brand: ', 'gemini-ai-writer' ) . $term_result->get_error_message();
                    wp_send_json( $response );
                } else {
                    $response['success'] = true;
                    $response['message'] = __( 'Brand updated successfully.', 'gemini-ai-writer' );
                    $response['edit_link'] = get_edit_term_link( $existing_brand, $brand_tax, '' );
                    wp_send_json( $response );
                }
            } else {
                $args = [
                    'slug'        => $brand_slug,
                    'parent'      => $brand_parent,
                    'description' => $html_content,
                ];
                $term = wp_insert_term( $brand_content_name, $brand_tax, $args );
                if ( is_wp_error( $term ) || empty( $term['term_id'] ) ) {
                    $message = is_wp_error( $term ) ? $term->get_error_message() : __( 'Unknown error creating brand.', 'gemini-ai-writer' );
                    $response['message'] = __( 'Error creating brand: ', 'gemini-ai-writer' ) . $message;
                    wp_send_json( $response );
                } else {
                    $brand_id = $term['term_id'];
                    $response['success'] = true;
                    $response['message'] = __( 'Brand created successfully.', 'gemini-ai-writer' );
                    $response['edit_link'] = get_edit_term_link( $brand_id, $brand_tax, '' );
                    wp_send_json( $response );
                }
            }
        } elseif ( $content_type === 'product' && class_exists( 'WooCommerce' ) ) {
            $new_post_data = [
                'post_title'   => wp_strip_all_tags( $generated_post_title ),
                'post_content' => $html_content,
                'post_status'  => 'draft',
                'post_type'    => 'product',
                'post_author'  => get_current_user_id(),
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
                $response['message'] = __( 'Error saving generated content: ', 'gemini-ai-writer' ) . $post_id->get_error_message() ;
                wp_send_json( $response );
            } else {
                update_post_meta( $post_id, '_generated_by_gemini', true );
                update_post_meta( $post_id, '_gemini_content_type', $content_type );
                foreach ( $meta_data_to_save as $meta_key => $meta_value ) {
                    if ( ! empty( $meta_value ) || ( is_numeric( $meta_value ) && $meta_value === 0 ) ) {
                        update_post_meta( $post_id, $meta_key, $meta_value );
                    }
                }
                $response['success'] = true;
                $response['message'] = __( 'Content generated and saved successfully.', 'gemini-ai-writer' );
                $response['edit_link'] = get_edit_post_link( $post_id, 'raw' );
                wp_send_json( $response );
            }
        } else {
            $new_post_data = [
                'post_title'   => wp_strip_all_tags( $generated_post_title ),
                'post_content' => $html_content,
                'post_status'  => 'draft',
                'post_type'    => 'post',
                'post_author'  => get_current_user_id(),
            ];

            $post_id = wp_insert_post( $new_post_data, true );

            if ( is_wp_error( $post_id ) ) {
                $response['message'] = __( 'Error saving generated content: ', 'gemini-ai-writer' ) . $post_id->get_error_message() ;
                wp_send_json( $response );
            } else {
                update_post_meta( $post_id, '_generated_by_gemini', true );
                update_post_meta( $post_id, '_gemini_content_type', $content_type );
                foreach ($meta_data_to_save as $meta_key => $meta_value) {
                     if (!empty($meta_value) || (is_numeric($meta_value) && $meta_value === 0) ) {
                         update_post_meta( $post_id, $meta_key, $meta_value );
                     }
                }
                $response['success'] = true;
                $response['message'] = __( 'Content generated and saved successfully.', 'gemini-ai-writer' );
                $response['edit_link'] = get_edit_post_link( $post_id, 'raw' );
                wp_send_json( $response );
            }
        }
    }
}
add_action( 'wp_ajax_gemini_generate_content', 'gemini_ai_writer_ajax_generate_content' );


// NEW: تابع AJAX برای ذخیره تنظیمات استفاده از اینترنت
function gemini_ai_writer_ajax_save_internet_setting() {
    $response = [
        'success' => false,
        'data'    => __( 'Unknown error.', 'gemini-ai-writer' ),
    ];

    if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( $_POST['nonce'], 'gemini-save-internet-usage-nonce' ) ) {
        $response['data'] = __( 'Security error! Invalid Nonce.', 'gemini-ai-writer' );
        wp_send_json( $response );
    }

    if ( ! current_user_can( 'manage_options' ) ) {
        $response['data'] = __( 'You do not have permission to perform this action.', 'gemini-ai-writer' );
        wp_send_json( $response );
    }

    $internet_usage = isset( $_POST['internet_usage'] ) ? sanitize_text_field( trim( $_POST['internet_usage'] ) ) : 'disabled'; // Default to 'disabled' if not set

    // Validate input to ensure it's one of the expected values
    if ( ! in_array( $internet_usage, ['enabled', 'disabled'] ) ) {
        $response['data'] = __( 'Invalid internet usage setting.', 'gemini-ai-writer' );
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


// (gemini_ai_writer_ajax_save_api_key function remains the same)
function gemini_ai_writer_ajax_save_api_key() {
     $response = [
         'success' => false,
         'data'    => __( 'Unknown error.', 'gemini-ai-writer' ),
     ];
     if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( $_POST['nonce'], 'gemini-save-api-key-nonce' ) ) {
         $response['data'] = __( 'Security error! Invalid Nonce.', 'gemini-ai-writer' );
         wp_send_json( $response );
     }
     if ( ! current_user_can( 'manage_options' ) ) {
         $response['data'] = __( 'You do not have permission to perform this action.', 'gemini-ai-writer' );
         wp_send_json( $response );
     }
     $api_key = isset( $_POST['api_key'] ) ? sanitize_text_field( trim( $_POST['api_key'] ) ) : '';
     if ( empty( $api_key ) ) {
         $response['data'] = __( 'API Key cannot be empty.', 'gemini-ai-writer' );
         wp_send_json( $response );
     }
    $encrypted_key = gemini_ai_writer_encrypt( $api_key );
    $updated = update_option( 'gemini_ai_writer_api_key', $encrypted_key );
    if ( $updated !== false || get_option( 'gemini_ai_writer_api_key' ) === $encrypted_key ) {
        $response['success'] = true;
        $response['data']    = __( 'API Key saved successfully.', 'gemini-ai-writer' );
    } else {
          $response['data'] = __( 'API Key not saved (value might be the same or database error occurred).', 'gemini-ai-writer' );
     }
     wp_send_json( $response );
}
add_action( 'wp_ajax_gemini_save_api_key', 'gemini_ai_writer_ajax_save_api_key' );

/**
 * AJAX handler to generate or rewrite product content.
 */
function gemini_ai_writer_ajax_generate_product_content() {
    $response = [
        'success'   => false,
        'message'   => __( 'Unknown error.', 'gemini-ai-writer' ),
        'edit_link' => '',
    ];

    if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( $_POST['nonce'], 'gemini_generate_product_content' ) ) {
        $response['message'] = __( 'Security error! Invalid Nonce.', 'gemini-ai-writer' );
        wp_send_json( $response );
    }

    if ( ! current_user_can( 'manage_options' ) ) {
        $response['message'] = __( 'You do not have permission to perform this action.', 'gemini-ai-writer' );
        wp_send_json( $response );
    }

    if ( ! class_exists( 'WooCommerce' ) ) {
        $response['message'] = __( 'WooCommerce is required for this action.', 'gemini-ai-writer' );
        wp_send_json( $response );
    }

    $product_id = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
    $mode       = isset( $_POST['mode'] ) ? sanitize_text_field( $_POST['mode'] ) : 'new';

    if ( ! $product_id ) {
        $response['message'] = __( 'Invalid product ID.', 'gemini-ai-writer' );
        wp_send_json( $response );
    }

    $product = wc_get_product( $product_id );
    if ( ! $product ) {
        $response['message'] = __( 'Product not found.', 'gemini-ai-writer' );
        wp_send_json( $response );
    }

    $encrypted_api_key = get_option( 'gemini_ai_writer_api_key', '' );
    $api_key = $encrypted_api_key ? gemini_ai_writer_decrypt( $encrypted_api_key ) : '';
    if ( empty( $api_key ) ) {
        $response['message'] = __( 'Please save your Gemini API Key first.', 'gemini-ai-writer' );
        wp_send_json( $response );
    }

    $google_model = isset( $_POST['gemini_google_model'] ) ? sanitize_text_field( trim( $_POST['gemini_google_model'] ) ) : 'gemini-2.0-flash';
    $supported_models = [ 'gemini-2.5-flash-preview-05-20', 'gemini-2.5-pro-preview-03-25', 'gemini-2.0-flash' ];
    if ( ! in_array( $google_model, $supported_models, true ) ) {
        $google_model = 'gemini-2.0-flash';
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

    $system_instruction = gemini_ai_writer_get_system_instruction_from_file( 'product' );
    if ( empty( $system_instruction ) ) {
        $response['message'] = __( 'System instruction for product is missing or empty.', 'gemini-ai-writer' );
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
            $html_content = gemini_ai_writer_strip_code_wrapper( $html_content );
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
        $response['message'] = __( 'Error saving generated content: ', 'gemini-ai-writer' ) . $post_id->get_error_message();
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
    $response['message']   = __( 'Content generated and saved successfully.', 'gemini-ai-writer' );
    $response['edit_link'] = get_edit_post_link( $product_id, 'raw' );

    wp_send_json( $response );
}
add_action( 'wp_ajax_gemini_generate_product_content', 'gemini_ai_writer_ajax_generate_product_content' );

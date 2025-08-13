<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

/**
 * Load a template from admin/templates directory and return its HTML.
 *
 * @param string $template Filename of the template.
 * @return string Rendered HTML or empty string on failure.
 */
function gemini_ai_writer_get_template_html( $template ) {
    $path = GEMINI_AI_WRITER_PATH . 'admin/templates/' . ltrim( $template, '/' );
    if ( file_exists( $path ) ) {
        ob_start();
        include $path;
        return ob_get_clean();
    }
    return '';
}

// includes/enqueue-scripts.php
/**
 * بارگذاری اسکریپت‌ها و استایل‌های بخش مدیریت.
 * این تابع فقط در صفحه فرم تولید محتوا اجرا می‌شود.
 *
 * @param string $hook_suffix The current admin page hook suffix.
 */
function gemini_ai_writer_admin_enqueue_scripts( $hook_suffix ) {

    // hook_suffix برای صفحات افزونه
    $target_hook_suffix_for_generate_page = 'posts_page_gemini-ai-writer-generate';
    $target_hook_suffix_for_main_page     = 'toplevel_page_gemini-ai-writer';
    $target_hook_suffix_for_product_page  = 'product_page_gemini-ai-writer-product';
    $target_hook_suffix_for_instructions_page = 'gemini-ai-writer_page_gemini-ai-writer-instructions';
    $target_hook_suffix_for_queue_page        = 'gemini-ai-writer_page_gemini-ai-writer-queue';
    $target_hook_suffix_for_logs_page         = 'gemini-ai-writer_page_gemini-ai-writer-logs';

    $is_generate_page = in_array(
        $hook_suffix,
        [
            $target_hook_suffix_for_generate_page,
            $target_hook_suffix_for_main_page,
            $target_hook_suffix_for_product_page,
        ],
        true
    );

    $is_instructions_page = (
        $hook_suffix === $target_hook_suffix_for_instructions_page
        || ( isset( $_GET['page'] ) && 'gemini-ai-writer-instructions' === $_GET['page'] )
    );

    $is_queue_page = (
        $hook_suffix === $target_hook_suffix_for_queue_page
        || ( isset( $_GET['page'] ) && 'gemini-ai-writer-queue' === $_GET['page'] )
    );

    $is_logs_page = (
        $hook_suffix === $target_hook_suffix_for_logs_page
        || ( isset( $_GET['page'] ) && 'gemini-ai-writer-logs' === $_GET['page'] )
    );

    // صفحه فهرست نوشته‌ها
    $is_post_list_page = ( 'edit.php' === $hook_suffix && ( ! isset( $_GET['post_type'] ) || 'post' === $_GET['post_type'] ) );

    // صفحه فهرست دسته‌ها و برچسب‌ها
    $is_term_list_page = ( 'edit-tags.php' === $hook_suffix );

    // صفحه فهرست محصولات ووکامرس
    $is_product_list_page = ( 'edit.php' === $hook_suffix && isset( $_GET['post_type'] ) && 'product' === $_GET['post_type'] );

    // صفحه ویرایش یک محصول یا افزودن محصول جدید
    $is_product_single_page = (
        (
            'post.php' === $hook_suffix &&
            isset( $_GET['post'] ) &&
            'product' === get_post_type( absint( $_GET['post'] ) )
        ) ||
        (
            'post-new.php' === $hook_suffix &&
            isset( $_GET['post_type'] ) &&
            'product' === $_GET['post_type']
        )
    );

    // صفحه ویرایش یا افزودن نوشته عادی
    $is_post_single_page = (
        (
            'post.php' === $hook_suffix &&
            isset( $_GET['post'] ) &&
            'post' === get_post_type( absint( $_GET['post'] ) )
        ) ||
        (
            'post-new.php' === $hook_suffix &&
            ( ! isset( $_GET['post_type'] ) || 'post' === $_GET['post_type'] )
        )
    );

    // flag for standard post edit/create pages
    $is_post_page = (
        (
            'post.php' === $hook_suffix &&
            isset( $_GET['post'] ) &&
            'post' === get_post_type( absint( $_GET['post'] ) )
        ) ||
        (
            'post-new.php' === $hook_suffix &&
            ( ! isset( $_GET['post_type'] ) || 'post' === $_GET['post_type'] )
        )
    );

    // flag for Elementor editor
    $is_elementor_editor = (
        'post.php' === $hook_suffix &&
        isset( $_GET['action'] ) &&
        'elementor' === $_GET['action']
    );

    // صفحه ویرایش ترم‌ها
    $is_term_edit_page = (
        'term.php' === $hook_suffix ||
        ( 'edit-tags.php' === $hook_suffix && isset( $_GET['action'] ) && 'edit' === $_GET['action'] )
    );

    // اگر در هیچ یک از صفحات هدف نبودیم، فایل‌ها را بارگذاری نکن
    if ( ! $is_generate_page && ! $is_product_list_page && ! $is_post_list_page && ! $is_product_single_page && ! $is_post_single_page && ! $is_post_page && ! $is_elementor_editor && ! $is_term_edit_page && ! $is_term_list_page && ! $is_instructions_page && ! $is_queue_page && ! $is_logs_page ) {
        if ( defined( 'GEMINI_AI_WRITER_DEBUG' ) && GEMINI_AI_WRITER_DEBUG ) {
            error_log( 'Gemini AI Writer: scripts skipped on page ' . $hook_suffix );
            if ( gemini_ai_writer_user_can() ) {
                add_action( 'admin_notices', function() use ( $hook_suffix ) {
                    echo '<div class="notice notice-info"><p>';
                    echo sprintf( __( 'اسکریپت‌های Gemini AI Writer در این صفحه (%s) بارگذاری نشدند.', 'gemini-ai-writer' ), esc_html( $hook_suffix ) );
                    echo '</p></div>';
                } );
            }
        }
        return;
    }

    // برای نمایش ادیتور در صفحات تولید محتوا (فقط زمانی که ویرایشگر کلاسیک فعال است)
    if ( $is_generate_page && ( ! function_exists( 'use_block_editor_for_post_type' ) || ! use_block_editor_for_post_type( 'post' ) ) ) {
        wp_enqueue_editor();
    }

    // بارگذاری CSS ادمین
    wp_enqueue_style(
        'gemini-ai-writer-admin-styles', // نام منحصر به فرد
        GEMINI_AI_WRITER_URL . 'admin/css/admin-styles.css', // مسیر فایل
        [], // وابستگی‌ها
        GEMINI_AI_WRITER_VERSION // ورژن
    );

    // بارگذاری JS ادمین
    wp_enqueue_script(
        'gemini-ai-writer-admin-script', // نام منحصر به فرد
        GEMINI_AI_WRITER_URL . 'admin/js/admin-script.js', // مسیر فایل
        ['jquery'], // وابستگی‌ها (jQuery برای سادگی)
        GEMINI_AI_WRITER_VERSION, // ورژن
        true // بارگذاری در فوتر (توصیه می‌شود)
    );

    if ( $is_elementor_editor ) {
        wp_enqueue_script(
            "gemini-ai-writer-elementor",
            GEMINI_AI_WRITER_URL . "admin/js/elementor-integration.js",
            ["jquery", "gemini-ai-writer-admin-script"],
            GEMINI_AI_WRITER_VERSION,
            true
        );
    }
    // ارسال داده‌ها به JS (ترجمه‌ها، URL ادمین Ajax، Nonces، پیام‌های وضعیت)
    wp_localize_script(
        'gemini-ai-writer-admin-script', // باید با نام (handle) اسکریپت بالا یکی باشد
        'geminiAiWriterAdmin',          // نام آبجکت جاوااسکریپت
        [
            // --- پیام‌های عمومی ---
            'adminAjaxUrl'      => admin_url( 'admin-ajax.php' ),
            'debug'             => GEMINI_AI_WRITER_DEBUG,
            'loggingEnabled'    => GEMINI_AI_WRITER_DEBUG,
            'isBlockEditor'     => function_exists( 'use_block_editor_for_post_type' ) && use_block_editor_for_post_type( 'post' ),

            // --- پیام‌های مربوط به کپی ---
            'copyText'          => __( 'کپی در کلیپ‌بورد', 'gemini-ai-writer' ),
            'copiedSuccessText' => __( 'محتوا با موفقیت در کلیپ‌بورد کپی شد.', 'gemini-ai-writer' ),
            'copiedFailedText'  => __( 'خطا در کپی کردن. لطفاً دستی کپی کنید.', 'gemini-ai-writer' ),
            // 'copiedText'        => __( 'کپی شد!', 'gemini-ai-writer' ), // این دیگر مستقیماً استفاده نمی‌شود، اما می‌تواند بماند

            // --- پیام‌های مربوط به مدیریت API Key ---
            'saveApiKeyNonce'   => wp_create_nonce( 'gemini-save-api-key-nonce' ),
            'savingText'        => __( 'در حال ذخیره...', 'gemini-ai-writer' ),
            'apiKeySavedText'   => __( 'کلید API ذخیره شد.', 'gemini-ai-writer' ),
            'apiKeySaveErrorText' => __( 'خطا در ذخیره کلید API.', 'gemini-ai-writer' ),
            'apiKeyEmptyText'   => __( 'کلید API نمی‌تواند خالی باشد.', 'gemini-ai-writer' ),
            'testApiKeyNonce'   => wp_create_nonce( 'gemini-test-api-key-nonce' ),
            'testingText'       => __( 'در حال آزمون...', 'gemini-ai-writer' ),
            'apiKeyValidText'   => __( 'کلید معتبر است.', 'gemini-ai-writer' ),
            'apiKeyInvalidText' => __( 'کلید نامعتبر است.', 'gemini-ai-writer' ),
            'apiKeyTestErrorText' => __( 'خطا در تست کلید.', 'gemini-ai-writer' ),

            // --- NEW: پیام‌ها و Nonce برای تنظیمات استفاده از اینترنت ---
            'saveInternetUsageNonce' => wp_create_nonce( 'gemini-save-internet-usage-nonce' ),
            'internetUsageSavedText' => __( 'تنظیمات استفاده از اینترنت ذخیره شد.', 'gemini-ai-writer' ),
            'internetUsageSaveErrorText' => __( 'خطا در ذخیره تنظیمات استفاده از اینترنت.', 'gemini-ai-writer' ),
            'saveGenerationConfigNonce' => wp_create_nonce( 'gemini-save-generation-config-nonce' ),
            'generationConfigSavedText' => __( 'تنظیمات تولید ذخیره شد.', 'gemini-ai-writer' ),
            'generationConfigSaveErrorText' => __( 'خطا در ذخیره تنظیمات تولید.', 'gemini-ai-writer' ),
            'saveAllSettingsNonce' => wp_create_nonce( 'gemini-save-all-settings-nonce' ),
            'saveSettingsBtnText' => __( 'ذخیره تنظیمات', 'gemini-ai-writer' ),
            'settingsSavedText'   => __( 'تنظیمات ذخیره شد.', 'gemini-ai-writer' ),
            'settingsSaveErrorText' => __( 'خطا در ذخیره تنظیمات.', 'gemini-ai-writer' ),

            // --- پیام‌ها و Nonce برای فرم تولید محتوا (AJAX) ---
            'generateContentNonce' => wp_create_nonce( 'gemini_generate_action' ),
            'generateProductContentNonce' => wp_create_nonce( 'gemini_generate_product_content' ),
            'generatePageUrl'         => admin_url( 'admin.php?page=gemini-ai-writer' ),
            'processingText'        => __( 'در حال پردازش...', 'gemini-ai-writer' ),
            'defaultSiteName'      => get_bloginfo( 'name' ),
            // 'sendingToApiText'      => __( 'در حال ارسال به Gemini API...', 'gemini-ai-writer' ), // اختیاری، اگر در JS استفاده شود
            'redirectingText'       => __( 'موفقیت! در حال انتقال به صفحه ویرایش...', 'gemini-ai-writer' ),
            'queuedText'            => __( 'در صف تولید قرار گرفت.', 'gemini-ai-writer' ),
            'processingErrorText'   => __( 'خطا در پردازش:', 'gemini-ai-writer' ),
            'validationErrorText'   => __( 'خطای ورودی:', 'gemini-ai-writer' ),
            'generateButtonDefaultText' => __( 'افزودن به صف تولید', 'gemini-ai-writer' ),
            'generateAndDraftButtonText' => __( 'تولید و پیش‌نویس', 'gemini-ai-writer' ),

            // --- متون مودال تولید محصول ---
            'chooseProductActionText' => __( 'لطفا یک گزینه را انتخاب کنید:', 'gemini-ai-writer' ),
            'newContentText'          => __( 'تولید محتوای جدید', 'gemini-ai-writer' ),
            'rewriteContentText'      => __( 'بازنویسی محتوای فعلی', 'gemini-ai-writer' ),
            'productManualNotice'     => __( 'بعد از ساخت محصول با AI، قیمت و سایر ویژگی‌ها را به‌صورت دستی تکمیل کنید.', 'gemini-ai-writer' ),
            'rewriteLoadingText'      => __( 'برای بازنویسی ارسال شد لطفا کمی صبر کنید', 'gemini-ai-writer' ),

            // --- برچسب‌ها و مقادیر پیش‌فرض مدل و ارائه‌دهنده ---
            'aiProviderLabel'      => __( 'ارائه‌دهنده هوش مصنوعی', 'gemini-ai-writer' ),
            'googleModelLabel'     => __( 'مدل گوگل', 'gemini-ai-writer' ),
            'internetUsageLabel'   => __( 'استفاده از اینترنت (Google Search)', 'gemini-ai-writer' ),
            'internetUsageEnabledText'  => __( 'فعال', 'gemini-ai-writer' ),
            'internetUsageDisabledText' => __( 'غیرفعال', 'gemini-ai-writer' ),
            'defaultAiProvider'    => get_option( 'gemini_ai_writer_ai_provider', 'google' ),
            'defaultGoogleModel'   => get_option( 'gemini_ai_writer_google_model', 'gemini-2.5-flash' ),
            'currentInternetUsage' => get_option( 'gemini_ai_writer_internet_usage', 'enabled' ),

            // --- پیام‌های اعتبارسنجی فرم جدید ---
            'selectContentTypeText'     => __( 'لطفا نوع محتوا را انتخاب کنید.', 'gemini-ai-writer' ),
            'keywordsRequiredText'      => __( 'لطفا کلمه کلیدی را برای این نوع محتوا وارد کنید.', 'gemini-ai-writer' ),
            'productNameBrandRequiredText' => __( 'لطفا نام محصول و برند را وارد کنید.', 'gemini-ai-writer' ),
            'brandNameRequiredText'     => __( 'لطفا نام برند را وارد کنید.', 'gemini-ai-writer' ),
            'paragraphTitleRequiredText' => __( 'لطفا عنوان یا موضوع پاراگراف را وارد کنید.', 'gemini-ai-writer' ),
            'categoryNameRequiredText'  => __( 'لطفا نام دسته را وارد کنید.', 'gemini-ai-writer' ),
            'existingCategoryRequiredText' => __( 'لطفا یک دسته موجود را انتخاب کنید.', 'gemini-ai-writer' ),
            'apiKeyRequiredText'        => __( 'لطفا کلید API Gemini را ابتدا ذخیره کنید.', 'gemini-ai-writer' ),

            // --- پیام‌های خطای دیگر ---
            'noEditLinkText'            => __( 'لینک ویرایش در پاسخ دریافت نشد.', 'gemini-ai-writer' ),
            'unknownErrorText'          => __( 'خطای ناشناخته رخ داد. لطفاً دوباره تلاش کنید.', 'gemini-ai-writer' ),
            'seoKeywordNotFoundText'   => __( 'کلمه کلیدی یافت نشد، لطفاً به صورت دستی وارد کنید.', 'gemini-ai-writer' ),
            'getFocusKeywordNonce'     => wp_create_nonce( 'gemini_get_focus_keywords' ),

            // --- Instructions page ---
            'fetchInstructionNonce' => wp_create_nonce( 'gemini_fetch_instruction' ),
            'isInstructionsPage'    => $is_instructions_page,
            'isLogsPage'            => $is_logs_page,
            'deleteLogConfirmText'  => __( 'آیا مطمئن هستید که می‌خواهید لاگ را حذف کنید؟', 'gemini-ai-writer' ),

            // --- Queue page actions ---
            'processItemNonce'         => wp_create_nonce( 'gemini_ai_writer_process_item' ),
            'deleteItemNonce'          => wp_create_nonce( 'gemini_ai_writer_delete_item' ),
            'queueItemDeleteConfirmText' => __( 'آیا مطمئن هستید که می‌خواهید این آیتم را به زباله‌دان منتقل کنید؟', 'gemini-ai-writer' ),
            'itemProcessedText'        => __( 'آیتم پردازش شد.', 'gemini-ai-writer' ),
            'itemDeletedText'          => __( 'آیتم به زباله‌دان منتقل شد.', 'gemini-ai-writer' ),
            'itemRestoredText'         => __( 'آیتم بازیابی شد.', 'gemini-ai-writer' ),
            'itemDeletedPermText'      => __( 'آیتم به طور کامل حذف شد.', 'gemini-ai-writer' ),
            'startQueueNonce'          => wp_create_nonce( 'gemini_ai_writer_start_queue' ),
            'queueStartedText'         => __( 'صف شروع شد.', 'gemini-ai-writer' ),
            'queuePausedText'          => __( 'صف شروع شد. به دلیل محدودیت نرخ، پردازش متوقف شد.', 'gemini-ai-writer' ),
            'getItemDetailsNonce'      => wp_create_nonce( 'gemini_ai_writer_get_item_details' ),
            'getItemResultNonce'       => wp_create_nonce( 'gemini_ai_writer_get_item_result' ),
        'elementorButtonText'       => __( 'تولید محتوا با AI', 'gemini-ai-writer' ),
            'templates' => [
                'action'         => gemini_ai_writer_get_template_html( 'action-selection-modal.php' ),
                'form'           => gemini_ai_writer_get_template_html( 'content-generation-modal.php' ),
                'product_action' => gemini_ai_writer_get_template_html( 'product-action-modal.php' ),
                'product_detail' => gemini_ai_writer_get_template_html( 'product-detail-modal.php' ),
                'queue'          => gemini_ai_writer_get_template_html( 'queue-modal.php' ),
            ],
        ]
    );
}
add_action( 'admin_enqueue_scripts', 'gemini_ai_writer_admin_enqueue_scripts' );

/*
// --- فایل‌های public فعلا نیازی نیستند ---
function gemini_ai_writer_public_enqueue_scripts() {
    // ...
}
// add_action( 'wp_enqueue_scripts', 'gemini_ai_writer_public_enqueue_scripts' );
*/
?>

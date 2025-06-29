<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}
// admin/admin-page-content.php
/**
 * نمایش محتوای صفحه تنظیمات (فرم تولید محتوا) افزونه Gemini AI Writer
 */
function gemini_ai_writer_render_settings_page() {
    // بررسی سطح دسترسی کاربر. فقط کاربرانی با دسترسی مناسب می‌توانند این صفحه را ببینند.
    if ( ! gemini_ai_writer_user_can() ) {
        // اگر کاربر دسترسی لازم را ندارد، یک پیام خطا نمایش داده و اجرای کد متوقف می‌شود.
        wp_die( __( 'شما دسترسی لازم برای مشاهده این صفحه را ندارید.', 'gemini-ai-writer' ) );
    }

    $page_slug = isset( $_GET['page'] ) ? sanitize_key( $_GET['page'] ) : '';
    ?>
    <div class="wrap">
        <h1><?php echo esc_html( get_admin_page_title() ); // نمایش عنوان صفحه ادمین (مثلاً "تولید محتوای جدید با Gemini") ?></h1>

        <?php
        // نمایش پیام‌های ذخیره شده توسط add_settings_error.
        // این پیام‌ها ممکن است مربوط به موفقیت ذخیره پست، خطاهای API، یا هشدارهای Parsedown باشند.
        // تابع settings_errors پیام‌ها را نمایش می‌دهد و آنها را از حافظه موقت (transient) پاک می‌کند.
        settings_errors('gemini_ai_writer_notices');
        ?>

        <?php if ( 'gemini-ai-writer' === $page_slug ) : ?>
        <!-- بخش مدیریت API Key و تنظیمات عمومی Gemini -->
        <h2><?php _e( 'تنظیمات API Gemini', 'gemini-ai-writer' ); ?></h2>
        <p><?php _e( 'کلید API خود را از Google AI Studio دریافت و در اینجا ذخیره کنید.', 'gemini-ai-writer' ); ?></p>

        <div id="gemini-api-key-section">
            <table class="form-table" role="presentation">
                <tbody>
                    <?php if ( 'gemini-ai-writer' !== $page_slug ) : ?>
                    <!-- فیلد انتخاب ارائه‌دهنده هوش مصنوعی -->
                    <tr valign="top">
                        <th scope="row">
                            <label for="gemini_ai_provider_setting"><?php _e( 'ارائه‌دهنده هوش مصنوعی', 'gemini-ai-writer' ); ?></label>
                        </th>
                        <td>
                            <?php $selected_provider = get_option( 'gemini_ai_writer_ai_provider', 'google' ); ?>
                            <select name="gemini_ai_provider_setting" id="gemini_ai_provider_setting">
                                <option value="google" <?php selected( $selected_provider, 'google' ); ?>>Google</option>
                                <option value="coming-soon" disabled><?php _e( 'به زودی مدل‌های جدید اضافه می‌گردد', 'gemini-ai-writer' ); ?></option>
                            </select>
                            <p class="description"><?php _e( 'ابتدا ارائه‌دهنده هوش مصنوعی را انتخاب کنید.', 'gemini-ai-writer' ); ?></p>
                        </td>
                    </tr>
                    <!-- فیلد انتخاب مدل‌های گوگل -->
                    <tr valign="top" id="gemini-google-model-row-setting">
                        <th scope="row">
                            <label for="gemini_google_model_setting"><?php _e( 'مدل گوگل', 'gemini-ai-writer' ); ?></label>
                        </th>
                        <td>
                            <?php
                            $selected_model  = get_option( 'gemini_ai_writer_google_model', 'gemini-2.5-flash' );
                            $supported_models = [ 'gemini-2.0-flash-lite', 'gemini-2.0-flash', 'gemini-2.5-flash' ];
                            if ( ! in_array( $selected_model, $supported_models, true ) ) {
                                $selected_model = 'gemini-2.5-flash';
                            }
                            ?>
                            <select name="gemini_google_model_setting" id="gemini_google_model_setting">
                                <option value="gemini-2.0-flash-lite" <?php selected( $selected_model, 'gemini-2.0-flash-lite' ); ?>>Gemini 2.0 Flash Lite</option>
                                <option value="gemini-2.0-flash" <?php selected( $selected_model, 'gemini-2.0-flash' ); ?>>Gemini 2.0 Flash</option>
                                <option value="gemini-2.5-flash" <?php selected( $selected_model, 'gemini-2.5-flash' ); ?>>Gemini 2.5 Flash</option>
                            </select>
                            <p class="description"><?php _e( 'مدل مورد نظر از گوگل را انتخاب کنید.', 'gemini-ai-writer' ); ?></p>
                        </td>
                    </tr>
                    <!-- NEW: فیلد استفاده از اینترنت -->
                    <tr valign="top">
                        <th scope="row">
                            <label for="gemini_internet_usage_setting"><?php _e( 'استفاده از اینترنت (Google Search)', 'gemini-ai-writer' ); ?></label>
                        </th>
                        <td>
                            <?php
                            $internet_usage_setting = get_option( 'gemini_ai_writer_internet_usage', 'enabled' );
                            ?>
                            <select name="gemini_internet_usage_setting" id="gemini_internet_usage_setting">
                                <option value="enabled" <?php selected( $internet_usage_setting, 'enabled' ); ?>><?php _e( 'فعال', 'gemini-ai-writer' ); ?></option>
                                <option value="disabled" <?php selected( $internet_usage_setting, 'disabled' ); ?>><?php _e( 'غیرفعال', 'gemini-ai-writer' ); ?></option>
                            </select>
                            <span id="gemini-internet-usage-status-setting"></span>
                    <p class="description"><?php _e( 'فعال کردن این گزینه به Gemini اجازه می‌دهد برای تولید محتوا از Google Search استفاده کند.', 'gemini-ai-writer' ); ?></p>
                    </td>
                </tr>
                    <?php endif; ?>
                    <tr valign="top">
                        <th scope="row">
                            <label for="gemini_enable_logs_setting"><?php _e( 'فعال‌سازی ذخیره لاگ‌ها', 'gemini-ai-writer' ); ?></label>
                        </th>
                        <td>
                            <?php $logs_enabled = get_option( 'gemini_ai_writer_enable_logs', false ); ?>
                            <input type="checkbox" id="gemini_enable_logs_setting" name="gemini_enable_logs_setting" value="1" <?php checked( $logs_enabled, true ); ?> />
                            <p class="description"><?php _e( 'در حالت دیباگ، رویدادها در فایل لاگ ذخیره می‌شوند.', 'gemini-ai-writer' ); ?></p>
                        </td>
                    </tr>
                    <tr valign="top">
                        <th scope="row">
                            <label><?php _e( 'نقش‌های مجاز', 'gemini-ai-writer' ); ?></label>
                        </th>
                        <td>
                            <?php
                            $roles        = wp_roles()->roles;
                            $allowed_roles = get_option( 'gemini_ai_writer_roles_with_cap', [ 'administrator' ] );
                            foreach ( $roles as $role_key => $role ) {
                                echo '<label><input type="checkbox" name="gemini_roles_with_cap[]" value="' . esc_attr( $role_key ) . '" ' . checked( in_array( $role_key, $allowed_roles, true ), true, false ) . '> ' . esc_html( translate_user_role( $role['name'] ) ) . '</label><br />';
                            }
                            ?>
                            <p class="description"><?php _e( 'انتخاب کنید کدام نقش‌ها امکان استفاده از افزونه را داشته باشند.', 'gemini-ai-writer' ); ?></p>
                        </td>
                    </tr>
                    <!-- فیلد انتخاب ارائه‌دهنده هوش مصنوعی -->
                    <tr valign="top">
                        <th scope="row">
                            <label for="gemini_ai_provider_setting"><?php _e( 'ارائه‌دهنده هوش مصنوعی', 'gemini-ai-writer' ); ?></label>
                        </th>
                        <td>
                            <?php $selected_provider = get_option( 'gemini_ai_writer_ai_provider', 'google' ); ?>
                            <select name="gemini_ai_provider_setting" id="gemini_ai_provider_setting">
                                <option value="google" <?php selected( $selected_provider, 'google' ); ?>>Google</option>
                                <option value="coming-soon" disabled><?php _e( 'به زودی مدل‌های جدید اضافه می‌گردد', 'gemini-ai-writer' ); ?></option>
                            </select>
                            <p class="description"><?php _e( 'ابتدا ارائه‌دهنده هوش مصنوعی را انتخاب کنید.', 'gemini-ai-writer' ); ?></p>
                        </td>
                    </tr>
                    <?php if ( 'gemini-ai-writer' === $page_slug ) : ?>
                    <tr valign="top">
                        <th scope="row">
                            <label for="gemini_api_key"><?php _e( 'کلید API Gemini', 'gemini-ai-writer' ); ?></label>
                        </th>
                        <td>
                            <?php
                            // دریافت و رمزگشایی کلید API ذخیره شده
                            $encrypted_api_key = get_option( 'gemini_ai_writer_api_key', '' );
                            $saved_api_key = $encrypted_api_key ? gemini_ai_writer_decrypt( $encrypted_api_key ) : '';
                            // بررسی اینکه آیا کلیدی ذخیره شده وجود دارد یا خیر
                            $is_api_key_saved = ! empty( $saved_api_key );

                            // آرایه‌ای برای نگهداری ویژگی‌های تگ input
                            $input_attributes = [
                                'type' => 'password', // استفاده از type="password" برای پنهان کردن مقدار
                                'id' => 'gemini_api_key', // ID برای استفاده در جاوااسکریپت و label
                                'name' => 'gemini_api_key', // نام برای ارسال احتمالی (اگرچه با AJAX جداگانه هندل می‌شود)
                                'value' => esc_attr( $saved_api_key ), // نمایش مقدار ذخیره شده (با esc_attr برای امنیت)
                                'size' => '50', // اندازه فیلد ورودی
                                'class' => 'regular-text', // کلاس استاندارد وردپرس برای استایل‌دهی
                            ];

                            // اگر کلید ذخیره شده است، ویژگی 'readonly' را اضافه کن تا قابل ویرایش نباشد
                            if ( $is_api_key_saved ) {
                                // از 'readonly' استفاده می‌کنیم چون 'disabled' مقدار فیلد را ارسال نمی‌کند (در صورت نیاز به ارسال)
                                $input_attributes['readonly'] = 'readonly';
                                // می‌توانید در اینجا value را به '********' تغییر دهید اگر نمی‌خواهید کلید در سورس HTML صفحه باشد
                            }

                            // نمایش تگ input با ویژگی‌های تعریف شده
                            echo '<input ';
                            foreach ( $input_attributes as $attr => $value ) {
                                echo esc_attr( $attr ) . '="' . esc_attr( $value ) . '" ';
                            }
                            echo ' />';
                            ?>
                            <!-- دکمه "تغییر کلید" که با JS نمایش/پنهان می‌شود -->
                            <button type="button" class="button" id="gemini-change-api-key-btn" style="<?php echo $is_api_key_saved ? '' : 'display: none;'; ?>">
                                <?php _e( 'تغییر کلید', 'gemini-ai-writer' ); ?>
                            </button>
                            <!-- دکمه "ذخیره کلید API" که با JS نمایش/پنهان می‌شود -->
                            <button type="button" class="button button-primary" id="gemini-save-api-key-btn" style="<?php echo $is_api_key_saved ? 'display: none;' : ''; ?>">
                                <?php _e( 'ذخیره کلید API', 'gemini-ai-writer' ); ?>
                            </button>
                            <!-- دکمه تست صحت کلید API -->
                            <button type="button" class="button" id="gemini-test-api-key-btn">
                                <?php _e( 'تست کلید API', 'gemini-ai-writer' ); ?>
                            </button>
                            <span id="gemini-test-api-key-status"></span>
                            <!-- محلی برای نمایش پیام‌های وضعیت ذخیره API Key توسط JS -->
                    <span id="gemini-api-key-status"></span>
                    <p class="description"><?php _e( 'کلید API خود را از Google AI Studio دریافت کنید.', 'gemini-ai-writer' ); ?></p>
                        </td>
                    </tr>
                    <?php endif; ?>
                    <!-- فیلد انتخاب مدل‌های گوگل -->
                    <tr valign="top" id="gemini-google-model-row-setting">
                        <th scope="row">
                            <label for="gemini_google_model_setting"><?php _e( 'مدل گوگل', 'gemini-ai-writer' ); ?></label>
                        </th>
                        <td>
                            <?php
                            $selected_model  = get_option( 'gemini_ai_writer_google_model', 'gemini-2.5-flash' );
                            $supported_models = [ 'gemini-2.0-flash-lite', 'gemini-2.0-flash', 'gemini-2.5-flash' ];
                            if ( ! in_array( $selected_model, $supported_models, true ) ) {
                                $selected_model = 'gemini-2.5-flash';
                            }
                            ?>
                            <select name="gemini_google_model_setting" id="gemini_google_model_setting">
                                <option value="gemini-2.0-flash-lite" <?php selected( $selected_model, 'gemini-2.0-flash-lite' ); ?>>Gemini 2.0 Flash Lite</option>
                                <option value="gemini-2.0-flash" <?php selected( $selected_model, 'gemini-2.0-flash' ); ?>>Gemini 2.0 Flash</option>
                                <option value="gemini-2.5-flash" <?php selected( $selected_model, 'gemini-2.5-flash' ); ?>>Gemini 2.5 Flash</option>
                            </select>
                            <p class="description"><?php _e( 'مدل مورد نظر از گوگل را انتخاب کنید.', 'gemini-ai-writer' ); ?></p>
                        </td>
                    </tr>
                    <!-- NEW: فیلد استفاده از اینترنت -->
                    <tr valign="top">
                        <th scope="row">
                            <label for="gemini_internet_usage_setting"><?php _e( 'استفاده از اینترنت (Google Search)', 'gemini-ai-writer' ); ?></label>
                        </th>
                        <td>
                            <?php
                            // دریافت مقدار ذخیره شده (پیش‌فرض 'enabled' است)
                            $internet_usage_setting = get_option( 'gemini_ai_writer_internet_usage', 'enabled' );
                            ?>
                            <select name="gemini_internet_usage_setting" id="gemini_internet_usage_setting">
                                <option value="enabled" <?php selected( $internet_usage_setting, 'enabled' ); ?>><?php _e( 'فعال', 'gemini-ai-writer' ); ?></option>
                                <option value="disabled" <?php selected( $internet_usage_setting, 'disabled' ); ?>><?php _e( 'غیرفعال', 'gemini-ai-writer' ); ?></option>
                            </select>
                            <span id="gemini-internet-usage-status-setting"></span>
                            <p class="description"><?php _e( 'فعال کردن این گزینه به Gemini اجازه می‌دهد برای تولید محتوا از Google Search استفاده کند.', 'gemini-ai-writer' ); ?></p>
                        </td>
                    </tr>

                    <tr valign="top">
                        <th scope="row">
                            <label for="gemini_enable_logs_setting_2"><?php _e( 'فعال‌سازی ذخیره لاگ‌ها', 'gemini-ai-writer' ); ?></label>
                        </th>
                        <td>
                            <?php $logs_enabled = get_option( 'gemini_ai_writer_enable_logs', false ); ?>
                            <input type="checkbox" id="gemini_enable_logs_setting_2" name="gemini_enable_logs_setting" value="1" <?php checked( $logs_enabled, true ); ?> />
                            <p class="description"><?php _e( 'در حالت دیباگ، رویدادها در فایل لاگ ذخیره می‌شوند.', 'gemini-ai-writer' ); ?></p>
                        </td>
                    </tr>
                    <tr valign="top">
                        <th scope="row">
                            <label><?php _e( 'نقش‌های مجاز', 'gemini-ai-writer' ); ?></label>
                        </th>
                        <td>
                            <?php
                            $roles        = wp_roles()->roles;
                            $allowed_roles = get_option( 'gemini_ai_writer_roles_with_cap', [ 'administrator' ] );
                            foreach ( $roles as $role_key => $role ) {
                                echo '<label><input type="checkbox" name="gemini_roles_with_cap[]" value="' . esc_attr( $role_key ) . '" ' . checked( in_array( $role_key, $allowed_roles, true ), true, false ) . '> ' . esc_html( translate_user_role( $role['name'] ) ) . '</label><br />';
                            }
                            ?>
                            <p class="description"><?php _e( 'انتخاب کنید کدام نقش‌ها امکان استفاده از افزونه را داشته باشند.', 'gemini-ai-writer' ); ?></p>
                        </td>
                    </tr>

                    <?php if ( 'gemini-ai-writer' === $page_slug ) : ?>
                    <tr valign="top">
                        <th scope="row">
                            <label for="gemini_temperature_setting"><?php _e( 'temperature', 'gemini-ai-writer' ); ?></label>
                        </th>
                        <td>
                            <?php $gemini_temp = get_option( 'gemini_ai_writer_temperature', '0.7' ); ?>
                            <input type="number" step="0.01" min="0" max="2" id="gemini_temperature_setting" value="<?php echo esc_attr( $gemini_temp ); ?>" class="small-text" />
                            <p class="description"><?php _e( 'میزان خلاقیت خروجی. مقدار پیشنهادی: 0.7. مقادیر پایین‌تر خروجی قطعی‌تر و مقادیر بالاتر (تا 2) خروجی متنوع‌تر ایجاد می‌کند.', 'gemini-ai-writer' ); ?></p>
                        </td>
                    </tr>
                    <tr valign="top">
                        <th scope="row">
                            <label for="gemini_top_k_setting"><?php _e( 'topK', 'gemini-ai-writer' ); ?></label>
                        </th>
                        <td>
                            <?php $gemini_top_k = get_option( 'gemini_ai_writer_top_k', '40' ); ?>
                            <input type="number" min="1" max="64" id="gemini_top_k_setting" value="<?php echo esc_attr( $gemini_top_k ); ?>" class="small-text" />
                            <p class="description"><?php _e( 'تعداد توکن‌های با بالاترین احتمال برای نمونه‌گیری. مقدار پیشنهادی: 40. مقدار 1 یعنی فقط محتمل‌ترین توکن انتخاب می‌شود.', 'gemini-ai-writer' ); ?></p>
                        </td>
                    </tr>
                    <tr valign="top">
                        <th scope="row">
                            <label for="gemini_top_p_setting"><?php _e( 'topP', 'gemini-ai-writer' ); ?></label>
                        </th>
                        <td>
                            <?php $gemini_top_p = get_option( 'gemini_ai_writer_top_p', '0.95' ); ?>
                            <input type="number" step="0.01" min="0" max="1" id="gemini_top_p_setting" value="<?php echo esc_attr( $gemini_top_p ); ?>" class="small-text" />
                            <p class="description"><?php _e( 'احتمال تجمعی توکن‌های انتخاب‌شده در نمونه‌گیری را کنترل می‌کند. مقدار پیشنهادی: 0.95', 'gemini-ai-writer' ); ?></p>
                        </td>
                    </tr>
                    <tr valign="top">
                        <th scope="row">
                            <label for="gemini_max_tokens_setting"><?php _e( 'حداکثر تعداد توکن خروجی', 'gemini-ai-writer' ); ?></label>
                        </th>
                        <td>
                            <?php $gemini_max_tokens = get_option( 'gemini_ai_writer_max_output_tokens', '8192' ); ?>
                            <select id="gemini_max_tokens_setting" name="gemini_max_tokens_setting">
                                <?php
                                $token_options = [
                                    64    => __( '64 توکن', 'gemini-ai-writer' ),
                                    128   => __( '128 توکن', 'gemini-ai-writer' ),
                                    256   => __( '256 توکن', 'gemini-ai-writer' ),
                                    512   => __( '512 توکن', 'gemini-ai-writer' ),
                                    1024  => __( '1024 توکن', 'gemini-ai-writer' ),
                                    2048  => __( '2048 توکن', 'gemini-ai-writer' ),
                                    4096  => __( '4096 توکن', 'gemini-ai-writer' ),
                                    8192  => __( '8192 توکن', 'gemini-ai-writer' ),
                                    16384 => __( '16384 توکن', 'gemini-ai-writer' ),
                                    32768 => __( '32768 توکن', 'gemini-ai-writer' ),
                                    65535 => __( '65535 توکن', 'gemini-ai-writer' ),
                                    'dynamic' => __( 'حداکثر برای مدل فعلی', 'gemini-ai-writer' ),
                                ];
                                foreach ( $token_options as $value => $label ) {
                                    echo '<option value="' . esc_attr( $value ) . '"' . selected( strval( $gemini_max_tokens ), strval( $value ), false ) . '>' . esc_html( $label ) . '</option>';
                                }
                                ?>
                            </select>
                            <span id="gemini-generation-config-status"></span>
                            <p class="description"><?php _e( 'این پارامتر حداکثر طول پاسخ تولید شده توسط مدل را مشخص می‌کند. برای مدل‌های 2.5 مقدار پیشنهادی 65535 و برای مدل‌های قبلی 8192 است.', 'gemini-ai-writer' ); ?></p>
                        </td>
                    </tr>
                    <?php endif; ?>
                    <tr valign="top">
                        <th scope="row" colspan="2">
                            <button type="button" class="button button-primary" id="gemini-save-settings-btn">
                                <?php _e( 'ذخیره تنظیمات', 'gemini-ai-writer' ); ?>
                            </button>
                            <span id="gemini-save-settings-status"></span>
                        </th>
                    </tr>
                </tbody>
            </table>
        </div>
        <?php endif; ?>

        <hr> <!-- جداکننده بین بخش مدیریت API و فرم تولید محتوا -->

        <!-- فرم اصلی تولید محتوا -->
        <h2><?php _e( 'تولید محتوای جدید با AI', 'gemini-ai-writer' ); ?></h2>
        <p><?php _e( 'جزئیات محتوای مورد نظر خود را وارد کنید و روی دکمه تولید کلیک کنید.', 'gemini-ai-writer' ); ?></p>

        <!-- تگ form با ID برای انتخاب در JS. action و method حذف شده‌اند چون ارسال با AJAX هندل می‌شود. -->
        <form id="gemini-generate-form">
            <?php
            // فیلد Nonce برای امنیت فرم. این Nonce در JS نیز برای ارسال درخواست AJAX استفاده می‌شود.
            wp_nonce_field( 'gemini_generate_action', 'gemini_generate_nonce' );

            $page_slug      = isset( $_GET['page'] ) ? sanitize_key( $_GET['page'] ) : '';
            $allowed_types  = [ 'blog-post', 'blog-category', 'product', 'product-category', 'brand-content', 'single-paragraph' ];
            if ( 'gemini-ai-writer-generate' === $page_slug ) {
                $allowed_types = [ 'blog-post', 'blog-category', 'single-paragraph' ];
            } elseif ( 'gemini-ai-writer-product' === $page_slug ) {
                $allowed_types = [ 'product', 'product-category', 'brand-content' ];
            }
            ?>

            <table class="form-table" role="presentation">
                <tbody>
                    <!-- فیلد انتخاب نوع محتوا (Dropdown) -->
                    <tr valign="top">
                        <th scope="row">
                            <label for="gemini_content_type"><?php _e( 'نوع محتوا', 'gemini-ai-writer' ); ?></label>
                        </th>
                        <td>
                            <?php $woocommerce_active = class_exists( 'WooCommerce' ); ?>
                            <!-- فیلد required در اینجا برای اعتبارسنجی اولیه HTML5 مفید است -->
                            <select name="gemini_content_type" id="gemini_content_type" required>
                                <option value=""><?php _e( 'انتخاب کنید...', 'gemini-ai-writer' ); ?></option>
                                <?php if ( in_array( 'blog-post', $allowed_types, true ) ) : ?>
                                    <option value="blog-post"><?php _e( 'مقاله وبلاگ', 'gemini-ai-writer' ); ?></option>
                                <?php endif; ?>
                                <?php if ( in_array( 'blog-category', $allowed_types, true ) ) : ?>
                                    <option value="blog-category"><?php _e( 'دسته بندی بلاگ', 'gemini-ai-writer' ); ?></option>
                                <?php endif; ?>
                                <?php if ( in_array( 'product', $allowed_types, true ) ) : ?>
                                    <option value="product"><?php _e( 'محصول', 'gemini-ai-writer' ); ?></option>
                                <?php endif; ?>
                                <?php if ( in_array( 'product-category', $allowed_types, true ) ) : ?>
                                    <option value="product-category"><?php _e( 'دسته بندی محصول', 'gemini-ai-writer' ); ?></option>
                                <?php endif; ?>
                                <?php if ( in_array( 'brand-content', $allowed_types, true ) ) : ?>
                                    <option value="brand-content"><?php _e( 'محتوای برند', 'gemini-ai-writer' ); ?></option>
                                <?php endif; ?>
                                <?php if ( in_array( 'single-paragraph', $allowed_types, true ) ) : ?>
                                    <option value="single-paragraph"><?php _e( 'تک پاراگراف', 'gemini-ai-writer' ); ?></option>
                                <?php endif; ?>
                            </select>
                            <p id="woocommerce-status" style="display:none;color:<?php echo $woocommerce_active ? 'green' : 'red'; ?>;font-size:smaller;">
                                <?php
                                echo $woocommerce_active
                                    ? __( 'ووکامرس به درستی روی وردپرس شما نصب است.', 'gemini-ai-writer' )
                                    : __( 'ووکامرس در وردپرس شما نصب نیست و محتوای تولید شده برای محصول به عنوان یک نوشته پیش‌نویس ذخیره می‌شود.', 'gemini-ai-writer' );
                                ?>
                            </p>
                            <p class="description"><?php _e( 'نوع محتوایی که می‌خواهید تولید کنید را انتخاب کنید.', 'gemini-ai-writer' ); ?></p>
                        </td>
                    </tr>
                </tbody>
            </table>
            <!-- بخش‌های داینامیک برای فیلدهای هر نوع محتوا -->


            <!-- گزینه‌های اضافی برای نوع محتوا: دسته‌بندی بلاگ -->
            <div id="gemini-fields-blog-category-extra" class="gemini-content-fields" style="display:none;">
                <table class="form-table" role="presentation"><tbody>
                    <tr valign="top">
                        <th scope="row"><label for="blog_category_mode"><?php _e( 'عملیات دسته‌بندی', 'gemini-ai-writer' ); ?></label></th>
                        <td>
                            <select name="blog_category_mode" id="blog_category_mode">
                                <option value="new"><?php _e( 'ایجاد دسته جدید', 'gemini-ai-writer' ); ?></option>
                                <option value="existing"><?php _e( 'افزودن به دسته‌های موجود', 'gemini-ai-writer' ); ?></option>
                            </select>
                        </td>
                    </tr>
                    <tr valign="top" class="gemini-cat-new">
                        <th scope="row"><label for="blog_category_name"><?php _e( 'نام دسته جدید', 'gemini-ai-writer' ); ?></label></th>
                        <td><input type="text" id="blog_category_name" name="blog_category_name" value="" class="regular-text" /></td>
                    </tr>
                    <tr valign="top" class="gemini-cat-new">
                        <th scope="row"><label for="blog_category_slug"><?php _e( 'نامک (اختیاری)', 'gemini-ai-writer' ); ?></label></th>
                        <td><input type="text" id="blog_category_slug" name="blog_category_slug" value="" class="regular-text" /></td>
                    </tr>
                    <tr valign="top" class="gemini-cat-new">
                        <th scope="row"><label for="blog_category_parent"><?php _e( 'دسته مادر', 'gemini-ai-writer' ); ?></label></th>
                        <td>
                            <?php
                            wp_dropdown_categories([
                                'taxonomy' => 'category',
                                'hide_empty' => false,
                                'name' => 'blog_category_parent',
                                'id'   => 'blog_category_parent',
                                'orderby' => 'name',
                                'show_option_none' => __( 'هیچ کدام', 'gemini-ai-writer' ),
                                'option_none_value' => '0',
                            ]);
                            ?>
                        </td>
                    </tr>
                    <tr valign="top" class="gemini-cat-existing">
                        <th scope="row"><label for="existing_blog_category"><?php _e( 'انتخاب دسته موجود', 'gemini-ai-writer' ); ?></label></th>
                        <td>
                            <?php
                            wp_dropdown_categories([
                                'taxonomy' => 'category',
                                'hide_empty' => false,
                                'name' => 'existing_blog_category',
                                'id'   => 'existing_blog_category',
                                'orderby' => 'name',
                                'show_option_none' => __( 'انتخاب کنید...', 'gemini-ai-writer' ),
                            ]);
                            ?>
                        </td>
                    </tr>
                </tbody></table>
</div>

            <!-- گزینه‌های اضافی برای نوع محتوا: دسته‌بندی محصول -->
            <div id="gemini-fields-product-category-extra" class="gemini-content-fields" style="display:none;">
                <table class="form-table" role="presentation"><tbody>
                    <tr valign="top">
                        <th scope="row"><label for="product_category_mode"><?php _e( 'عملیات دسته‌بندی محصول', 'gemini-ai-writer' ); ?></label></th>
                        <td>
                            <select name="product_category_mode" id="product_category_mode">
                                <option value="new"><?php _e( 'ایجاد دسته جدید', 'gemini-ai-writer' ); ?></option>
                                <option value="existing"><?php _e( 'افزودن به دسته‌های موجود', 'gemini-ai-writer' ); ?></option>
                            </select>
                        </td>
                    </tr>
                    <tr valign="top" class="gemini-prodcat-new">
                        <th scope="row"><label for="product_category_name"><?php _e( 'نام دسته جدید', 'gemini-ai-writer' ); ?></label></th>
                        <td><input type="text" id="product_category_name" name="product_category_name" class="regular-text" /></td>
                    </tr>
                    <tr valign="top" class="gemini-prodcat-new">
                        <th scope="row"><label for="product_category_slug"><?php _e( 'نامک (اختیاری)', 'gemini-ai-writer' ); ?></label></th>
                        <td><input type="text" id="product_category_slug" name="product_category_slug" class="regular-text" /></td>
                    </tr>
                    <tr valign="top" class="gemini-prodcat-new">
                        <th scope="row"><label for="product_category_parent"><?php _e( 'دسته مادر', 'gemini-ai-writer' ); ?></label></th>
                        <td>
                            <?php
                            wp_dropdown_categories([
                                'taxonomy' => 'product_cat',
                                'hide_empty' => false,
                                'name' => 'product_category_parent',
                                'id'   => 'product_category_parent',
                                'orderby' => 'name',
                                'show_option_none' => __( 'هیچ کدام', 'gemini-ai-writer' ),
                                'option_none_value' => '0',
                            ]);
                            ?>
                        </td>
                    </tr>
                    <tr valign="top" class="gemini-prodcat-existing">
                        <th scope="row"><label for="existing_product_category"><?php _e( 'انتخاب دسته موجود', 'gemini-ai-writer' ); ?></label></th>
                        <td>
                            <?php
                            wp_dropdown_categories([
                                'taxonomy' => 'product_cat',
                                'hide_empty' => false,
                                'name' => 'existing_product_category',
                                'id'   => 'existing_product_category',
                                'orderby' => 'name',
                                'show_option_none' => __( 'انتخاب کنید...', 'gemini-ai-writer' ),
                            ]);
                            ?>
                        </td>
                    </tr>
                </tbody></table>
            </div>

            <!-- فیلدهای مربوط به مقاله وبلاگ، دسته بندی بلاگ، دسته بندی محصول -->
            <!-- این بخش با JS نمایش/پنهان می‌شود -->
            <div id="gemini-fields-blog-like" class="gemini-content-fields" style="display: none;">
                 <table class="form-table" role="presentation"><tbody>
                     <tr valign="top"><th scope="row"><label for="blog_keyword_input"><?php _e( 'کلمه کلیدی', 'gemini-ai-writer' ); ?></label></th><td>
                         <!-- input برای تایپ کردن کلمه کلیدی. کلاس gemini-tag-input و data-target برای JS مدیریت برچسب‌ها -->
                         <input type="text" id="blog_keyword_input" class="regular-text gemini-tag-input" data-target="#blog_keywords_hidden" />
                         <!-- Div برای نمایش برچسب‌ها -->
                         <div class="gemini-tags-display" id="blog_keywords_display"></div>
                         <!-- Hidden input برای نگهداری کلمات کلیدی به صورت کاما جدا شده برای ارسال به سرور -->
                         <input type="hidden" name="blog_keywords" id="blog_keywords_hidden" value="" />
                         <p class="description"><?php _e( 'کلمه کلیدی اصلی را وارد کنید. می‌توانید با کاما یا Enter کلمات کلیدی بیشتری اضافه کنید.', 'gemini-ai-writer' ); ?></p>
                     </td></tr>
                     <tr valign="top"><th scope="row"><label for="blog_suggested_title"><?php _e( 'عنوان پیشنهادی (اختیاری)', 'gemini-ai-writer' ); ?></label></th><td>
                         <input type="text" id="blog_suggested_title" name="blog_suggested_title" value="" size="50" class="regular-text" />
                         <p class="description"><?php _e( 'اگر عنوان خاصی در نظر دارید، اینجا وارد کنید. در غیر این صورت، AI عنوان مناسبی پیشنهاد می‌دهد.', 'gemini-ai-writer' ); ?></p></td></tr>
                     <tr valign="top"><th scope="row"><label for="site_name"><?php _e( 'نام سایت شما (اختیاری)', 'gemini-ai-writer' ); ?></label></th><td>
                         <input type="text" id="site_name" name="site_name" value="<?php echo esc_attr( get_bloginfo('name') ); // نمایش نام سایت پیش‌فرض ?>" size="50" class="regular-text" />
                         <p class="description"><?php _e( 'نام سایت شما ممکن است برای شخصی‌سازی محتوا مفید باشد.', 'gemini-ai-writer' ); ?></p></td></tr>
                </tbody></table>
            </div>

            <!-- فیلدهای مربوط به محصول -->
             <div id="gemini-fields-product" class="gemini-content-fields" style="display: none;">
                 <table class="form-table" role="presentation"><tbody>
                     <!-- حذف ویژگی required -->
                     <tr valign="top"><th scope="row"><label for="product_name"><?php _e( 'نام محصول', 'gemini-ai-writer' ); ?></label></th><td>
                         <input type="text" id="product_name" name="product_name" value="" size="50" class="regular-text" />
                         <p class="description"><?php _e( 'نام کامل محصول مورد نظر.', 'gemini-ai-writer' ); ?></p></td></tr>
                      <!-- حذف ویژگی required -->
                     <tr valign="top"><th scope="row"><label for="brand_name"><?php _e( 'برند محصول', 'gemini-ai-writer' ); ?></label></th><td>
                         <input type="text" id="brand_name" name="brand_name" value="" size="50" class="regular-text" />
                         <p class="description"><?php _e( 'نام برند سازنده محصول.', 'gemini-ai-writer' ); ?></p></td></tr>
                     <tr valign="top">
                         <th scope="row"><label for="product_identifier"><?php _e('شناسه محصول یا SKU','gemini-ai-writer'); ?></label></th>
                         <td>
                             <input type="text" id="product_identifier" name="product_identifier" value="" class="regular-text" />
                             <p class="description"><?php _e('اگر محصولی از قبل دارید شناسه یا SKU را وارد کنید؛ در غیر این صورت می‌توانید برای محصول جدید همین جا SKU تعیین کنید.','gemini-ai-writer'); ?></p>
                         </td>
                     </tr>
                     <tr valign="top"><th scope="row"><label for="product_keyword_input"><?php _e( 'کلمه کلیدی محصول (اختیاری)', 'gemini-ai-writer' ); ?></label></th><td>
                         <input type="text" id="product_keyword_input" class="regular-text gemini-tag-input" data-target="#product_keywords_hidden" />
                          <div class="gemini-tags-display" id="product_keywords_display"></div>
                          <input type="hidden" name="product_keywords" id="product_keywords_hidden" value="" />
                         <p class="description"><?php _e( 'کلمات کلیدی مرتبط با محصول (مثلا: ویژگی‌ها، کاربردها).', 'gemini-ai-writer' ); ?></p></td></tr>
                     <tr valign="top"><th scope="row"><label for="product_site_name"><?php _e( 'نام سایت شما (اختیاری)', 'gemini-ai-writer' ); ?></label></th><td>
                         <input type="text" id="product_site_name" name="product_site_name" value="<?php echo esc_attr( get_bloginfo('name') ); ?>" size="50" class="regular-text" />
                         <p class="description"><?php _e( 'نام سایت شما ممکن است برای شخصی‌سازی محتوا مفید باشد.', 'gemini-ai-writer' ); ?></p></td></tr>
                 </tbody></table>
            </div>

             <!-- فیلدهای مربوط به محتوای برند -->
             <div id="gemini-fields-brand" class="gemini-content-fields" style="display: none;">
                 <table class="form-table" role="presentation"><tbody>
                      <!-- حذف ویژگی required -->
                     <tr valign="top"><th scope="row"><label for="brand_content_name"><?php _e( 'نام برند', 'gemini-ai-writer' ); ?></label></th><td>
                         <input type="text" id="brand_content_name" name="brand_content_name" value="" size="50" class="regular-text" />
                         <p class="description"><?php _e( 'نام برند مورد نظر.', 'gemini-ai-writer' ); ?></p></td></tr>
                      <tr valign="top"><th scope="row"><label for="brand_english_name"><?php _e( 'نام انگلیسی برند (اختیاری)', 'gemini-ai-writer' ); ?></label></th><td>
                         <input type="text" id="brand_english_name" name="brand_english_name" value="" size="50" class="regular-text" />
                         <p class="description"><?php _e( 'نام انگلیسی برند برای دقت بیشتر AI.', 'gemini-ai-writer' ); ?></p></td></tr>
                     <tr valign="top"><th scope="row"><label for="brand_site_name"><?php _e( 'نام سایت شما (اختیاری)', 'gemini-ai-writer' ); ?></label></th><td>
                         <input type="text" id="brand_site_name" name="brand_site_name" value="<?php echo esc_attr( get_bloginfo('name') ); ?>" size="50" class="regular-text" />
                         <p class="description"><?php _e( 'نام سایت شما ممکن است برای شخصی‌سازی محتوا مفید باشد.', 'gemini-ai-writer' ); ?></p></td></tr>
                     <tr valign="top">
                        <th scope="row"><label for="brand_mode"><?php _e( 'عملیات برند', 'gemini-ai-writer' ); ?></label></th>
                        <td>
                            <select name="brand_mode" id="brand_mode">
                                <option value="new"><?php _e( 'ایجاد برند جدید', 'gemini-ai-writer' ); ?></option>
                                <option value="existing"><?php _e( 'افزودن به برندهای موجود', 'gemini-ai-writer' ); ?></option>
                            </select>
                        </td>
                     </tr>
                     <?php $brand_tax = taxonomy_exists('product_brand') ? 'product_brand' : ( taxonomy_exists('pwb-brand') ? 'pwb-brand' : '' ); ?>
                     <tr valign="top" class="gemini-brand-new">
                        <th scope="row"><label for="brand_slug"><?php _e( 'نامک (اختیاری)', 'gemini-ai-writer' ); ?></label></th>
                        <td><input type="text" id="brand_slug" name="brand_slug" class="regular-text" /></td>
                     </tr>
                     <tr valign="top" class="gemini-brand-new">
                        <th scope="row"><label for="brand_parent"><?php _e( 'برند مادر', 'gemini-ai-writer' ); ?></label></th>
                        <td>
                            <?php
                            if ( $brand_tax ) {
                                wp_dropdown_categories([
                                    'taxonomy' => $brand_tax,
                                    'hide_empty' => false,
                                    'name' => 'brand_parent',
                                    'id'   => 'brand_parent',
                                    'orderby' => 'name',
                                    'show_option_none' => __( 'هیچ کدام', 'gemini-ai-writer' ),
                                    'option_none_value' => '0',
                                ]);
                            } else {
                                echo '<em>' . esc_html__( 'Brand taxonomy not found.', 'gemini-ai-writer' ) . '</em>';
                            }
                            ?>
                        </td>
                     </tr>
                     <tr valign="top" class="gemini-brand-existing">
                        <th scope="row"><label for="existing_brand"><?php _e( 'انتخاب برند موجود', 'gemini-ai-writer' ); ?></label></th>
                        <td>
                            <?php
                            if ( $brand_tax ) {
                                wp_dropdown_categories([
                                    'taxonomy' => $brand_tax,
                                    'hide_empty' => false,
                                    'name' => 'existing_brand',
                                    'id'   => 'existing_brand',
                                    'orderby' => 'name',
                                    'show_option_none' => __( 'انتخاب کنید...', 'gemini-ai-writer' ),
                                ]);
                            } else {
                                echo '<em>' . esc_html__( 'Brand taxonomy not found.', 'gemini-ai-writer' ) . '</em>';
                            }
                            ?>
                        </td>
                     </tr>
                 </tbody></table>
            </div>

             <!-- فیلدهای مربوط به تک پاراگراف -->
             <div id="gemini-fields-single-paragraph" class="gemini-content-fields" style="display: none;">
                 <table class="form-table" role="presentation"><tbody>
                      <tr valign="top"><th scope="row"><label for="paragraph_type"><?php _e( 'نوع پاراگراف (اختیاری)', 'gemini-ai-writer' ); ?></label></th><td>
                         <select name="paragraph_type" id="paragraph_type">
                              <option value=""><?php _e( 'انتخاب کنید...', 'gemini-ai-writer' ); ?></option>
                              <option value="h2"><?php _e( 'عنوان H2', 'gemini-ai-writer' ); ?></option>
                              <option value="h3"><?php _e( 'عنوان H3', 'gemini-ai-writer' ); ?></option>
                              <option value="h4"><?php _e( 'عنوان H4', 'gemini-ai-writer' ); ?></option>
                              <option value="paragraph"><?php _e( 'پاراگراف عادی', 'gemini-ai-writer' ); ?></option>
                         </select>
                         <p class="description"><?php _e( 'نوع المان HTML برای پاراگراف تولید شده.', 'gemini-ai-writer' ); ?></p></td></tr>
                       <!-- حذف ویژگی required -->
                        <tr valign="top"><th scope="row"><label for="paragraph_title"><?php _e( 'عنوان/موضوع پاراگراف', 'gemini-ai-writer' ); ?></label></th><td>
                         <input type="text" id="paragraph_title" name="paragraph_title" value="" size="50" class="regular-text" />
                         <p class="description"><?php _e( 'موضوع اصلی یا عنوانی که می‌خواهید پاراگراف در مورد آن باشد.', 'gemini-ai-writer' ); ?></p></td></tr>
                         <tr valign="top"><th scope="row"><label for="paragraph_keyword_input"><?php _e( 'کلمه کلیدی (اختیاری)', 'gemini-ai-writer' ); ?></label></th><td>
                         <input type="text" id="paragraph_keyword_input" class="regular-text gemini-tag-input" data-target="#paragraph_keywords_hidden" />
                         <div class="gemini-tags-display" id="paragraph_keywords_display"></div>
                         <input type="hidden" name="paragraph_keywords" id="paragraph_keywords_hidden" value="" />
                         <p class="description"><?php _e( 'کلمات کلیدی مرتبط با موضوع پاراگراف.', 'gemini-ai-writer' ); ?></p></td></tr>
                 </tbody></table>
            </div>

            <!-- فیلد دستورالعمل اضافی (اختیاری و عمومی) -->
            <table class="form-table" role="presentation"><tbody>
                <tr valign="top"><th scope="row"><label for="prompt_instructions"><?php _e( 'دستورالعمل اضافی (اختیاری)', 'gemini-ai-writer' ); ?></label></th><td>
                    <textarea id="prompt_instructions" name="prompt_instructions" rows="4" cols="50" class="large-text code"></textarea>
                    <p class="description"><?php _e( 'اگر دستور خاصی برای تولید محتوا دارید (مثلا: لحن دوستانه باشد، شامل فلان کلمات کلیدی باشد)، اینجا بنویسید.', 'gemini-ai-writer' ); ?></p></td></tr>
            </tbody></table>

            <input type="hidden" name="process_immediately" id="process_immediately" value="0" />
            <p class="submit">
            <?php
            // دکمه‌های ارسال فرم. با JS مدیریت می‌شوند.
            submit_button( __( 'افزودن به صف تولید', 'gemini-ai-writer' ), 'primary', 'generate_content_button', false );
            submit_button( __( 'تولید و پیش‌نویس', 'gemini-ai-writer' ), 'secondary', 'generate_and_draft_button', false );
            ?>
            </p>

            <!-- محل نمایش بازخورد پردازش در حین اجرای AJAX -->
            <div id="gemini-processing-feedback" style="margin-top: 20px; font-weight: bold;"></div>

            <div id="generated-content-area" style="margin-top:20px;"></div>

        </form>

        <?php /* ... (بقیه کدها) ... */ ?>
    </div><!-- .wrap -->
    <?php
}

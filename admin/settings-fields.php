<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

/**
 * Render the Google model and internet usage settings rows.
 */
function gemini_ai_writer_render_google_fields() {
    ?>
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
    <?php
}

/**
 * Render proxy settings and table.
 */
function gemini_ai_writer_render_proxy_fields() {
    ?>
    <tr valign="top">
        <th scope="row">
            <label for="gemini_use_proxies"><?php _e( 'استفاده از پراکسی', 'gemini-ai-writer' ); ?></label>
        </th>
        <td>
            <?php $use_proxies = get_option( 'gemini_ai_writer_use_proxies', '' ); ?>
            <label><input type="checkbox" id="gemini_use_proxies" <?php checked( $use_proxies, '1' ); ?> /> <?php _e( 'فعال', 'gemini-ai-writer' ); ?></label>
            <p class="description"><?php _e( 'اگر در ارتباط با API مشکل داشتید این تنظیمات را فعال کنید.', 'gemini-ai-writer' ); ?></p>
            <button type="button" class="button" id="gemini-proxy-update-btn"><?php _e( 'بروزرسانی فهرست', 'gemini-ai-writer' ); ?></button>
            <span id="gemini-proxy-update-status"></span>
            <?php $proxy_list = (array) get_option( 'gemini_ai_writer_proxy_list', [] );
                  $selected_proxy = get_option( 'gemini_ai_writer_selected_proxy', '' ); ?>
            <table class="widefat" id="gemini-proxy-table" style="margin-top:10px;">
                <thead>
                <tr><th><?php _e( 'انتخاب', 'gemini-ai-writer' ); ?></th><th>Proxy</th><th><?php _e( 'تست', 'gemini-ai-writer' ); ?></th></tr>
                </thead>
                <tbody>
                <?php foreach ( $proxy_list as $proxy ) : ?>
                    <tr>
                        <td><input type="radio" name="gemini_selected_proxy" value="<?php echo esc_attr( $proxy ); ?>" <?php checked( $proxy, $selected_proxy ); ?> /></td>
                        <td><?php echo esc_html( $proxy ); ?></td>
                        <td><button type="button" class="button gemini-test-proxy-btn" data-proxy="<?php echo esc_attr( $proxy ); ?>"><?php _e( 'تست', 'gemini-ai-writer' ); ?></button> <span class="gemini-proxy-status"></span></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </td>
    </tr>
    <?php
}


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


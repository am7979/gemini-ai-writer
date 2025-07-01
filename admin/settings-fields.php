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
function gemini_ai_writer_render_dns_fields() {
    $dns_enabled  = get_option( 'gemini_ai_writer_dns_enabled', 'disabled' );
    $mode          = get_option( 'gemini_ai_writer_dns_mode', 'servers' );
    $servers_saved = get_option( 'gemini_ai_writer_dns_servers', '' );
    $doh_url       = get_option( 'gemini_ai_writer_doh_url', '' );
    $nslookup_dns  = get_option( 'gemini_ai_writer_nslookup_dns', '' );
    list( $dns1_val, $dns2_val ) = array_pad( explode( ',', $servers_saved ), 2, '' );
    $dns_check = gemini_ai_writer_dns_requirements_met();
    $btn_disabled = is_wp_error( $dns_check ) ? ' disabled="disabled"' : '';
    ?>
    <tr valign="top">
        <th scope="row">
            <label for="gemini_dns_enabled"><?php _e( 'استفاده از DNS سفارشی', 'gemini-ai-writer' ); ?></label>
        </th>
        <td>
            <select name="gemini_dns_enabled" id="gemini_dns_enabled">
                <option value="enabled" <?php selected( $dns_enabled, 'enabled' ); ?>><?php _e( 'فعال', 'gemini-ai-writer' ); ?></option>
                <option value="disabled" <?php selected( $dns_enabled, 'disabled' ); ?>><?php _e( 'غیرفعال', 'gemini-ai-writer' ); ?></option>
            </select>
            <div id="gemini-dns-settings" style="<?php echo ( 'enabled' === $dns_enabled ) ? '' : 'display:none;'; ?>">
                <select id="gemini_dns_mode">
                    <option value="servers" <?php selected( $mode, 'servers' ); ?>><?php _e( 'DNS Servers', 'gemini-ai-writer' ); ?></option>
                    <option value="doh" <?php selected( $mode, 'doh' ); ?>><?php _e( 'DNS over HTTPS', 'gemini-ai-writer' ); ?></option>
                    <option value="resolve" <?php selected( $mode, 'resolve' ); ?>><?php _e( 'Resolve', 'gemini-ai-writer' ); ?></option>
                </select>
                <div id="gemini-dns-mode-servers" style="<?php echo ( 'servers' === $mode ) ? '' : 'display:none;'; ?>">
                    <?php
                    $presets = [
                        '178.22.122.100,185.51.200.2' => 'Shecan',
                        '10.202.10.202,10.202.10.102' => '403',
                        '185.55.226.26,185.55.225.25' => 'Begzar',
                        '78.157.42.100,78.157.42.101' => 'Electro',
                        'custom' => __( 'سفارشی', 'gemini-ai-writer' ),
                    ];
                    $current = $servers_saved;
                    if ( ! array_key_exists( $current, $presets ) && 'enabled' === $dns_enabled ) {
                        $current = 'custom';
                    }
                    ?>
                    <select id="gemini_dns_preset_select">
                        <?php
                        foreach ( $presets as $val => $label ) {
                            echo '<option value="' . esc_attr( $val ) . '"' . selected( $current, $val, false ) . '>' . esc_html( $label ) . '</option>';
                        }
                        ?>
                    </select>
                    <div id="gemini-dns-custom" style="<?php echo ( 'custom' === $current ) ? '' : 'display:none;'; ?>">
                        <input type="text" id="gemini_dns_custom_1" value="<?php echo esc_attr( $dns1_val ); ?>" class="regular-text" placeholder="DNS1" />
                        <input type="text" id="gemini_dns_custom_2" value="<?php echo esc_attr( $dns2_val ); ?>" class="regular-text" placeholder="DNS2" />
                    </div>
                </div>
                <div id="gemini-dns-mode-doh" style="<?php echo ( 'doh' === $mode ) ? '' : 'display:none;'; ?>">
                    <input type="text" id="gemini_doh_url" value="<?php echo esc_attr( $doh_url ); ?>" class="regular-text" placeholder="https://dns.example.com/dns-query" />
                </div>
                <div id="gemini-dns-mode-resolve" style="<?php echo ( 'resolve' === $mode ) ? '' : 'display:none;'; ?>">
                    <input type="text" id="gemini_nslookup_dns" value="<?php echo esc_attr( $nslookup_dns ); ?>" class="regular-text" placeholder="8.8.8.8" />
                </div>
                <button type="button" class="button" id="gemini-test-dns-btn"<?php echo $btn_disabled; ?>><?php _e( 'تست DNS', 'gemini-ai-writer' ); ?></button>
                <span id="gemini-test-dns-status"></span>
            </div>
            <p class="description"><?php _e( 'اگر تست API با خطا مواجه شد، این گزینه را فعال کنید و یکی از DNS‌ها را انتخاب نمایید.', 'gemini-ai-writer' ); ?></p>
            <?php
            $status_color = 'green';
            $status_msg   = __( 'سرور شما از cURL و قابلیت DNS سفارشی پشتیبانی می‌کند.', 'gemini-ai-writer' );
            if ( is_wp_error( $dns_check ) ) {
                $status_msg   = $dns_check->get_error_message();
                $status_color = ( 'curl_missing' === $dns_check->get_error_code() ) ? 'red' : 'orange';
            }
            echo '<p class="description" style="color:' . esc_attr( $status_color ) . ';">' . esc_html( $status_msg ) . '</p>';
            ?>
        </td>
    </tr>
    <?php
}


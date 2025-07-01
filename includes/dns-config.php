<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

// includes/dns-config.php

/**
 * Retrieve DNS servers configuration.
 *
 * Priority: constant GEMINI_AI_WRITER_DNS_SERVERS, then plugin options.
 *
 * @return string Comma separated DNS servers or empty string.
 */
function gemini_ai_writer_get_dns_servers() {
    if ( defined( 'GEMINI_AI_WRITER_DNS_SERVERS' ) ) {
        return GEMINI_AI_WRITER_DNS_SERVERS;
    }
    $enabled = get_option( 'gemini_ai_writer_dns_enabled', 'disabled' );
    if ( 'enabled' !== $enabled ) {
        return '';
    }
    return get_option( 'gemini_ai_writer_dns_servers', '' );
}

/**
 * Apply DNS settings to cURL handle for WordPress HTTP requests.
 *
 * @param resource $handle      cURL handle.
 * @param array    $parsed_args Request arguments.
 * @param string   $url         Request URL.
 */
function gemini_ai_writer_set_dns_servers( $handle, $parsed_args, $url ) {
    $servers = gemini_ai_writer_get_dns_servers();
    if ( $servers ) {
        curl_setopt( $handle, CURLOPT_DNS_SERVERS, $servers );
        if ( defined( 'GEMINI_AI_WRITER_DEBUG' ) && GEMINI_AI_WRITER_DEBUG ) {
            gemini_ai_writer_log_message( 'Apply DNS: ' . $servers );
        }
    }
}
add_action( 'http_api_curl', 'gemini_ai_writer_set_dns_servers', 10, 3 );

/**
 * Check if cURL and custom DNS option are available.
 *
 * @return true|WP_Error True when requirements met or WP_Error otherwise.
 */
function gemini_ai_writer_dns_requirements_met() {
    if ( ! function_exists( 'curl_version' ) ) {
        return new WP_Error(
            'curl_missing',
            __( 'برای استفاده از DNS سفارشی لازم است افزونه cURL بر روی سرور فعال باشد.', 'gemini-ai-writer' )
        );
    }
    if ( ! defined( 'CURLOPT_DNS_SERVERS' ) ) {
        return new WP_Error(
            'curlopt_missing',
            __( 'نسخه فعلی cURL از قابلیت تنظیم DNS سفارشی پشتیبانی نمی‌کند.', 'gemini-ai-writer' )
        );
    }
    return true;
}

/**
 * Ensure cURL transport is used when custom DNS is configured.
 */
function gemini_ai_writer_force_curl_for_dns( $transports ) {
    if ( gemini_ai_writer_get_dns_servers() ) {
        if ( defined( 'GEMINI_AI_WRITER_DEBUG' ) && GEMINI_AI_WRITER_DEBUG ) {
            gemini_ai_writer_log_message( 'Forcing cURL transport for custom DNS' );
        }
        return [ 'curl' ];
    }
    return $transports;
}

/**
 * Check cURL availability and register transport filter or admin notice.
 */
function gemini_ai_writer_dns_init() {
    if ( ! gemini_ai_writer_get_dns_servers() ) {
        return;
    }

    $check = gemini_ai_writer_dns_requirements_met();
    if ( is_wp_error( $check ) ) {
        if ( is_admin() && gemini_ai_writer_user_can() ) {
            $msg = $check->get_error_message();
            add_action( 'admin_notices', function() use ( $msg ) {
                echo '<div class="notice notice-error"><p>' . esc_html( $msg ) . '</p></div>';
            } );
        }
        return;
    }

    add_filter( 'http_api_transports', 'gemini_ai_writer_force_curl_for_dns' );
}
add_action( 'init', 'gemini_ai_writer_dns_init' );

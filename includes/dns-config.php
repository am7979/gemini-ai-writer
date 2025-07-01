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

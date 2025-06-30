<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

// includes/dns-config.php

/**
 * DNS servers used for plugin HTTP requests.
 * Override by defining GEMINI_AI_WRITER_DNS_SERVERS in wp-config.php.
 */
if ( ! defined( 'GEMINI_AI_WRITER_DNS_SERVERS' ) ) {
    define( 'GEMINI_AI_WRITER_DNS_SERVERS', '78.157.42.100,78.157.42.101' );
}

/**
 * Apply DNS settings to cURL handle for WordPress HTTP requests.
 *
 * @param resource $handle      cURL handle.
 * @param array    $parsed_args Request arguments.
 * @param string   $url         Request URL.
 */
function gemini_ai_writer_set_dns_servers( $handle, $parsed_args, $url ) {
    if ( defined( 'GEMINI_AI_WRITER_DNS_SERVERS' ) && GEMINI_AI_WRITER_DNS_SERVERS ) {
        curl_setopt( $handle, CURLOPT_DNS_SERVERS, GEMINI_AI_WRITER_DNS_SERVERS );
    }
}
add_action( 'http_api_curl', 'gemini_ai_writer_set_dns_servers', 10, 3 );

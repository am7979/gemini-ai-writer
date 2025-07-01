<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

// includes/dns-config.php

/**
 * Retrieve DNS servers configuration.
 *
 * Priority: constant GEMINI_AI_WRITER_DNS_SERVERS, then plugin options.
 * Used for "servers" or "resolve" modes.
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
 * Retrieve configured DNS mode.
 *
 * @return string DNS mode.
 */
function gemini_ai_writer_get_dns_mode() {
    if ( defined( 'GEMINI_AI_WRITER_DNS_MODE' ) ) {
        return GEMINI_AI_WRITER_DNS_MODE;
    }
    $enabled = get_option( 'gemini_ai_writer_dns_enabled', 'disabled' );
    if ( 'enabled' !== $enabled ) {
        return 'servers';
    }
    $mode = get_option( 'gemini_ai_writer_dns_mode', 'servers' );
    if ( ! in_array( $mode, [ 'servers', 'doh', 'resolve' ], true ) ) {
        $mode = 'servers';
    }
    return $mode;
}

/**
 * Get DoH URL if configured.
 *
 * @return string
 */
function gemini_ai_writer_get_doh_url() {
    if ( defined( 'GEMINI_AI_WRITER_DOH_URL' ) ) {
        return GEMINI_AI_WRITER_DOH_URL;
    }
    return get_option( 'gemini_ai_writer_doh_url', '' );
}

/**
 * Get DNS server used by nslookup for resolve mode.
 *
 * @return string
 */
function gemini_ai_writer_get_nslookup_dns() {
    if ( defined( 'GEMINI_AI_WRITER_NSLOOKUP_DNS' ) ) {
        return GEMINI_AI_WRITER_NSLOOKUP_DNS;
    }
    return get_option( 'gemini_ai_writer_nslookup_dns', '' );
}

/**
 * Apply DNS settings to cURL handle for WordPress HTTP requests.
 *
 * @param resource $handle      cURL handle.
 * @param array    $parsed_args Request arguments.
 * @param string   $url         Request URL.
 */
function gemini_ai_writer_set_dns_servers( $handle, $parsed_args, $url ) {
    $mode = gemini_ai_writer_get_dns_mode();
    if ( 'servers' === $mode ) {
        $servers = gemini_ai_writer_get_dns_servers();
        if ( $servers ) {
            curl_setopt( $handle, CURLOPT_DNS_SERVERS, $servers );
            if ( defined( 'GEMINI_AI_WRITER_DEBUG' ) && GEMINI_AI_WRITER_DEBUG ) {
                gemini_ai_writer_log_message( 'Apply DNS servers: ' . $servers );
            }
        }
    } elseif ( 'doh' === $mode ) {
        $doh_url = gemini_ai_writer_get_doh_url();
        if ( $doh_url && defined( 'CURLOPT_DOH_URL' ) ) {
            curl_setopt( $handle, CURLOPT_DOH_URL, $doh_url );
            if ( defined( 'GEMINI_AI_WRITER_DEBUG' ) && GEMINI_AI_WRITER_DEBUG ) {
                gemini_ai_writer_log_message( 'Apply DoH URL: ' . $doh_url );
            }
        }
    } elseif ( 'resolve' === $mode ) {
        $dns_server = gemini_ai_writer_get_nslookup_dns();
        $host = parse_url( $url, PHP_URL_HOST );
        $scheme = parse_url( $url, PHP_URL_SCHEME );
        if ( $host && $dns_server && defined( 'CURLOPT_RESOLVE' ) ) {
            $port = ( 'https' === $scheme ) ? 443 : 80;
            $cmd  = 'nslookup ' . escapeshellarg( $host ) . ' ' . escapeshellarg( $dns_server );
            @exec( $cmd, $output, $ret );
            if ( 0 === $ret ) {
                $ip = '';
                foreach ( $output as $line ) {
                    if ( preg_match( '/^Address:\s*([0-9a-fA-F\.:]+)/', trim( $line ), $m ) ) {
                        $ip = $m[1];
                        break;
                    }
                }
                if ( $ip ) {
                    curl_setopt( $handle, CURLOPT_RESOLVE, [ "$host:$port:$ip" ] );
                    curl_setopt( $handle, CURLOPT_HTTPHEADER, [ 'Host: ' . $host ] );
                    if ( defined( 'GEMINI_AI_WRITER_DEBUG' ) && GEMINI_AI_WRITER_DEBUG ) {
                        gemini_ai_writer_log_message( "Resolve $host to $ip via $dns_server" );
                    }
                }
            }
        }
    }
}
add_action( 'http_api_curl', 'gemini_ai_writer_set_dns_servers', 10, 3 );

/**
 * Check if cURL and custom DNS option are available.
 *
 * @return true|WP_Error True when requirements met or WP_Error otherwise.
 */
function gemini_ai_writer_dns_requirements_met( $mode = null ) {
    if ( ! function_exists( 'curl_version' ) ) {
        return new WP_Error(
            'curl_missing',
            __( 'برای استفاده از DNS سفارشی لازم است افزونه cURL بر روی سرور فعال باشد.', 'gemini-ai-writer' )
        );
    }
    if ( null === $mode ) {
        $mode = gemini_ai_writer_get_dns_mode();
    }
    if ( 'servers' === $mode ) {
        if ( ! defined( 'CURLOPT_DNS_SERVERS' ) ) {
            return new WP_Error(
                'curlopt_missing',
                __( 'نسخه فعلی cURL از قابلیت تنظیم DNS سفارشی پشتیبانی نمی‌کند.', 'gemini-ai-writer' )
            );
        }
    } elseif ( 'doh' === $mode ) {
        if ( ! defined( 'CURLOPT_DOH_URL' ) ) {
            return new WP_Error(
                'curlopt_missing',
                __( 'cURL در این سرور از DNS over HTTPS پشتیبانی نمی‌کند.', 'gemini-ai-writer' )
            );
        }
    } elseif ( 'resolve' === $mode ) {
        if ( ! defined( 'CURLOPT_RESOLVE' ) ) {
            return new WP_Error(
                'curlopt_missing',
                __( 'cURL در این سرور از گزینه RESOLVE پشتیبانی نمی‌کند.', 'gemini-ai-writer' )
            );
        }
    }
    return true;
}

/**
 * Ensure cURL transport is used when custom DNS is configured.
 */
function gemini_ai_writer_force_curl_for_dns( $transports ) {
    if ( 'enabled' === get_option( 'gemini_ai_writer_dns_enabled', 'disabled' ) ) {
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
    if ( 'enabled' !== get_option( 'gemini_ai_writer_dns_enabled', 'disabled' ) ) {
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

<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

function gemini_ai_writer_get_crypto_key() {
    return hash( 'sha256', AUTH_KEY . SECURE_AUTH_KEY );
}

function gemini_ai_writer_get_crypto_iv() {
    return substr( hash( 'sha256', LOGGED_IN_KEY . NONCE_KEY ), 0, 16 );
}

function gemini_ai_writer_encrypt( $plain_text ) {
    if ( ! function_exists( 'openssl_encrypt' ) ) {
        if ( defined( 'GEMINI_AI_WRITER_DEBUG' ) && GEMINI_AI_WRITER_DEBUG ) {
            gemini_ai_writer_log_message( 'OpenSSL extension missing: cannot encrypt API key.' );
        }
        if ( is_admin() && current_user_can( 'manage_options' ) ) {
            add_action( 'admin_notices', function() {
                echo '<div class="notice notice-error"><p>';
                echo __( 'برای رمزنگاری کلید API نیاز به افزونه OpenSSL است.', 'gemini-ai-writer' );
                echo '</p></div>';
            } );
        }
        return '';
    }

    $key = gemini_ai_writer_get_crypto_key();
    $iv  = gemini_ai_writer_get_crypto_iv();
    $encrypted = openssl_encrypt( $plain_text, 'AES-256-CBC', $key, 0, $iv );
    return base64_encode( $encrypted );
}

function gemini_ai_writer_decrypt( $encrypted_text ) {
    if ( ! function_exists( 'openssl_encrypt' ) ) {
        if ( defined( 'GEMINI_AI_WRITER_DEBUG' ) && GEMINI_AI_WRITER_DEBUG ) {
            gemini_ai_writer_log_message( 'OpenSSL extension missing: cannot decrypt API key.' );
        }
        if ( is_admin() && current_user_can( 'manage_options' ) ) {
            add_action( 'admin_notices', function() {
                echo '<div class="notice notice-error"><p>';
                echo __( 'برای رمزنگاری کلید API نیاز به افزونه OpenSSL است.', 'gemini-ai-writer' );
                echo '</p></div>';
            } );
        }
        return '';
    }

    $key = gemini_ai_writer_get_crypto_key();
    $iv  = gemini_ai_writer_get_crypto_iv();
    $decrypted = openssl_decrypt( base64_decode( $encrypted_text ), 'AES-256-CBC', $key, 0, $iv );
    return $decrypted !== false ? $decrypted : '';
}

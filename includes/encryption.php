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
    $key = gemini_ai_writer_get_crypto_key();
    $iv  = gemini_ai_writer_get_crypto_iv();
    $encrypted = openssl_encrypt( $plain_text, 'AES-256-CBC', $key, 0, $iv );
    return base64_encode( $encrypted );
}

function gemini_ai_writer_decrypt( $encrypted_text ) {
    $key = gemini_ai_writer_get_crypto_key();
    $iv  = gemini_ai_writer_get_crypto_iv();
    $decrypted = openssl_decrypt( base64_decode( $encrypted_text ), 'AES-256-CBC', $key, 0, $iv );
    return $decrypted !== false ? $decrypted : '';
}

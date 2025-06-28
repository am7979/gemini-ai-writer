<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function gemini_ai_writer_log_message( $msg ) {
    if ( defined( 'GEMINI_AI_WRITER_DEBUG' ) && GEMINI_AI_WRITER_DEBUG && get_option( 'gemini_ai_writer_enable_logs', false ) ) {
        $file = defined( 'GEMINI_AI_WRITER_LOG_FILE' ) ? GEMINI_AI_WRITER_LOG_FILE : WP_CONTENT_DIR . '/gemini-ai-writer.log';
        if ( ! is_string( $msg ) ) {
            $msg = print_r( $msg, true );
        }
        $time = date( 'Y-m-d H:i:s' );
        error_log( "[$time] $msg\n", 3, $file );
    }
}

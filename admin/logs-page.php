<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function gemini_ai_writer_render_logs_page() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( __( 'You do not have permission to perform this action.', 'gemini-ai-writer' ) );
    }
    echo '<div class="wrap">';
    echo '<h1>' . esc_html__( 'Gemini AI Writer Logs', 'gemini-ai-writer' ) . '</h1>';
    if ( ! defined( 'GEMINI_AI_WRITER_DEBUG' ) || ! GEMINI_AI_WRITER_DEBUG ) {
        echo '<p>' . esc_html__( 'Debug mode is not active.', 'gemini-ai-writer' ) . '</p>';
        echo '</div>';
        return;
    }
    $file = defined( 'GEMINI_AI_WRITER_LOG_FILE' ) ? GEMINI_AI_WRITER_LOG_FILE : WP_CONTENT_DIR . '/gemini-ai-writer.log';
    if ( file_exists( $file ) ) {
        $lines = file( $file, FILE_IGNORE_NEW_LINES );
        $last_lines = array_slice( $lines, -100 );
        echo '<pre style="background:#fff;border:1px solid #ccc;padding:10px;max-height:500px;overflow:auto;">' . esc_html( implode( "\n", $last_lines ) ) . '</pre>';
    } else {
        echo '<p>' . esc_html__( 'Log file not found.', 'gemini-ai-writer' ) . '</p>';
    }
    echo '</div>';
}
?>

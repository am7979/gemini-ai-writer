<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function gemini_ai_writer_render_logs_page() {
    if ( ! gemini_ai_writer_user_can() ) {
        wp_die( __( 'You do not have permission to perform this action.', 'gemini-ai-writer' ) );
    }

    echo '<div class="wrap">';
    echo '<h1>' . esc_html__( 'لاگ‌های محتواکاو', 'gemini-ai-writer' ) . '</h1>';

    if ( isset( $_GET['deleted'] ) ) {
        echo '<div class="updated notice is-dismissible"><p>' . esc_html__( 'لاگ حذف شد.', 'gemini-ai-writer' ) . '</p></div>';
    }

    if ( ! defined( 'GEMINI_AI_WRITER_DEBUG' ) || ! GEMINI_AI_WRITER_DEBUG ) {
        echo '<p>' . esc_html__( 'حالت دیباگ فعال نیست.', 'gemini-ai-writer' ) . '</p>';
        echo '</div>';
        return;
    }

    $file = defined( 'GEMINI_AI_WRITER_LOG_FILE' ) ? GEMINI_AI_WRITER_LOG_FILE : WP_CONTENT_DIR . '/gemini-ai-writer.log';

    if ( file_exists( $file ) ) {
        $lines      = file( $file, FILE_IGNORE_NEW_LINES );
        $last_lines = array_slice( $lines, -100 );

        $download_url = wp_nonce_url( admin_url( 'admin-post.php?action=gemini_download_log' ), 'gemini_download_log' );
        $delete_url   = wp_nonce_url( admin_url( 'admin-post.php?action=gemini_delete_log' ), 'gemini_delete_log' );

        echo '<div class="gemini-log-actions" style="margin-bottom:10px;">';
        echo '<button type="button" class="button" id="gemini-log-copy">' . esc_html__( 'کپی لاگ', 'gemini-ai-writer' ) . '</button> ';
        echo '<a href="' . esc_url( $download_url ) . '" class="button" id="gemini-log-download">' . esc_html__( 'ذخیره لاگ', 'gemini-ai-writer' ) . '</a> ';
        echo '<a href="' . esc_url( $delete_url ) . '" class="button" id="gemini-log-delete">' . esc_html__( 'حذف لاگ', 'gemini-ai-writer' ) . '</a>';
        echo '</div>';

        echo '<pre id="gemini-log-content" style="background:#fff;border:1px solid #ccc;padding:10px;max-height:500px;overflow:auto;">' . esc_html( implode( "\n", $last_lines ) ) . '</pre>';
    } else {
        echo '<p>' . esc_html__( 'فایل لاگ پیدا نشد.', 'gemini-ai-writer' ) . '</p>';
    }

    echo '</div>';
}

function gemini_ai_writer_download_log() {
    if ( ! gemini_ai_writer_user_can() ) {
        wp_die( __( 'You do not have permission to perform this action.', 'gemini-ai-writer' ) );
    }

    check_admin_referer( 'gemini_download_log' );

    $file = defined( 'GEMINI_AI_WRITER_LOG_FILE' ) ? GEMINI_AI_WRITER_LOG_FILE : WP_CONTENT_DIR . '/gemini-ai-writer.log';
    if ( file_exists( $file ) ) {
        $hash     = substr( md5( wp_rand() . microtime() ), 0, 4 );
        $filename = 'mohtavakav_log_' . $hash . '.txt';
        header( 'Content-Type: text/plain' );
        header( 'Content-Disposition: attachment; filename=' . $filename );
        readfile( $file );
        exit;
    }
    wp_redirect( admin_url( 'admin.php?page=gemini-ai-writer-logs' ) );
    exit;
}
add_action( 'admin_post_gemini_download_log', 'gemini_ai_writer_download_log' );

function gemini_ai_writer_delete_log() {
    if ( ! gemini_ai_writer_user_can() ) {
        wp_die( __( 'You do not have permission to perform this action.', 'gemini-ai-writer' ) );
    }

    check_admin_referer( 'gemini_delete_log' );

    $file = defined( 'GEMINI_AI_WRITER_LOG_FILE' ) ? GEMINI_AI_WRITER_LOG_FILE : WP_CONTENT_DIR . '/gemini-ai-writer.log';
    if ( file_exists( $file ) ) {
        file_put_contents( $file, '' );
    }
    wp_redirect( admin_url( 'admin.php?page=gemini-ai-writer-logs&deleted=1' ) );
    exit;
}
add_action( 'admin_post_gemini_delete_log', 'gemini_ai_writer_delete_log' );
?>

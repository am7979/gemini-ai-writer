<?php
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

// Delete plugin options.
$options = [
    'gemini_ai_writer_api_key',
    'gemini_ai_writer_roles_with_cap',
    'gemini_ai_writer_ai_provider',
    'gemini_ai_writer_google_model',
    'gemini_ai_writer_internet_usage',
    'gemini_ai_writer_temperature',
    'gemini_ai_writer_top_k',
    'gemini_ai_writer_top_p',
    'gemini_ai_writer_max_output_tokens',
];
foreach ( $options as $option ) {
    delete_option( $option );
    delete_site_option( $option );
}

// Delete instruction options and transients.
global $wpdb;
if ( isset( $wpdb ) ) {
    $instruction_options = $wpdb->get_col( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE 'gemini_ai_writer_instruction_%'" );
    foreach ( $instruction_options as $option_name ) {
        delete_option( $option_name );
        delete_site_option( $option_name );
    }

    $transients = $wpdb->get_col( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE '_transient_gemini_instruction_%' OR option_name LIKE '_transient_timeout_gemini_instruction_%'" );
    foreach ( $transients as $transient_name ) {
        $key = str_replace( [ '_transient_timeout_', '_transient_' ], '', $transient_name );
        delete_transient( $key );
    }
}

// Remove rate limit transients.
delete_transient( 'gemini_ai_writer_minute_count' );
delete_transient( 'gemini_ai_writer_daily_count' );

// Remove custom capability from all roles.
if ( function_exists( 'get_editable_roles' ) ) {
    foreach ( array_keys( get_editable_roles() ) as $role_key ) {
        $role = get_role( $role_key );
        if ( $role && $role->has_cap( 'manage_gemini_ai_writer' ) ) {
            $role->remove_cap( 'manage_gemini_ai_writer' );
        }
    }
}

// Delete custom post type entries.
$queue_posts = get_posts([
    'post_type'   => 'gemini_queue_item',
    'post_status' => 'any',
    'numberposts' => -1,
    'fields'      => 'ids',
]);
foreach ( $queue_posts as $post_id ) {
    wp_delete_post( $post_id, true );
}


<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Define custom capability constant.
if ( ! defined( 'GEMINI_AI_WRITER_CAPABILITY' ) ) {
    define( 'GEMINI_AI_WRITER_CAPABILITY', 'manage_gemini_ai_writer' );
}

/**
 * Check whether a user can manage Gemini AI Writer.
 *
 * @param int|false $user_id Optional user ID. Defaults to current user.
 * @return bool
 */
function gemini_ai_writer_user_can( $user_id = false ) {
    $user_id = $user_id ? $user_id : get_current_user_id();
    return user_can( $user_id, 'manage_options' ) || user_can( $user_id, GEMINI_AI_WRITER_CAPABILITY );
}

/**
 * Sync custom capability across roles.
 *
 * @param array $roles Role slugs to grant capability.
 */
function gemini_ai_writer_sync_roles( array $roles ) {
    global $wp_roles;
    if ( empty( $wp_roles ) ) {
        $wp_roles = wp_roles();
    }
    foreach ( $wp_roles->role_objects as $slug => $role ) {
        if ( in_array( $slug, $roles, true ) ) {
            $role->add_cap( GEMINI_AI_WRITER_CAPABILITY );
        } else {
            $role->remove_cap( GEMINI_AI_WRITER_CAPABILITY );
        }
    }
}

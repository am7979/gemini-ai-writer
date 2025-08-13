<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

if ( ! defined( 'GEMINI_AI_WRITER_CAPABILITY' ) ) {
    define( 'GEMINI_AI_WRITER_CAPABILITY', 'manage_gemini_ai_writer' );
}

function gemini_ai_writer_user_can() {
    return current_user_can( 'manage_options' ) || current_user_can( GEMINI_AI_WRITER_CAPABILITY );
}

function gemini_ai_writer_get_roles_with_cap() {
    $roles = get_option( 'gemini_ai_writer_roles_with_cap', [ 'administrator' ] );
    if ( ! is_array( $roles ) ) {
        $roles = [ 'administrator' ];
    }
    return array_map( 'sanitize_key', $roles );
}

function gemini_ai_writer_sync_role_caps( $roles ) {
    $all_roles = wp_roles()->roles;
    foreach ( $all_roles as $role_key => $role_info ) {
        $role = get_role( $role_key );
        if ( ! $role ) {
            continue;
        }
        if ( in_array( $role_key, $roles, true ) ) {
            $role->add_cap( GEMINI_AI_WRITER_CAPABILITY );
        } else {
            $role->remove_cap( GEMINI_AI_WRITER_CAPABILITY );
        }
    }
}

function gemini_ai_writer_activate_capability() {
    $admin = get_role( 'administrator' );
    if ( $admin && ! $admin->has_cap( GEMINI_AI_WRITER_CAPABILITY ) ) {
        $admin->add_cap( GEMINI_AI_WRITER_CAPABILITY );
    }
    $roles = gemini_ai_writer_get_roles_with_cap();
    if ( empty( $roles ) ) {
        $roles = [ 'administrator' ];
        update_option( 'gemini_ai_writer_roles_with_cap', $roles );
    }
    gemini_ai_writer_sync_role_caps( $roles );
}

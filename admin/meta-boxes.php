<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

// admin/meta-boxes.php

/**
 * Register meta boxes with a button for AI generation.
 * The button is also injected into the submit box when using
 * the Classic editor.
 *
 * @param string  $post_type Current post type.
 * @param WP_Post $post      Current post object.
 */
function gemini_ai_writer_register_button_metabox( $post_type, $post ) {
    if ( ! in_array( $post_type, [ 'post', 'product' ], true ) ) {
        return;
    }

    if ( function_exists( 'use_block_editor_for_post_type' ) && ! use_block_editor_for_post_type( $post_type ) ) {
        // Classic editor: only inject the button into the submit box.
        add_action( 'post_submitbox_misc_actions', 'gemini_ai_writer_submitbox_button' );
    } else {
        // Block editor: show a dedicated meta box with the button.
        add_meta_box(
            'gemini_ai_writer_button',
            __( 'تولید محتوا با AI', 'gemini-ai-writer' ),
            'gemini_ai_writer_render_button_metabox',
            $post_type,
            'side',
            'high'
        );
    }
}
add_action( 'add_meta_boxes', 'gemini_ai_writer_register_button_metabox', 10, 2 );

/**
 * Output the button inside the custom meta box.
 *
 * @param WP_Post $post Current post object.
 */
function gemini_ai_writer_render_button_metabox( $post ) {
    $type = ( 'product' === $post->post_type ) ? 'product' : 'blog-post';
    echo '<button type="button" class="button gemini-ai-open-modal" data-content-type="' . esc_attr( $type ) . '">' . esc_html__( 'تولید محتوا با AI', 'gemini-ai-writer' ) . '</button>';
}

/**
 * Inject button into submitdiv for the Classic editor.
 */
function gemini_ai_writer_submitbox_button() {
    $screen = get_current_screen();
    if ( ! $screen || ! in_array( $screen->post_type, [ 'post', 'product' ], true ) ) {
        return;
    }
    $type = ( 'product' === $screen->post_type ) ? 'product' : 'blog-post';
    echo '<div class="misc-pub-section"><button type="button" class="button gemini-ai-open-modal" data-content-type="' . esc_attr( $type ) . '">' . esc_html__( 'تولید محتوا با AI', 'gemini-ai-writer' ) . '</button></div>';
}

/**
 * Add AI generation button to taxonomy edit forms.
 *
 * @param WP_Term $term The term being edited.
 */
function gemini_ai_writer_term_edit_button( $term ) {
    $taxonomy = $term->taxonomy;
    $map      = [
        'category'      => 'blog-category',
        'product_cat'   => 'product-category',
        'product_brand' => 'brand-content',
        'pwb-brand'     => 'brand-content',
    ];

    if ( ! isset( $map[ $taxonomy ] ) ) {
        return;
    }

    $content_type = $map[ $taxonomy ];
    echo '<tr class="form-field"><th scope="row"></th><td><button type="button" class="button gemini-ai-open-modal" data-content-type="' . esc_attr( $content_type ) . '">' . esc_html__( 'تولید محتوا با AI', 'gemini-ai-writer' ) . '</button></td></tr>';
}

add_action( 'category_edit_form_fields', 'gemini_ai_writer_term_edit_button' );
add_action( 'product_cat_edit_form_fields', 'gemini_ai_writer_term_edit_button' );
if ( taxonomy_exists( 'product_brand' ) ) {
    add_action( 'product_brand_edit_form_fields', 'gemini_ai_writer_term_edit_button' );
}
if ( taxonomy_exists( 'pwb-brand' ) ) {
    add_action( 'pwb-brand_edit_form_fields', 'gemini_ai_writer_term_edit_button' );
}

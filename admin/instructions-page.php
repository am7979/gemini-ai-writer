<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

/**
 * Returns the list of instruction slugs and their labels.
 *
 * @return array
 */
function gemini_ai_writer_instruction_slugs() {
    return [
        'blog-post'        => __( 'مقاله بلاگ', 'gemini-ai-writer' ),
        'blog-category'    => __( 'دسته بندی بلاگ', 'gemini-ai-writer' ),
        'product'          => __( 'محصول', 'gemini-ai-writer' ),
        'product-category' => __( 'دسته بندی محصول', 'gemini-ai-writer' ),
        'brand-content'    => __( 'محتوای برند', 'gemini-ai-writer' ),
        'single-paragraph' => __( 'تک پاراگراف', 'gemini-ai-writer' ),
    ];
}

/**
 * Render the instructions management page.
 */
function gemini_ai_writer_render_instructions_page() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( __( 'You do not have permission to perform this action.', 'gemini-ai-writer' ) );
    }

    $tabs        = gemini_ai_writer_instruction_slugs();
    $first_tab   = key( $tabs );
    $current_tab = isset( $_GET['tab'] ) ? sanitize_key( $_GET['tab'] ) : $first_tab;
    if ( ! array_key_exists( $current_tab, $tabs ) ) {
        $current_tab = $first_tab;
    }

    if ( isset( $_GET['updated'] ) ) {
        echo '<div class="updated notice is-dismissible"><p>' . esc_html__( 'Instruction saved.', 'gemini-ai-writer' ) . '</p></div>';
    }

    echo '<div class="wrap">';
    echo '<h1>' . esc_html__( 'دستورالعمل‌ها', 'gemini-ai-writer' ) . '</h1>';

    echo '<h2 class="nav-tab-wrapper">';
    foreach ( $tabs as $slug => $label ) {
        $class = ( $slug === $current_tab ) ? ' nav-tab-active' : '';
        $url   = admin_url( 'admin.php?page=gemini-ai-writer-instructions&tab=' . $slug );
        echo '<a href="' . esc_url( $url ) . '" class="nav-tab' . esc_attr( $class ) . '">' . esc_html( $label ) . '</a>';
    }
    echo '</h2>';

    $option_name = 'gemini_ai_writer_instruction_' . $current_tab;
    $instruction  = get_option( $option_name, '' );
    if ( '' === $instruction ) {
        $instruction = gemini_ai_writer_get_system_instruction_from_file( $current_tab );
    }

    echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
    wp_nonce_field( 'gemini_save_instructions', 'gemini_save_instructions_nonce' );
    echo '<input type="hidden" name="action" value="gemini_save_instructions" />';
    echo '<input type="hidden" name="instruction_slug" value="' . esc_attr( $current_tab ) . '" />';
    echo '<textarea name="instruction_text" rows="20" style="width:100%;max-width:800px;">' . esc_textarea( $instruction ) . '</textarea>';
    echo '<p><input type="submit" class="button button-primary" value="' . esc_attr__( 'ذخیره', 'gemini-ai-writer' ) . '" /></p>';
    echo '</form>';

    echo '</div>';
}

?>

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
    if ( ! gemini_ai_writer_user_can() ) {
        wp_die( __( 'شما اجازه انجام این عملیات را ندارید.', 'gemini-ai-writer' ) );
    }

    $tabs      = gemini_ai_writer_instruction_slugs();
    $first_tab = key( $tabs );
    $current_tab = isset( $_GET['tab'] ) && array_key_exists( sanitize_key( $_GET['tab'] ), $tabs )
        ? sanitize_key( $_GET['tab'] )
        : $first_tab;

    if ( isset( $_GET['updated'] ) ) {
        echo '<div class="updated notice is-dismissible"><p>' . esc_html__( 'دستور ذخیره شد.', 'gemini-ai-writer' ) . '</p></div>';
    } elseif ( isset( $_GET['reset'] ) ) {
        echo '<div class="updated notice is-dismissible"><p>' . esc_html__( 'دستور به پیش‌فرض بازنشانی شد.', 'gemini-ai-writer' ) . '</p></div>';
    }

    echo '<div class="wrap">';
    echo '<h1>' . esc_html__( 'دستورالعمل‌ها', 'gemini-ai-writer' ) . '</h1>';
    echo '<p class="description">' .
        __( 'برای مشاهده راهنمای نوشتن دستورالعمل (پرامپ) میتوانید از این لینک استفاده کنید:', 'gemini-ai-writer' ) .
        ' <a href="https://ai.google.dev/gemini-api/docs/prompting-strategies?hl=fa" target="_blank">' .
        __( 'مشاهده راهنما', 'gemini-ai-writer' ) .
        '</a></p>';

    echo '<h2 class="nav-tab-wrapper">';
    foreach ( $tabs as $slug => $label ) {
        $class = ( $slug === $current_tab ) ? ' nav-tab-active' : '';
        echo '<a href="#' . esc_attr( $slug ) . '" class="nav-tab' . esc_attr( $class ) . '" data-slug="' . esc_attr( $slug ) . '">' . esc_html( $label ) . '</a>';
    }
    echo '</h2>';

    foreach ( $tabs as $slug => $label ) {
        $option_name = 'gemini_ai_writer_instruction_' . $slug;
        $instruction  = get_option( $option_name, '' );
        if ( '' === $instruction ) {
            $instruction = gemini_ai_writer_get_system_instruction_from_file( $slug );
        }

        $panel_class = 'gemini-instruction-panel';
        if ( $slug === $current_tab ) {
            $panel_class .= ' active';
        }

        echo '<div id="gemini-instruction-panel-' . esc_attr( $slug ) . '" class="' . esc_attr( $panel_class ) . '">';
        echo '<textarea form="gemini-save-form-' . esc_attr( $slug ) . '" name="instruction_text" rows="20" style="width:100%;max-width:800px;">' . esc_textarea( $instruction ) . '</textarea>';
        echo '<div class="gemini-instruction-actions">';
        echo '<form id="gemini-save-form-' . esc_attr( $slug ) . '" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
        wp_nonce_field( 'gemini_save_instructions', 'gemini_save_instructions_nonce' );
        echo '<input type="hidden" name="action" value="gemini_save_instructions" />';
        echo '<input type="hidden" name="instruction_slug" value="' . esc_attr( $slug ) . '" />';
        echo '<input type="submit" class="button button-primary" value="' . esc_attr__( 'ذخیره', 'gemini-ai-writer' ) . '" />';
        echo '</form>';

        echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
        wp_nonce_field( 'gemini_reset_instruction', 'gemini_reset_instruction_nonce' );
        echo '<input type="hidden" name="action" value="gemini_reset_instruction" />';
        echo '<input type="hidden" name="instruction_slug" value="' . esc_attr( $slug ) . '" />';
        echo '<input type="submit" class="button" value="' . esc_attr__( 'بازنشانی به پیش‌فرض', 'gemini-ai-writer' ) . '" />';
        echo '</form>';
        echo '</div>';
        echo '</div>';
    }

    echo '</div>';
}

?>

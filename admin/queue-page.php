<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

if ( ! class_exists( 'WP_List_Table' ) ) {
    require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

class Gemini_AI_Writer_Queue_Table extends WP_List_Table {
    protected $content_types = [
        'blog-post'        => 'مقاله بلاگ',
        'blog-category'    => 'دسته بندی بلاگ',
        'product'          => 'محصول',
        'product-category' => 'دسته بندی محصول',
        'brand-content'    => 'محتوای برند',
        'single-paragraph' => 'تک پاراگراف',
    ];

    public $counts = [];
    public $current_type = '';
    public $current_status = 'active';
    public $trash_count = 0;

    public function __construct() {
        parent::__construct( [
            'singular' => 'queue_item',
            'plural'   => 'queue_items',
            'screen'   => get_current_screen(),
        ] );
    }

    public function get_columns() {
        // ترتیب ستون‌ها: جزئیات، نوع محتوا، تاریخ، وضعیت
        return [
            'cb'     => '<input type="checkbox" />',
            'details' => __( 'جزئیات', 'gemini-ai-writer' ),
            'type'    => __( 'نوع محتوا', 'gemini-ai-writer' ),
            'date'    => __( 'تاریخ', 'gemini-ai-writer' ),
            'status' => __( 'وضعیت', 'gemini-ai-writer' ),
        ];
    }

    protected function column_cb( $item ) {
        return sprintf(
            '<input type="checkbox" name="%1$s[]" value="%2$d" />',
            $this->_args['singular'],
            $item->ID
        );
    }

    protected function column_status( $item ) {
        $status = get_post_meta( $item->ID, '_status', true );
        $icons  = [
            'pending'    => 'clock',
            'processing' => 'update',
            'complete'   => 'yes',
            'failed'     => 'no-alt',
        ];
        $icon   = isset( $icons[ $status ] ) ? $icons[ $status ] : 'clock';
        $extra  = ( 'processing' === $status ) ? ' spin' : '';
        $output = '<span class="dashicons dashicons-' . esc_attr( $icon ) . $extra . '"></span>';

        if ( 'pending' === $status || 'failed' === $status ) {
            $run_url = wp_nonce_url( add_query_arg( [
                'page'   => 'gemini-ai-writer-queue',
                'action' => 'run',
                'id'     => $item->ID,
            ], admin_url( 'admin.php' ) ), 'gemini_ai_writer_run_' . $item->ID );
        }

        if ( 'pending' === $status ) {
            $cancel_url = wp_nonce_url( add_query_arg( [
                'page'   => 'gemini-ai-writer-queue',
                'action' => 'cancel',
                'id'     => $item->ID,
            ], admin_url( 'admin.php' ) ), 'gemini_ai_writer_cancel_' . $item->ID );
            $output    .= ' <a href="' . esc_url( $run_url ) . '" class="gemini-queue-start" data-id="' . esc_attr( $item->ID ) . '" title="' . esc_attr__( 'شروع', 'gemini-ai-writer' ) . '"><span class="dashicons dashicons-controls-play" style="color:#46b450"></span></a>';
            $output    .= ' <a href="' . esc_url( $cancel_url ) . '" class="gemini-queue-cancel" title="' . esc_attr__( 'لغو', 'gemini-ai-writer' ) . '"><span class="dashicons dashicons-dismiss" style="color:#dc3232"></span></a>';
        } elseif ( 'failed' === $status ) {
            $output    .= ' <a href="' . esc_url( $run_url ) . '" class="gemini-queue-start" data-id="' . esc_attr( $item->ID ) . '" title="' . esc_attr__( 'شروع', 'gemini-ai-writer' ) . '"><span class="dashicons dashicons-controls-play" style="color:#46b450"></span></a>';
        }

        return $output;
    }

    protected function column_details( $item ) {
        $params = get_post_meta( $item->ID, '_queue_params', true );
        $title  = isset( $params['generated_post_title'] ) ? $params['generated_post_title'] : '';
        $keywords = isset( $params['meta_data_to_save']['_gemini_keywords'] ) ? $params['meta_data_to_save']['_gemini_keywords'] : '';
        $display = $title ? $title : $keywords;
        $status  = get_post_meta( $item->ID, '_status', true );
        $actions = [];
        $result  = get_post_meta( $item->ID, '_result', true );

        $actions['details'] = '<a href="#" class="gemini-queue-details" data-id="' . esc_attr( $item->ID ) . '">' . __( 'جزئیات', 'gemini-ai-writer' ) . '</a>';

        $content_type = isset( $params['content_type'] ) ? $params['content_type'] : '';

        if ( 'single-paragraph' === $content_type && ! empty( $result['content_html'] ) ) {
            $actions['view_result'] = '<a href="#" class="gemini-view-result" data-id="' . esc_attr( $item->ID ) . '">' . __( 'مشاهده نتیجه', 'gemini-ai-writer' ) . '</a>';
        } elseif ( 'complete' === $status && ! empty( $result['edit_link'] ) ) {
            $actions['view_result'] = '<a href="' . esc_url( $result['edit_link'] ) . '">' . __( 'مشاهده نتیجه', 'gemini-ai-writer' ) . '</a>';
        }

        if ( 'trash' === $item->post_status ) {
            $restore_url = wp_nonce_url( add_query_arg( [ 'page' => 'gemini-ai-writer-queue', 'action' => 'restore', 'id' => $item->ID ], admin_url( 'admin.php' ) ), 'gemini_ai_writer_restore_' . $item->ID );
            $delete_url  = wp_nonce_url( add_query_arg( [ 'page' => 'gemini-ai-writer-queue', 'action' => 'force_delete', 'id' => $item->ID ], admin_url( 'admin.php' ) ), 'gemini_ai_writer_force_delete_' . $item->ID );
            $actions['restore'] = '<a href="' . esc_url( $restore_url ) . '">' . __( 'بازنشانی', 'gemini-ai-writer' ) . '</a>';
            $actions['delete']  = '<a href="' . esc_url( $delete_url ) . '">' . __( 'حذف دائم', 'gemini-ai-writer' ) . '</a>';
        } elseif ( 'failed' === $status ) {
            $delete_url        = wp_nonce_url( add_query_arg( [ 'page' => 'gemini-ai-writer-queue', 'action' => 'delete', 'id' => $item->ID ], admin_url( 'admin.php' ) ), 'gemini_ai_writer_delete_' . $item->ID );
            $actions['delete'] = '<a href="' . esc_url( $delete_url ) . '">' . __( 'لغو', 'gemini-ai-writer' ) . '</a>';
        }

        return esc_html( $display ) . $this->row_actions( $actions );
    }

    protected function column_type( $item ) {
        $params = get_post_meta( $item->ID, '_queue_params', true );
        $type   = isset( $params['content_type'] ) ? $params['content_type'] : '';
        return isset( $this->content_types[ $type ] ) ? esc_html( $this->content_types[ $type ] ) : esc_html( $type );
    }

    protected function column_date( $item ) {
        return esc_html( mysql2date( get_option( 'date_format' ), $item->post_date ) );
    }

    public function get_bulk_actions() {
        return [
            'start_queue'  => __( 'Start Queue', 'gemini-ai-writer' ),
            'cancel_queue' => __( 'Cancel', 'gemini-ai-writer' ),
        ];
    }

    public function process_bulk_action() {
        $action = $this->current_action();
        if ( ! in_array( $action, [ 'start_queue', 'cancel_queue' ], true ) ) {
            return;
        }

        $ids = isset( $_REQUEST[ $this->_args['singular'] ] ) ? (array) $_REQUEST[ $this->_args['singular'] ] : [];
        $ids = array_map( 'absint', $ids );

        if ( 'start_queue' === $action ) {
            foreach ( $ids as $id ) {
                $params = get_post_meta( $id, '_queue_params', true );
                if ( ! is_array( $params ) ) {
                    continue;
                }
                update_post_meta( $id, '_status', 'processing' );
                $result = gemini_ai_writer_generate_content_from_queue( $params );
                gemini_ai_writer_increment_usage_counters();
                update_post_meta( $id, '_result', $result );
                update_post_meta( $id, '_status', $result['success'] ? 'complete' : 'failed' );
            }
        } elseif ( 'cancel_queue' === $action ) {
            foreach ( $ids as $id ) {
                wp_trash_post( $id );
            }
        }
    }

    public function prepare_items() {
        $this->current_type   = isset( $_GET['content_type'] ) ? sanitize_key( $_GET['content_type'] ) : '';
        $this->current_status = isset( $_GET['status'] ) ? sanitize_key( $_GET['status'] ) : 'active';

        $posts = get_posts([
            'post_type'   => 'gemini_queue_item',
            'post_status' => [ 'private', 'trash' ],
            'numberposts' => -1,
            'orderby'     => 'ID',
            'order'       => 'DESC',
        ]);

        $items          = [];
        $this->trash_count = 0;
        $this->counts   = array_fill_keys( array_merge( [ 'all' ], array_keys( $this->content_types ) ), 0 );

        foreach ( $posts as $p ) {
            $params = get_post_meta( $p->ID, '_queue_params', true );
            $type   = isset( $params['content_type'] ) ? $params['content_type'] : '';

            if ( 'trash' === $p->post_status ) {
                $this->trash_count++;
            } else {
                $this->counts['all']++;
                if ( isset( $this->counts[ $type ] ) ) {
                    $this->counts[ $type ]++;
                }
            }

            if ( 'trash' === $this->current_status && 'trash' !== $p->post_status ) {
                continue;
            }
            if ( 'trash' !== $this->current_status && 'trash' === $p->post_status ) {
                continue;
            }
            if ( $this->current_type && $type !== $this->current_type ) {
                continue;
            }

            $items[] = $p;
        }
        $per_page     = 20;
        $current_page = $this->get_pagenum();
        $total_items  = count( $items );
        $this->items  = array_slice( $items, ( $current_page - 1 ) * $per_page, $per_page );
        $this->_column_headers = [ $this->get_columns(), [], [] ];
        $this->set_pagination_args([
            'total_items' => $total_items,
            'per_page'    => $per_page,
            'total_pages' => ceil( $total_items / $per_page ),
        ]);
    }

    protected function get_views() {
        $current_type   = $this->current_type ? $this->current_type : 'all';
        $current_status = $this->current_status;
        $base_url       = admin_url( 'admin.php?page=gemini-ai-writer-queue' );
        if ( 'trash' === $current_status ) {
            $base_url = add_query_arg( 'status', 'trash', $base_url );
        }
        $views  = [];
        $labels = [ 'all' => __( 'همه', 'gemini-ai-writer' ) ] + $this->content_types;
        foreach ( $labels as $slug => $label ) {
            $url   = ( 'all' === $slug ) ? $base_url : add_query_arg( 'content_type', $slug, $base_url );
            $class = ( $current_type === $slug && 'trash' !== $current_status ) ? ' class="current"' : '';
            $count = isset( $this->counts[ $slug ] ) ? $this->counts[ $slug ] : 0;
            $views[ $slug ] = '<a href="' . esc_url( $url ) . '"' . $class . '>' . esc_html( $label ) . ' <span class="count">(' . intval( $count ) . ')</span></a>';
        }

        $trash_url = add_query_arg( 'status', 'trash', admin_url( 'admin.php?page=gemini-ai-writer-queue' ) );
        if ( $this->current_type ) {
            $trash_url = add_query_arg( 'content_type', $this->current_type, $trash_url );
        }
        $class          = ( 'trash' === $current_status ) ? ' class="current"' : '';
        $views['trash'] = '<a href="' . esc_url( $trash_url ) . '"' . $class . '>' . __( 'زباله‌دان', 'gemini-ai-writer' ) . ' <span class="count">(' . intval( $this->trash_count ) . ')</span></a>';

        return $views;
    }
}

function gemini_ai_writer_render_queue_page() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( __( 'شما دسترسی لازم برای مشاهده این صفحه را ندارید.', 'gemini-ai-writer' ) );
    }



    $action  = isset( $_GET['action'] ) ? sanitize_key( $_GET['action'] ) : '';
    $item_id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;

    if ( 'delete' === $action && $item_id && wp_verify_nonce( $_GET['_wpnonce'], 'gemini_ai_writer_delete_' . $item_id ) ) {
        wp_trash_post( $item_id );
        echo '<div class="updated"><p>' . esc_html__( 'Item moved to trash.', 'gemini-ai-writer' ) . '</p></div>';
    }

    if ( 'run' === $action && $item_id && wp_verify_nonce( $_GET['_wpnonce'], 'gemini_ai_writer_run_' . $item_id ) ) {
        $processed = gemini_ai_writer_process_single_item( $item_id );
        if ( $processed ) {
            echo '<div class="updated"><p>' . esc_html__( 'آیتم پردازش شد.', 'gemini-ai-writer' ) . '</p></div>';
        } else {
            echo '<div class="error"><p>' . esc_html__( 'Processing failed or postponed.', 'gemini-ai-writer' ) . '</p></div>';
        }
    }

    if ( 'cancel' === $action && $item_id && wp_verify_nonce( $_GET['_wpnonce'], 'gemini_ai_writer_cancel_' . $item_id ) ) {
        $deleted = wp_trash_post( $item_id );
        if ( ! $deleted ) {
            update_post_meta( $item_id, '_status', 'failed' );
        }
        echo '<div class="updated"><p>' . esc_html__( 'Item moved to trash.', 'gemini-ai-writer' ) . '</p></div>';
    }

    if ( 'restore' === $action && $item_id && wp_verify_nonce( $_GET['_wpnonce'], 'gemini_ai_writer_restore_' . $item_id ) ) {
        wp_untrash_post( $item_id );
        echo '<div class="updated"><p>' . esc_html__( 'Item restored.', 'gemini-ai-writer' ) . '</p></div>';
    }

    if ( 'force_delete' === $action && $item_id && wp_verify_nonce( $_GET['_wpnonce'], 'gemini_ai_writer_force_delete_' . $item_id ) ) {
        wp_delete_post( $item_id, true );
        echo '<div class="updated"><p>' . esc_html__( 'Item permanently deleted.', 'gemini-ai-writer' ) . '</p></div>';
    }

    if ( 'details' === $action && $item_id ) {
        $params = get_post_meta( $item_id, '_queue_params', true );
        echo '<div class="wrap"><h2>' . esc_html__( 'جزئیات', 'gemini-ai-writer' ) . '</h2><table class="widefat">';
        foreach ( (array) $params as $key => $value ) {
            echo '<tr><th>' . esc_html( $key ) . '</th><td>' . esc_html( is_array( $value ) ? wp_json_encode( $value ) : $value ) . '</td></tr>';
        }
        echo '</table></div>';
        return;
    }

    if ( 'view_result' === $action && $item_id ) {
        $status = get_post_meta( $item_id, '_status', true );
        $result = get_post_meta( $item_id, '_result', true );
        $params = get_post_meta( $item_id, '_queue_params', true );
        if ( 'complete' === $status && ! empty( $result['edit_link'] ) ) {
            wp_safe_redirect( $result['edit_link'] );
            exit;
        }
        if ( isset( $params['content_type'] ) && 'single-paragraph' === $params['content_type'] && ! empty( $result['content_html'] ) ) {
            wp_enqueue_editor();
            echo '<div class="wrap"><h2>' . esc_html__( 'مشاهده نتیجه', 'gemini-ai-writer' ) . '</h2>';
            wp_editor( $result['content_html'], 'gemini_view_result_editor', [ 'textarea_rows' => 15 ] );
            echo '</div>';
            return;
        }
    }

    $table = new Gemini_AI_Writer_Queue_Table();
    $table->process_bulk_action();
    $table->prepare_items();
    ?>
    $stats = gemini_ai_writer_get_queue_stats();
    ?>
    <div class="wrap">
        <h1><?php _e( 'صف تولید', 'gemini-ai-writer' ); ?></h1>
        <h2><?php _e( 'آمار صف', 'gemini-ai-writer' ); ?></h2>
        <table class="widefat gemini-queue-stats-table">
            <tbody>
                <tr>
                    <th><?php _e( 'تعداد آیتم‌های پردازش شده', 'gemini-ai-writer' ); ?></th>
                    <td><?php echo intval( $stats['processed'] ); ?></td>
                </tr>
                <tr>
                    <th><?php _e( 'تعداد خطاها', 'gemini-ai-writer' ); ?></th>
                    <td><?php echo intval( $stats['failed'] ); ?></td>
                </tr>
                <tr>
                    <th><?php _e( 'آیتم‌های در انتظار', 'gemini-ai-writer' ); ?></th>
                    <td><?php echo intval( $stats['pending'] ); ?></td>
                </tr>
                <tr>
                    <th><?php _e( 'مصرف API امروز', 'gemini-ai-writer' ); ?></th>
                    <td>
                        <progress class="gemini-api-progress" value="<?php echo intval( $stats['daily_usage'] ); ?>" max="<?php echo GEMINI_AI_WRITER_DAILY_LIMIT; ?>"></progress>
                        <?php echo intval( $stats['daily_usage'] ); ?> / <?php echo GEMINI_AI_WRITER_DAILY_LIMIT; ?>
                    </td>
                </tr>
            </tbody>
        </table>
        <form method="get">
            <input type="hidden" name="page" value="gemini-ai-writer-queue" />
            <?php $table->views(); ?>
            <?php $table->display(); ?>
        </form>
    </div>
    <?php
}

function gemini_ai_writer_ajax_process_queue_item() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_send_json_error( __( 'شما اجازه انجام این عملیات را ندارید.', 'gemini-ai-writer' ) );
    }
    $nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
    if ( ! wp_verify_nonce( $nonce, 'gemini_ai_writer_process_item' ) ) {
        wp_send_json_error( __( 'بررسی امنیتی ناموفق بود.', 'gemini-ai-writer' ) );
    }

    $id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
    if ( ! $id ) {
        wp_send_json_error( __( 'شناسه آیتم نامعتبر است.', 'gemini-ai-writer' ) );
    }

    $params = get_post_meta( $id, '_queue_params', true );
    if ( ! is_array( $params ) ) {
        wp_send_json_error( __( 'آیتم صف پیدا نشد.', 'gemini-ai-writer' ) );
    }

    update_post_meta( $id, '_status', 'processing' );
    $result = gemini_ai_writer_generate_content_from_queue( $params );
    gemini_ai_writer_increment_usage_counters();
    update_post_meta( $id, '_result', $result );
    update_post_meta( $id, '_status', $result['success'] ? 'complete' : 'failed' );

    if ( $result['success'] ) {
        wp_send_json_success( __( 'آیتم پردازش شد.', 'gemini-ai-writer' ) );
    }

    wp_send_json_error( $result['message'] );
}
add_action( 'wp_ajax_gemini_process_queue_item', 'gemini_ai_writer_ajax_process_queue_item' );

function gemini_ai_writer_ajax_delete_queue_item() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_send_json_error( __( 'شما اجازه انجام این عملیات را ندارید.', 'gemini-ai-writer' ) );
    }
    $nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
    if ( ! wp_verify_nonce( $nonce, 'gemini_ai_writer_delete_item' ) ) {
        wp_send_json_error( __( 'بررسی امنیتی ناموفق بود.', 'gemini-ai-writer' ) );
    }

    $id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
    if ( ! $id ) {
        wp_send_json_error( __( 'شناسه آیتم نامعتبر است.', 'gemini-ai-writer' ) );
    }

    $restore = isset( $_POST['restore'] ) && '1' === $_POST['restore'];
    $force   = isset( $_POST['force'] ) && '1' === $_POST['force'];

    if ( $restore ) {
        wp_untrash_post( $id );
        wp_send_json_success( __( 'Item restored.', 'gemini-ai-writer' ) );
    } elseif ( $force || 'trash' === get_post_status( $id ) ) {
        wp_delete_post( $id, true );
        wp_send_json_success( __( 'Item permanently deleted.', 'gemini-ai-writer' ) );
    } else {
        wp_trash_post( $id );
        wp_send_json_success( __( 'Item moved to trash.', 'gemini-ai-writer' ) );
    }
}
add_action( 'wp_ajax_gemini_delete_queue_item', 'gemini_ai_writer_ajax_delete_queue_item' );

function gemini_get_queue_item_details() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_send_json_error( __( 'شما اجازه انجام این عملیات را ندارید.', 'gemini-ai-writer' ) );
    }
    $nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
    if ( ! wp_verify_nonce( $nonce, 'gemini_ai_writer_get_item_details' ) ) {
        wp_send_json_error( __( 'بررسی امنیتی ناموفق بود.', 'gemini-ai-writer' ) );
    }

    $id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
    if ( ! $id ) {
        wp_send_json_error( __( 'شناسه آیتم نامعتبر است.', 'gemini-ai-writer' ) );
    }

    $params = get_post_meta( $id, '_queue_params', true );
    if ( ! is_array( $params ) ) {
        wp_send_json_error( __( 'آیتم صف پیدا نشد.', 'gemini-ai-writer' ) );
    }

    ob_start();
    echo '<h2>' . esc_html__( 'جزئیات', 'gemini-ai-writer' ) . '</h2>';

    $labels = [
        'user_id'                => __( 'آی‌دی کاربر', 'gemini-ai-writer' ),
        'content_type'           => __( 'نوع محتوا', 'gemini-ai-writer' ),
        'system_instruction'     => __( 'دستورالعمل', 'gemini-ai-writer' ),
        'user_request_prompt'    => __( 'درخواست کاربر', 'gemini-ai-writer' ),
        'internet_usage_setting' => __( 'استفاده از اینترنت', 'gemini-ai-writer' ),
        'google_model'           => __( 'مدل گوگل', 'gemini-ai-writer' ),
        'generated_post_title'   => __( 'عنوان تولید شده', 'gemini-ai-writer' ),
        'meta_data_to_save'      => __( 'فراداده برای ذخیره', 'gemini-ai-writer' ),
    ];

    echo '<table class="widefat">';
    foreach ( (array) $params as $key => $value ) {
        $label = isset( $labels[ $key ] ) ? $labels[ $key ] : $key;
        echo '<tr><th>' . esc_html( $label ) . '</th><td>' . esc_html( is_array( $value ) ? wp_json_encode( $value ) : $value ) . '</td></tr>';
    }
    echo '</table>';
    $html = ob_get_clean();
    wp_send_json_success( $html );
}
add_action( 'wp_ajax_gemini_get_queue_item_details', 'gemini_get_queue_item_details' );

function gemini_get_queue_item_result() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_send_json_error( __( 'شما اجازه انجام این عملیات را ندارید.', 'gemini-ai-writer' ) );
    }
    $nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
    if ( ! wp_verify_nonce( $nonce, 'gemini_ai_writer_get_item_result' ) ) {
        wp_send_json_error( __( 'بررسی امنیتی ناموفق بود.', 'gemini-ai-writer' ) );
    }

    $id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
    if ( ! $id ) {
        wp_send_json_error( __( 'شناسه آیتم نامعتبر است.', 'gemini-ai-writer' ) );
    }

    $status = get_post_meta( $id, '_status', true );
    $result = get_post_meta( $id, '_result', true );

    ob_start();
    echo '<h2>' . esc_html__( 'مشاهده نتیجه', 'gemini-ai-writer' ) . '</h2>';
    if ( 'complete' === $status && ! empty( $result['edit_link'] ) ) {
        echo '<p><a href="' . esc_url( $result['edit_link'] ) . '" target="_blank">' . esc_html__( 'Edit Content', 'gemini-ai-writer' ) . '</a></p>';
    }
    if ( ! empty( $result['content_html'] ) ) {
        echo '<div class="gemini-queue-result">' . wp_kses_post( $result['content_html'] ) . '</div>';
    }
    $html = ob_get_clean();
    wp_send_json_success( $html );
}
add_action( 'wp_ajax_gemini_get_queue_item_result', 'gemini_get_queue_item_result' );

function gemini_ai_writer_ajax_start_queue() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_send_json_error( __( 'شما اجازه انجام این عملیات را ندارید.', 'gemini-ai-writer' ) );
    }

    $nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
    if ( ! wp_verify_nonce( $nonce, 'gemini_ai_writer_start_queue' ) ) {
        wp_send_json_error( __( 'بررسی امنیتی ناموفق بود.', 'gemini-ai-writer' ) );
    }

    $ids = isset( $_POST['ids'] ) ? array_map( 'absint', (array) $_POST['ids'] ) : [];

    foreach ( $ids as $id ) {
        if ( gemini_ai_writer_rate_limit_exceeded() ) {
            break;
        }
        gemini_ai_writer_process_queue_item( $id );
    }

    while ( ! gemini_ai_writer_rate_limit_exceeded() ) {
        $next = gemini_ai_writer_get_next_queue_item();
        if ( ! $next ) {
            break;
        }
        gemini_ai_writer_process_queue_item( $next );
    }

    if ( gemini_ai_writer_rate_limit_exceeded() ) {
        wp_send_json_success( __( 'Queue started. Rate limit reached, processing paused.', 'gemini-ai-writer' ) );
    }

    wp_send_json_success( __( 'صف شروع شد.', 'gemini-ai-writer' ) );
}
add_action( 'wp_ajax_gemini_start_queue', 'gemini_ai_writer_ajax_start_queue' );

?>

<?php
/*
Plugin Name: محتواکاو (MohtavaKav)
Plugin URI: https://sinsatech.com/plugins/mohtavakav
Description: این افزونه با استفاده از Gemini API برای شما محتوا تولید می‌کند و آن را به عنوان یک نوشته استاندارد وردپرس ذخیره می‌کند.
Version: 1.0.2
Author: سین‌سا تِک
Author URI: https://sinsatech.com
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
Text Domain: gemini-ai-writer
Domain Path: /languages
*/

// جلوگیری از دسترسی مستقیم به فایل
if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}
// my-gemini-content-generator.php
// تعریف ثابت‌های مسیر و URL برای استفاده راحت‌تر
define( 'GEMINI_AI_WRITER_VERSION', '1.0.2' );
define( 'GEMINI_AI_WRITER_PATH', plugin_dir_path( __FILE__ ) );
define( 'GEMINI_AI_WRITER_URL', plugin_dir_url( __FILE__ ) );
// فعال یا غیرفعال بودن لاگ‌های دیباگ در جاوااسکریپت
if ( ! defined( 'GEMINI_AI_WRITER_DEBUG' ) ) {
    define( 'GEMINI_AI_WRITER_DEBUG', false );
}
if ( ! defined( 'GEMINI_AI_WRITER_LOG_FILE' ) ) {
    define( 'GEMINI_AI_WRITER_LOG_FILE', WP_CONTENT_DIR . '/gemini-ai-writer.log' );
}

require_once GEMINI_AI_WRITER_PATH . 'includes/encryption.php';
require_once GEMINI_AI_WRITER_PATH . 'includes/logging.php';
require_once GEMINI_AI_WRITER_PATH . 'includes/debug-notice.php';
require_once GEMINI_AI_WRITER_PATH . 'includes/capabilities.php';
require_once GEMINI_AI_WRITER_PATH . 'includes/dns-config.php';

// بارگذاری فایل‌های بخش مدیریت (Admin)
if ( is_admin() ) {
    require_once GEMINI_AI_WRITER_PATH . 'admin/admin-menu.php';
    require_once GEMINI_AI_WRITER_PATH . 'admin/settings-fields.php';
    require_once GEMINI_AI_WRITER_PATH . 'admin/admin-page-content.php';
    require_once GEMINI_AI_WRITER_PATH . 'admin/instructions-page.php';
    require_once GEMINI_AI_WRITER_PATH . 'admin/queue-page.php';
    require_once GEMINI_AI_WRITER_PATH . 'admin/logs-page.php';
    require_once GEMINI_AI_WRITER_PATH . 'admin/handle-form.php';
    require_once GEMINI_AI_WRITER_PATH . 'includes/admin-filters.php'; // <-- فایل جدید برای فیلتر کردن لیست ادمین
    require_once GEMINI_AI_WRITER_PATH . 'admin/meta-boxes.php';
}

// بارگذاری فایل‌های مربوط به API (در پوشه includes)
require_once GEMINI_AI_WRITER_PATH . 'includes/gemini-api-handler.php';
require_once GEMINI_AI_WRITER_PATH . 'includes/queue-handler.php';

// بارگذاری فایل‌های مربوط به enqueue کردن اسکریپت‌ها و استایل‌ها
require_once GEMINI_AI_WRITER_PATH . 'includes/enqueue-scripts.php';

// **کد CPT حذف شد - فایل includes/cpt-generated-content.php دیگر بارگذاری نمی‌شود**


// تابع بارگذاری Text Domain برای ترجمه
function gemini_ai_writer_load_textdomain() {
    load_plugin_textdomain(
        'gemini-ai-writer',
        false,
        dirname( plugin_basename( __FILE__ ) ) . '/languages/'
    );
}
add_action( 'plugins_loaded', 'gemini_ai_writer_load_textdomain' );

// Ensure role capabilities are synced on each request.
add_action( 'init', function() {
    gemini_ai_writer_sync_role_caps( gemini_ai_writer_get_roles_with_cap() );
} );


// Flush rewrite rules on activation and deactivation.
// این کار برای به‌روزرسانی قوانین URLها ضروری است، مخصوصا اگر CPT public داشتیم.
// حتی با تغییر به post type، نگهداری این هوک‌ها عادت خوبی است.
register_activation_hook( __FILE__, 'flush_rewrite_rules' );
register_deactivation_hook( __FILE__, 'flush_rewrite_rules' );
register_activation_hook( __FILE__, 'gemini_ai_writer_schedule_queue_cron' );
register_deactivation_hook( __FILE__, 'gemini_ai_writer_unschedule_queue_cron' );
register_activation_hook( __FILE__, 'gemini_ai_writer_activate_capability' );
?>

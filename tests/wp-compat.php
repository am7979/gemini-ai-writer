<?php
// Basic WP compatibility layer for tests

$GLOBALS['wp_options'] = [];
$GLOBALS['transients'] = [];
$GLOBALS['posts'] = [];
$GLOBALS['post_meta'] = [];
$GLOBALS['scheduled'] = [];
$GLOBALS['scheduled_single'] = [];
$GLOBALS['gemini_logs'] = [];

class WP_Error {
    public $code;
    public $message;
    public $data;
    public function __construct($code = '', $message = '', $data = []) {
        $this->code = $code;
        $this->message = $message;
        $this->data = $data;
    }
    public function get_error_message() { return $this->message; }
    public function get_error_code() { return $this->code; }
    public function get_error_data() { return $this->data; }
}
function is_wp_error($thing) {
    return $thing instanceof WP_Error;
}

function get_option($key, $default = false) {
    return $GLOBALS['wp_options'][$key] ?? $default;
}
function update_option($key, $value) {
    $GLOBALS['wp_options'][$key] = $value;
}

function wp_remote_post($url, $args) {
    if (isset($GLOBALS['wp_remote_post_callback']) && is_callable($GLOBALS['wp_remote_post_callback'])) {
        return call_user_func($GLOBALS['wp_remote_post_callback'], $url, $args);
    }
    return new WP_Error('no_mock', 'No mock defined');
}
function wp_remote_get($url, $args) {
    if (isset($GLOBALS['wp_remote_get_callback']) && is_callable($GLOBALS['wp_remote_get_callback'])) {
        return call_user_func($GLOBALS['wp_remote_get_callback'], $url, $args);
    }
    return new WP_Error('no_mock', 'No mock defined');
}
function wp_remote_retrieve_response_code($response) {
    return $response['response']['code'] ?? 0;
}
function wp_remote_retrieve_body($response) {
    return $response['body'] ?? '';
}
function wp_strip_all_tags($text) {
    return strip_tags($text);
}

function gemini_ai_writer_log_message($msg) {
    $GLOBALS['gemini_logs'][] = $msg;
}

function set_transient($key, $value, $expiration = 0) {
    $GLOBALS['transients'][$key] = $value;
}
function get_transient($key) {
    return $GLOBALS['transients'][$key] ?? false;
}
function delete_transient($key) {
    unset($GLOBALS['transients'][$key]);
}

function wp_insert_post($data, $wp_error = false) {
    static $id = 1;
    $post_id = $id++;
    $GLOBALS['posts'][$post_id] = $data;
    return $post_id;
}
function update_post_meta($post_id, $key, $value) {
    $GLOBALS['post_meta'][$post_id][$key] = $value;
}
function get_post_meta($post_id, $key, $single = false) {
    return $GLOBALS['post_meta'][$post_id][$key] ?? ($single ? '' : []);
}

function wp_schedule_single_event($timestamp, $hook) {
    $GLOBALS['scheduled_single'][] = ['timestamp' => $timestamp, 'hook' => $hook];
}
function wp_schedule_event($timestamp, $recurrence, $hook) {
    $GLOBALS['scheduled'][$hook] = ['timestamp' => $timestamp, 'recurrence' => $recurrence];
}
function wp_next_scheduled($hook) {
    return isset($GLOBALS['scheduled'][$hook]) ? $GLOBALS['scheduled'][$hook]['timestamp'] : false;
}
function wp_unschedule_event($timestamp, $hook) {
    unset($GLOBALS['scheduled'][$hook]);
}

class WP_Query {
    public $posts = [];
    public function __construct($args = []) {
        $meta_query = $args['meta_query'][0] ?? null;
        foreach ($GLOBALS['post_meta'] as $id => $meta) {
            $status = $meta['_status'] ?? '';
            if (!$meta_query) { $this->posts[] = $id; continue; }
            $value = $meta_query['value'];
            $compare = $meta_query['compare'] ?? '=';
            if ($compare === 'IN' && in_array($status, $value)) {
                $this->posts[] = $id;
            } elseif ($status === $value) {
                $this->posts[] = $id;
            }
        }
        if (($args['posts_per_page'] ?? 0) === 1) {
            $this->posts = array_slice($this->posts, 0, 1);
        }
    }
}

<?php
use PHPUnit\Framework\TestCase;

class GeminiApiTest extends TestCase {
    protected function setUp(): void {
        // reset callbacks
        unset($GLOBALS['wp_remote_post_callback']);
        $GLOBALS['gemini_logs'] = [];
    }

    public function test_successful_call_returns_text() {
        $GLOBALS['wp_remote_post_callback'] = function($url, $args) {
            return [
                'response' => ['code' => 200],
                'body' => json_encode([
                    'candidates' => [
                        [
                            'content' => ['parts' => [['text' => 'hello']]],
                            'finishReason' => 'STOP'
                        ]
                    ]
                ])
            ];
        };
        $result = gemini_ai_writer_call_api('key', 'sys', 'prompt');
        $this->assertSame('hello', $result);
    }

    public function test_wp_error_is_returned_on_http_failure() {
        $GLOBALS['wp_remote_post_callback'] = function($url, $args) {
            return new WP_Error('fail', 'Network');
        };
        $result = gemini_ai_writer_call_api('key', 'sys', 'prompt');
        $this->assertTrue(is_wp_error($result));
        $this->assertSame('api_connection_error', $result->get_error_code());
    }
}

<?php
use PHPUnit\Framework\TestCase;

class QueueHandlerTest extends TestCase {
    protected function setUp(): void {
        $GLOBALS['transients'] = [];
        $GLOBALS['scheduled_single'] = [];
        $GLOBALS['post_meta'] = [];
    }

    public function test_process_single_item_calls_processor_when_not_rate_limited() {
        $called = 0;
        function gemini_ai_writer_process_queue_item($id) {
            global $called; $called = $id; return [];
        }
        $result = gemini_ai_writer_process_single_item(5);
        $this->assertTrue($result);
        $this->assertSame(5, $called);
    }

    public function test_process_single_item_schedules_event_when_rate_limited() {
        set_transient('gemini_ai_writer_minute_count', GEMINI_AI_WRITER_MINUTE_LIMIT);
        $result = gemini_ai_writer_process_single_item(7);
        $this->assertFalse($result);
        $this->assertNotEmpty($GLOBALS['scheduled_single']);
    }
}

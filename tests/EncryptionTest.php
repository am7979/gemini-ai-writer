<?php
use PHPUnit\Framework\TestCase;

class EncryptionTest extends TestCase {
    public function test_encrypt_and_decrypt_roundtrip() {
        $plain = 'secret-value';
        $encrypted = gemini_ai_writer_encrypt($plain);
        $this->assertNotSame($plain, $encrypted);
        $decrypted = gemini_ai_writer_decrypt($encrypted);
        $this->assertSame($plain, $decrypted);
    }
}

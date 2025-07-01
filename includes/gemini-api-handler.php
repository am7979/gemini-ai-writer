<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

/**
 * Remove wrapping Markdown code fences from the given text.
 *
 * Some LLM responses may wrap Markdown output inside a fenced code block like
 * ```markdown
 * ...content...
 * ```
 * This helper strips those fences so that Parsedown can properly convert the
 * Markdown to HTML.
 *
 * @param string $text Raw text returned from the API.
 * @return string Unwrapped text without code fences.
 */
function gemini_ai_writer_strip_code_fences( $text ) {
    if ( preg_match( '/^\s*```(?:[a-zA-Z0-9_-]+)?\n(.+?)\n```\s*$/s', $text, $m ) ) {
        return trim( $m[1] );
    }
    return $text;
}

/**
 * Test validity of a Gemini API key.
 *
 * @param string $api_key API key to check.
 * @return true|WP_Error True on success or WP_Error on failure.
 */
function gemini_ai_writer_get_proxy_settings() {
    $enabled = get_option( 'gemini_ai_writer_proxy_enabled', 'no' );
    if ( 'yes' !== $enabled ) {
        return null;
    }
    $host = get_option( 'gemini_ai_writer_proxy_host', '' );
    $port = get_option( 'gemini_ai_writer_proxy_port', '' );
    $type = get_option( 'gemini_ai_writer_proxy_type', 'http' );
    if ( empty( $host ) || empty( $port ) ) {
        return null;
    }
    return [ 'host' => $host, 'port' => $port, 'type' => $type ];
}

function gemini_ai_writer_set_socks5_proxy_type( $handle ) {
    curl_setopt( $handle, CURLOPT_PROXYTYPE, CURLPROXY_SOCKS5 );
}

function gemini_ai_writer_test_api_key( $api_key, $proxy = null ) {
    $url = 'https://generativelanguage.googleapis.com/v1beta/models?key=' . $api_key;
    $args = [ 'timeout' => 15, 'sslverify' => true ];
    if ( ! $proxy ) {
        $proxy = gemini_ai_writer_get_proxy_settings();
    }
    if ( $proxy ) {
        $args['proxy'] = $proxy['host'] . ':' . $proxy['port'];
        if ( 'socks5' === $proxy['type'] ) {
            add_action( 'http_api_curl', 'gemini_ai_writer_set_socks5_proxy_type' );
        }
    }
    $response = wp_remote_get( $url, $args );
    if ( $proxy && 'socks5' === $proxy['type'] ) {
        remove_action( 'http_api_curl', 'gemini_ai_writer_set_socks5_proxy_type' );
    }
    if ( is_wp_error( $response ) ) {
        return new WP_Error( 'api_connection_error', __( 'خطای ارتباط با Gemini API: ', 'gemini-ai-writer' ) . $response->get_error_message() );
    }
    $code = wp_remote_retrieve_response_code( $response );
    if ( 200 !== $code ) {
        $body = wp_remote_retrieve_body( $response );
        $message = __( 'اعتبارسنجی کلید API ناموفق بود.', 'gemini-ai-writer' );
        $decoded = json_decode( $body, true );
        if ( isset( $decoded['error']['message'] ) ) {
            $message = $decoded['error']['message'];
        }
        return new WP_Error( 'api_key_invalid', $message );
    }
    return true;
}

// تغییر در امضای تابع: اضافه کردن $internet_usage_enabled
function gemini_ai_writer_call_api( $api_key, $system_instruction, $user_request_prompt, $internet_usage_setting = 'enabled', $model = '' ) { // پیش‌فرض 'enabled'
    if ( empty( $model ) ) {
        $model = get_option( 'gemini_ai_writer_google_model', 'gemini-2.5-flash' );
    }
    $safe_model = preg_replace( '/[^a-zA-Z0-9\.\-_]/', '', $model );
    if ( empty( $safe_model ) ) {
        $safe_model = 'gemini-2.5-flash';
    }
    $api_url = 'https://generativelanguage.googleapis.com/v1beta/models/' . $safe_model . ':generateContent?key=' . $api_key;

    $request_data = [
        'contents' => [
            [
                'parts' => [ ['text' => $user_request_prompt] ]
            ]
        ],
        'systemInstruction' => [
            'parts' => [ ['text' => $system_instruction] ]
        ],
        'generationConfig' => [
            'temperature' => floatval( get_option( 'gemini_ai_writer_temperature', 0.7 ) ),
            'topK' => intval( get_option( 'gemini_ai_writer_top_k', 40 ) ),
            'topP' => floatval( get_option( 'gemini_ai_writer_top_p', 0.95 ) ),
            'maxOutputTokens' => 0, // Will be adjusted below
            // 'stopSequences' => ["\n\nHuman:", "\n\nAssistant:"] // Optional: if you see model trying to simulate conversation turns
        ]
    ];

    $max_tokens_option = get_option( 'gemini_ai_writer_max_output_tokens', '8192' );
    if ( 'dynamic' === $max_tokens_option ) {
        $max_tokens = ( strpos( $safe_model, 'gemini-2.5' ) === 0 ) ? 65535 : 8192;
    } else {
        $max_tokens = intval( $max_tokens_option );
    }
    $request_data['generationConfig']['maxOutputTokens'] = $max_tokens;

    // NEW: شرطی کردن اضافه شدن 'tools' بر اساس تنظیمات $internet_usage_setting
    if ( $internet_usage_setting === 'enabled' ) {
        $request_data['tools'] = [
            [ 'googleSearch' => new stdClass() ]
        ];
    }


    $request_body = json_encode( $request_data );

    // For debugging, log the exact request body
    // error_log('Gemini API Request Body: ' . $request_body);

    $args = [
        'method'    => 'POST',
        'headers'   => [ 'Content-Type' => 'application/json' ],
        'body'      => $request_body,
        'timeout'   => 180,
        'sslverify' => true,
    ];
    $proxy = gemini_ai_writer_get_proxy_settings();
    if ( $proxy ) {
        $args['proxy'] = $proxy['host'] . ':' . $proxy['port'];
        if ( 'socks5' === $proxy['type'] ) {
            add_action( 'http_api_curl', 'gemini_ai_writer_set_socks5_proxy_type' );
        }
    }
    $response = wp_remote_post( $api_url, $args );
    if ( $proxy && 'socks5' === $proxy['type'] ) {
        remove_action( 'http_api_curl', 'gemini_ai_writer_set_socks5_proxy_type' );
    }

    if ( is_wp_error( $response ) ) {
        gemini_ai_writer_log_message( 'Gemini API WP_Error: ' . $response->get_error_message() );
        return new WP_Error( 'api_connection_error', __( 'خطای ارتباط با Gemini API: ', 'gemini-ai-writer' ) . $response->get_error_message(), ['debug_wp_error_obj' => $response] );
    }

    $response_code = wp_remote_retrieve_response_code( $response );
    $response_body = wp_remote_retrieve_body( $response );
    $decoded_body = json_decode( $response_body, true );

    // Always log the full response body for easier debugging if things go wrong
    // error_log('Gemini API Full Response (Code: ' . $response_code . '): ' . $response_body);

    if ( $response_code < 200 || $response_code >= 300 ) {
        $error_message = __( 'خطای ناشناخته از Gemini API.', 'gemini-ai-writer' );
        if ( isset( $decoded_body['error']['message'] ) ) {
            $error_message = $decoded_body['error']['message'];
        } elseif ( !empty($response_body) ) {
             $error_message = wp_strip_all_tags( $response_body );
        }
        gemini_ai_writer_log_message( "Gemini API HTTP Error {$response_code}: {$error_message}. Full Body: {$response_body}" );
        return new WP_Error( 'api_http_error', sprintf( __( 'Gemini API خطای HTTP (کد %d) برگرداند: %s', 'gemini-ai-writer' ), $response_code, $error_message ), ['debug_response_body' => $response_body] );
    }

    $candidate = $decoded_body['candidates'][0] ?? null;

    if ( !$candidate ) {
        gemini_ai_writer_log_message( "Gemini API Error: No candidates found in response. Full Body: {$response_body}" );
        return new WP_Error( 'api_no_candidates', __( 'هیچ خروجی‌ای از Gemini API دریافت نشد.', 'gemini-ai-writer' ), ['debug_response_body' => $response_body] );
    }

    $finish_reason = $candidate['finishReason'] ?? 'UNKNOWN';
    $generated_text = $candidate['content']['parts'][0]['text'] ?? '';
    $trimmed_text = trim( $generated_text );

    if ( $finish_reason !== 'STOP' && $finish_reason !== 'MAX_TOKENS' ) {
        // Log unusual finish reasons like SAFETY, RECITATION, OTHER
        $safety_ratings_debug = isset($candidate['safetyRatings']) ? ' SafetyRatings: ' . json_encode($candidate['safetyRatings']) : '';
        gemini_ai_writer_log_message( "Gemini API unusual finish reason: {$finish_reason}.{$safety_ratings_debug} Text: {$trimmed_text}. Full Body: {$response_body}" );
        if ( $finish_reason === 'SAFETY' ) {
             return new WP_Error('api_safety_block', __('تولید محتوا به دلیل ملاحظات ایمنی توسط Gemini API متوقف شد.', 'gemini-ai-writer') . $safety_ratings_debug, ['debug_response_body' => $response_body, 'finish_reason' => $finish_reason]);
        }
        // For other non-STOP reasons, if text is empty, it's an issue.
        if(empty($trimmed_text)){
             return new WP_Error('api_finish_reason_other_no_text', sprintf(__('تولید محتوا توسط Gemini API به دلیل %s متوقف شد و متنی تولید نشد.', 'gemini-ai-writer'), $finish_reason), ['debug_response_body' => $response_body, 'finish_reason' => $finish_reason]);
        }
    }

    if ( empty($trimmed_text) ) {
        // If text is empty even with a STOP or MAX_TOKENS, it's still problematic
        gemini_ai_writer_log_message( "Gemini API Error: Empty text received. Finish Reason: {$finish_reason}. Full Body: {$response_body}" );
        return new WP_Error( 'api_empty_output', sprintf(__( 'Gemini API پاسخ خالی برگرداند. دلیل پایان: %s.', 'gemini-ai-writer' ), $finish_reason), ['debug_response_body' => $response_body, 'finish_reason' => $finish_reason] );
    }

    // Check for the "I will give you..." pattern if the finish_reason is STOP but output is still short
    $introductory_phrase = "متوجه شدم. در اینجا"; // Or a more generic part of it
    if ( $finish_reason === 'STOP' && strpos($trimmed_text, $introductory_phrase) === 0 && strlen($trimmed_text) < 250 ) {
        gemini_ai_writer_log_message( "Gemini API Warning: Output seems to be only an introductory phrase. Finish Reason: {$finish_reason}. Text: {$trimmed_text}. Full Body: {$response_body}" );
        // You might still return this, or treat it as an error if it's consistently too short
        // For now, we'll let it pass but it has been logged.
    }


    return gemini_ai_writer_strip_code_fences( $trimmed_text );
}

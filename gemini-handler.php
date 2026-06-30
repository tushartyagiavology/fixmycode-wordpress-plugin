<?php
if (!defined('ABSPATH')) exit;

function fmc_fetch_gemini_patch($error_message, $file_path, $line_number, $code_context) {
    $api_key = get_option('fmc_gemini_api_key', '');
    
    if (empty($api_key)) {
        return json_encode([
            'bug_analysis' => 'API Key is missing. Please save your key in the dashboard settings configuration card.',
            'vulnerable_code' => 'N/A',
            'remediation_patch' => 'N/A',
            'patch_safety_status' => 'red'
        ]);
    }

    // The clean, standard target URL passing the key as a query parameter
    $endpoint = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent?key=' . trim($api_key);
    $system_instruction = "You are an autonomous WordPress code assistant. Translate complex PHP technical errors into plain, simple language that an everyday user or junior student can understand easily. Provide a clear fix.
    
You MUST output a strict, raw JSON payload matching these keys exactly. Do NOT wrap code snippets inside markdown backticks (like ```php) within the JSON values—just provide the raw code text directly:
{
  \"bug_analysis\": \"Write a brief, easy-to-understand explanation of what went wrong in plain, non-technical words.\",
  \"vulnerable_code\": \"The EXACT original line or snippet of code from the context provided that must be removed.\",
  \"remediation_patch\": \"The updated, corrected replacement code snippet that resolves the error safely. Use plain code text without backticks.\",
  \"patch_safety_status\": \"green\"
}";

    $prompt = "Error Intercepted: $error_message\nFile Target: $file_path on line $line_number\n\nCode Segment Snapshot Context:\n```php\n$code_context\n```";

    $body = [
        'contents' => [
            [
                'parts' => [['text' => $prompt]]
            ]
        ],
        'systemInstruction' => [
            'parts' => [['text' => $system_instruction]]
        ],
        'generationConfig' => [
            'responseMimeType' => 'application/json',
            'temperature' => 0.2
        ]
    ];

    // Clean execution without conflicting OAuth tokens or headers
    $response = wp_remote_post($endpoint, [
        'headers' => [
            'Content-Type' => 'application/json'
        ],
        'body'    => json_encode($body),
        'timeout' => 25
    ]);

    if (is_wp_error($response)) {
        return json_encode([
            'bug_analysis' => 'Network error: Unable to connect to Google API servers. ' . $response->get_error_message(),
            'vulnerable_code' => 'N/A',
            'remediation_patch' => 'N/A',
            'patch_safety_status' => 'red'
        ]);
    }

    $response_code = wp_remote_retrieve_response_code($response);
    if ($response_code !== 200) {
        $raw_error_message = wp_remote_retrieve_body($response);
        return json_encode([
            'bug_analysis' => 'Gemini API rejected request. Status: ' . $response_code . '. Platform Message: ' . substr(strip_tags($raw_error_message), 0, 150),
            'vulnerable_code' => 'N/A',
            'remediation_patch' => 'N/A',
            'patch_safety_status' => 'red'
        ]);
    }

    $data = json_decode(wp_remote_retrieve_body($response), true);
    if (!empty($data['candidates'][0]['content']['parts'][0]['text'])) {
        return $data['candidates'][0]['content']['parts'][0]['text'];
    }

    return json_encode([
        'bug_analysis' => 'The AI received the call but returned an empty response format packet.',
        'vulnerable_code' => 'N/A',
        'remediation_patch' => 'N/A',
        'patch_safety_status' => 'red'
    ]);
}
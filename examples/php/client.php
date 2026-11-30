<?php
// EmailCheckPro API example: single, batch.
// PHP 8 with the curl extension.
//   export EMAILCHECKPRO_API_KEY=sk_your_api_key
//   MODE=single php client.php
// Environment: MODE, SERVICE_TYPE, IDENTIFIER, IDENTIFIERS, FILE, COUNTRY, TASK_ID, API_BASE_URL.

function env(string $name, string $fallback): string
{
    $v = getenv($name);
    return $v === false ? $fallback : $v;
}

$base = rtrim(env('API_BASE_URL', 'https://api.emailcheckpro.com'), '/');
$key = env('EMAILCHECKPRO_API_KEY', '');
$defaultService = ['single' => 'email_avatar', 'batch' => 'email_avatar'];
$mode = env('MODE', 'single');
if ($key === '') { fwrite(STDERR, "Set EMAILCHECKPRO_API_KEY first.\n"); exit(1); }
if (!isset($defaultService[$mode])) { fwrite(STDERR, 'MODE must be one of: ' . implode(', ', array_keys($defaultService)) . "\n"); exit(1); }
$service = env('SERVICE_TYPE', $defaultService[$mode]);

function call(string $method, string $path, $body = null, int $timeout = 330): array
{
    global $base, $key;
    $ch = curl_init($base . $path);
    $headers = ['X-API-Key: ' . $key];
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
    if (is_string($body)) {
        $headers[] = 'Content-Type: application/json';
        curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    } elseif (is_array($body)) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, $body); // multipart; keys keep insertion order
    }
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    $raw = curl_exec($ch);
    if ($raw === false) { fwrite(STDERR, curl_error($ch) . "\n"); exit(1); }
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $payload = json_decode($raw, true);
    if ($status >= 300) { fwrite(STDERR, "HTTP $status: code={$payload['code']} msg={$payload['msg']}\n"); exit(1); }
    return $payload;
}

if ($mode === 'single') {
    $result = call('POST', '/api/v1/check', json_encode(['service_type' => $service, 'identifier' => env('IDENTIFIER', 'user0001@example.com')]), 60);
} elseif ($mode === 'batch') {
    $result = call('POST', '/api/v1/batch-check', json_encode(['service_type' => $service, 'identifiers' => explode(',', env('IDENTIFIERS', 'user0001@example.com,user0002@example.com,user0003@example.com'))]));
} elseif ($mode === 'image') {
    $result = call('POST', '/api/v1/image/profile', ['service_type' => $service, 'file' => new CURLFile(env('FILE', 'portrait.jpg'))], 60);
} else {
    $taskId = env('TASK_ID', '');
    if ($taskId === '') {
        $form = ['service_type' => $service];
        $country = env('COUNTRY', '');
        if ($country !== '') { $form['country'] = $country; }
        $form['file'] = new CURLFile(env('FILE', '../emails.txt'));
        $taskId = call('POST', '/api/v1/bulk-tasks', $form)['data']['id'];
        fwrite(STDERR, "task id: $taskId\n");
    }
    while (true) {
        $result = call('GET', '/api/v1/bulk-tasks/' . rawurlencode($taskId), null, 60);
        $status = $result['data']['status'];
        fwrite(STDERR, "status: $status\n");
        if ($status !== 'processing') { break; }
        sleep(30); // poll no more often than every 30 seconds
    }
}
echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), "\n";

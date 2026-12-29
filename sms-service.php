<?php
function smsNormalizePhone(string $phone): ?string {
    $phone = preg_replace('/[\s()-]+/', '', trim($phone));
    if (str_starts_with($phone, '+')) { $phone = substr($phone, 1); }
    if (preg_match('/^07\d{8}$/D', $phone)) { $phone = '94' . substr($phone, 1); }
    return preg_match('/^947\d{8}$/D', $phone) ? $phone : null;
}
function smsConfig(): array {
    $path = getenv('DONORBRIDGE_SMS_CONFIG') ?: 'C:/Users/Admin/AppData/Local/DonorBridge/sms-config.json';
    $raw = @file_get_contents($path);
    $config = $raw === false ? null : json_decode($raw, true);
    if (!is_array($config) || empty($config['user_id']) || empty($config['api_key']) || empty($config['sender_id'])) {
        throw new RuntimeException('SMS settings are unavailable to this PHP process.');
    }
    return $config;
}
function smsSend(array $config, string $phone, string $message): string {
    if (smsNormalizePhone($phone) !== $phone || strlen($message) > 621 || $message === '') {
        throw new InvalidArgumentException('Invalid SMS destination or message.');
    }
    $curl = curl_init('https://app.notify.lk/api/v1/send');
    curl_setopt_array($curl, [CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 10, CURLOPT_TIMEOUT => 25,
        CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_POSTFIELDS => http_build_query(['user_id' => $config['user_id'],
            'api_key' => $config['api_key'], 'sender_id' => $config['sender_id'],
            'to' => $phone, 'message' => $message])]);
    $body = curl_exec($curl);
    $code = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $curlError = curl_errno($curl);
    curl_close($curl);
    if ($curlError !== 0) { return 'curl_' . $curlError; }
    if ($code < 200 || $code >= 300) { return 'http_' . (int)$code . ' - ' . smsFailureCategory((string)$body); }
    $result = json_decode($body, true);
    if (($result['status'] ?? '') === 'success') { return 'accepted'; }
    if (($result['status'] ?? '') === 'error') { return 'rejected'; }
    return 'unknown';
}

// Only fixed labels leave this function; provider bodies may contain private values.
function smsFailureCategory(string $body): string {
    $response = json_decode($body, true);
    if (!is_array($response)) { return 'Provider returned an unrecognized response.'; }
    $text = '';
    foreach (['message','error','errors','data'] as $field) {
        if (isset($response[$field])) { $text .= ' ' . json_encode($response[$field]); }
    }
    if (preg_match('/api.?key|user.?id|credential|authenticat|unauthori/i', $text)) { return 'Provider reports an API credentials or authorization issue.'; }
    if (preg_match('/sender/i', $text)) { return 'Provider reports a Sender ID issue.'; }
    if (preg_match('/balance|credit|fund/i', $text)) { return 'Provider reports a balance or credit issue.'; }
    if (preg_match('/recipient|mobile|phone|destination/i', $text)) { return 'Provider reports a recipient number issue.'; }
    if (preg_match('/inactive|suspend|disabled|verif/i', $text)) { return 'Provider reports an account activation or verification issue.'; }
    return 'Provider rejected the request; the reason could not be safely classified.';
}

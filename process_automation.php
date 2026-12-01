<?php
declare(strict_types=1);
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/integration_settings.php';

$cronKey = getenv('AUTOMATION_CRON_KEY') ?: '';
if (PHP_SAPI !== 'cli') {
    $provided = $_GET['key'] ?? '';
    if ($cronKey === '' || !hash_equals($cronKey, $provided)) {
        http_response_code(403);
        exit('Forbidden');
    }
}

function metaRequest(string $url, array $payload, string $accessToken): array
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $accessToken, 'Content-Type: application/json'],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 30,
    ]);
    $body = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);
    if ($body === false || $status < 200 || $status >= 300) {
        return ['ok' => false, 'status' => $status, 'body' => $body ?: $error];
    }
    $decoded = json_decode($body, true);
    return ['ok' => true, 'status' => $status, 'body' => $decoded ?? $body];
}

$jobs = db()->query("SELECT * FROM automation_jobs WHERE status='scheduled' AND scheduled_for<=NOW() ORDER BY scheduled_for ASC LIMIT 20")->fetchAll();
$count = 0;
foreach ($jobs as $job) {
    db()->prepare("UPDATE automation_jobs SET status='processing',updated_at=NOW() WHERE id=? AND status='scheduled'")
        ->execute([$job['id']]);
    $payload = json_decode((string)$job['payload'], true) ?: [];
    $result = null;
    $settings = get_integration_settings((int)$job['user_id']);

    if ($job['channel'] === 'whatsapp') {
        $token = decrypt_integration_secret($settings['whatsapp_access_token_encrypted'] ?? '');
        $phoneId = $settings['whatsapp_phone_number_id'] ?: '';
        $version = getenv('WA_API_VERSION') ?: 'v23.0';
        $recipients = db()->prepare('SELECT phone FROM contacts WHERE user_id=? AND phone IS NOT NULL AND phone<>""');
        $recipients->execute([$job['user_id']]);
        $phones = $recipients->fetchAll(PDO::FETCH_COLUMN);
        if (!$token || !$phoneId) {
            $result = ['ok' => false, 'body' => 'WA_ACCESS_TOKEN ou WA_PHONE_NUMBER_ID não configurados'];
        } elseif (!$phones) {
            $result = ['ok' => false, 'body' => 'Nenhum telefone cadastrado em Contatos'];
        } else {
            $failures = [];
            $successes = 0;
            foreach ($phones as $phone) {
                $phone = preg_replace('/\D+/', '', (string)$phone);
                $request = [
                    'messaging_product' => 'whatsapp',
                    'to' => $phone,
                    'type' => 'text',
                    'text' => ['preview_url' => false, 'body' => (string)($payload['message'] ?? '')],
                ];
                $response = metaRequest("https://graph.facebook.com/{$version}/{$phoneId}/messages", $request, $token);
                if ($response['ok']) $successes++; else $failures[] = $phone . ': ' . substr((string)json_encode($response['body']), 0, 300);
            }
            $result = ['ok' => !$failures, 'successes' => $successes, 'failures' => $failures];
        }
    } else {
        $token = decrypt_integration_secret($settings['instagram_access_token_encrypted'] ?? '');
        $accountId = $settings['instagram_business_account_id'] ?: '';
        $version = getenv('IG_API_VERSION') ?: 'v23.0';
        if (!$token || !$accountId) {
            $result = ['ok' => false, 'body' => 'IG_ACCESS_TOKEN ou IG_BUSINESS_ACCOUNT_ID não configurados'];
        } else {
            $container = metaRequest("https://graph.facebook.com/{$version}/{$accountId}/media", [
                'image_url' => (string)($payload['image_url'] ?? ''),
                'caption' => (string)($payload['caption'] ?? ''),
            ], $token);
            if (!$container['ok']) {
                $result = $container;
            } else {
                $containerId = $container['body']['id'] ?? '';
                $published = metaRequest("https://graph.facebook.com/{$version}/{$accountId}/media_publish", [
                    'creation_id' => $containerId,
                ], $token);
                $result = $published;
            }
        }
    }

    $ok = (bool)($result['ok'] ?? false);
    db()->prepare("UPDATE automation_jobs SET status=?,result=?,updated_at=NOW() WHERE id=?")
        ->execute([$ok ? ($job['channel'] === 'whatsapp' ? 'sent' : 'published') : 'failed', json_encode($result, JSON_UNESCAPED_UNICODE), $job['id']]);
    if ($ok) $count++;
}

echo 'Processed jobs: ' . $count . PHP_EOL;

<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

function get_integration_settings(int $userId): array
{
    $query = db()->prepare('SELECT * FROM user_integrations WHERE user_id=?');
    $query->execute([$userId]);
    return $query->fetch() ?: [
        'user_id' => $userId,
        'newsletter_from_email' => '',
        'newsletter_smtp_mode' => 'custom',
        'smtp_host' => '',
        'smtp_port' => 587,
        'smtp_username' => '',
        'smtp_password_encrypted' => '',
        'smtp_encryption' => 'tls',
        'whatsapp_phone_number_id' => '',
        'whatsapp_access_token_encrypted' => '',
        'instagram_business_account_id' => '',
        'instagram_access_token_encrypted' => '',
    ];
}

function encrypt_integration_secret(string $secret): string
{
    $configuredKey = getenv('APP_ENCRYPTION_KEY') ?: '';
    if (strlen($configuredKey) < 32) {
        throw new RuntimeException('Configure APP_ENCRYPTION_KEY com pelo menos 32 caracteres antes de salvar credenciais.');
    }

    $key = hash('sha256', $configuredKey, true);
    $iv = random_bytes(12);
    $tag = '';
    $ciphertext = openssl_encrypt($secret, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
    if ($ciphertext === false) {
        throw new RuntimeException('Não foi possível proteger a credencial.');
    }
    return base64_encode($iv . $tag . $ciphertext);
}

function decrypt_integration_secret(?string $encryptedSecret): string
{
    if (!$encryptedSecret) {
        return '';
    }

    $configuredKey = getenv('APP_ENCRYPTION_KEY') ?: '';
    if (strlen($configuredKey) < 32) {
        throw new RuntimeException('Configure APP_ENCRYPTION_KEY com pelo menos 32 caracteres para acessar credenciais salvas.');
    }

    $payload = base64_decode($encryptedSecret, true);
    if ($payload === false || strlen($payload) < 29) {
        throw new RuntimeException('A credencial salva está inválida.');
    }

    $key = hash('sha256', $configuredKey, true);
    $secret = openssl_decrypt(substr($payload, 28), 'aes-256-gcm', $key, OPENSSL_RAW_DATA, substr($payload, 0, 12), substr($payload, 12, 16));
    if ($secret === false) {
        throw new RuntimeException('Não foi possível descriptografar a credencial; confira APP_ENCRYPTION_KEY.');
    }
    return $secret;
}

function save_integration_settings(int $userId, array $settings): void
{
    $columns = [
        'newsletter_from_email',
        'newsletter_smtp_mode',
        'smtp_host',
        'smtp_port',
        'smtp_username',
        'smtp_password_encrypted',
        'smtp_encryption',
        'whatsapp_phone_number_id',
        'whatsapp_access_token_encrypted',
        'instagram_business_account_id',
        'instagram_access_token_encrypted',
    ];
    $values = [];
    foreach ($columns as $column) {
        $values[] = $settings[$column] ?? null;
    }
    $updates = implode(',', array_map(static fn(string $column): string => "{$column}=VALUES({$column})", $columns));
    $sql = 'INSERT INTO user_integrations (user_id,' . implode(',', $columns) . ') VALUES (' .
        implode(',', array_fill(0, count($columns) + 1, '?')) .
        ') ON DUPLICATE KEY UPDATE ' . $updates . ',updated_at=CURRENT_TIMESTAMP';
    db()->prepare($sql)->execute([$userId, ...$values]);
}

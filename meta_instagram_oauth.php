<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_auth();

$appId = trim((string)(getenv('IG_APP_ID') ?: ''));
$appSecret = trim((string)(getenv('IG_APP_SECRET') ?: ''));
$redirectUri = trim((string)(getenv('IG_REDIRECT_URI') ?: (APP_URL . '/meta_instagram_oauth.php')));
$error = null;
$message = null;
$valuesToConfigure = [];

function instagramRequest(string $url, array $fields = [], bool $post = false): array
{
    $ch = curl_init($url);
    $options = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 30,
    ];
    if ($post) {
        $options[CURLOPT_POST] = true;
        $options[CURLOPT_POSTFIELDS] = http_build_query($fields);
        $options[CURLOPT_HTTPHEADER] = ['Content-Type: application/x-www-form-urlencoded'];
    }
    curl_setopt_array($ch, $options);
    $body = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);
    $decoded = json_decode((string)$body, true);
    return [
        'ok' => $body !== false && $status >= 200 && $status < 300,
        'status' => $status,
        'body' => $decoded ?? (string)$body,
        'curl_error' => $curlError,
    ];
}

function updateLocalEnvironment(array $values): bool
{
    $envPath = __DIR__ . '/.env';
    if (!is_file($envPath) || !is_writable($envPath)) {
        return false;
    }
    $lines = file($envPath, FILE_IGNORE_NEW_LINES);
    $found = [];
    foreach ($lines as $index => $line) {
        $trimmed = ltrim($line);
        if ($trimmed === '' || str_starts_with($trimmed, '#') || !str_contains($line, '=')) {
            continue;
        }
        [$key] = explode('=', $line, 2);
        $key = trim($key);
        if (array_key_exists($key, $values)) {
            $lines[$index] = $key . '=' . $values[$key];
            $found[$key] = true;
        }
    }
    foreach ($values as $key => $value) {
        if (!isset($found[$key])) {
            $lines[] = $key . '=' . $value;
        }
    }
    return file_put_contents($envPath, implode(PHP_EOL, $lines) . PHP_EOL, LOCK_EX) !== false;
}

$code = trim((string)($_GET['code'] ?? ''));
if ($code !== '') {
    if ($appId === '' || $appSecret === '') {
        $error = 'Configure IG_APP_ID e IG_APP_SECRET no ambiente.';
    } else {
        $short = instagramRequest('https://api.instagram.com/oauth/access_token', [
            'client_id' => $appId,
            'client_secret' => $appSecret,
            'grant_type' => 'authorization_code',
            'redirect_uri' => $redirectUri,
            'code' => $code,
        ], true);

        if (!$short['ok']) {
            $error = 'Falha ao obter o token curto do Instagram.';
            error_log('Instagram OAuth short-token error: ' . json_encode($short));
        } else {
            $shortToken = (string)($short['body']['access_token'] ?? '');
            $instagramUserId = (string)($short['body']['user_id'] ?? '');
            if ($shortToken === '' || $instagramUserId === '') {
                $error = 'A resposta do Instagram não trouxe access_token ou user_id.';
            } else {
                $longQuery = http_build_query([
                    'grant_type' => 'ig_exchange_token',
                    'client_secret' => $appSecret,
                    'access_token' => $shortToken,
                ]);
                $long = instagramRequest('https://graph.instagram.com/access_token?' . $longQuery);

                if (!$long['ok']) {
                    $error = 'Falha ao trocar o token curto por token de longa duração.';
                    error_log('Instagram OAuth exchange error: ' . json_encode($long));
                } else {
                    $longToken = (string)($long['body']['access_token'] ?? '');
                    if ($longToken === '') {
                        $error = 'A resposta não trouxe o token de longa duração.';
                    } else {
                        $valuesToConfigure = [
                            'IG_ACCESS_TOKEN' => $longToken,
                            'IG_BUSINESS_ACCOUNT_ID' => $instagramUserId,
                        ];
                        foreach ($valuesToConfigure as $key => $value) {
                            putenv($key . '=' . $value);
                        }
                        $saved = updateLocalEnvironment($valuesToConfigure);
                        $message = $saved
                            ? 'Token obtido e salvo no .env local.'
                            : 'Token obtido, mas não foi possível salvar no .env local.';
                    }
                }
            }
        }
    }
}

$oauthError = trim((string)($_GET['error_description'] ?? $_GET['error'] ?? ''));
if ($oauthError !== '') {
    $error = $oauthError;
}

$authorizeParams = http_build_query([
    'client_id' => $appId,
    'redirect_uri' => $redirectUri,
    'response_type' => 'code',
    'scope' => 'instagram_business_basic,instagram_business_content_publish',
]);
$authorizeUrl = 'https://www.instagram.com/oauth/authorize?' . $authorizeParams;

$pageTitle = 'Conectar Instagram';
require __DIR__ . '/partials/header.php';
?>
<div class="row justify-content-center"><div class="col-lg-8"><div class="panel">
  <div class="eyebrow">Meta / Instagram</div>
  <h1 class="page-title h3">Conectar conta profissional</h1>
  <?php if ($message): ?><div class="alert alert-success"><?= e($message) ?></div><?php endif; ?>
  <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
  <?php if ($appId === '' || $appSecret === ''): ?>
    <div class="alert alert-warning">Preencha IG_APP_ID e IG_APP_SECRET no ambiente antes de continuar.</div>
  <?php else: ?>
    <p>A conta precisa ser profissional ou criador e estar vinculada ao aplicativo configurado na Meta.</p>
    <p class="small text-muted">URL de callback cadastrada no aplicativo: <code><?= e($redirectUri) ?></code></p>
    <?php if ($valuesToConfigure): ?>
      <?php foreach ($valuesToConfigure as $key => $value): ?>
        <label class="form-label mt-2"><?= e($key) ?></label>
        <input class="form-control" type="password" readonly value="<?= e($value) ?>">
      <?php endforeach; ?>
    <?php else: ?>
      <a class="btn btn-primary" href="<?= e($authorizeUrl) ?>">Autorizar com Instagram</a>
    <?php endif; ?>
  <?php endif; ?>
</div></div></div>
<?php require __DIR__ . '/partials/footer.php'; ?>

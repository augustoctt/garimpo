<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/integration_settings.php';
require_auth();
$user = current_user();

$appId = trim((string)(getenv('IG_APP_ID') ?: ''));
$appSecret = trim((string)(getenv('IG_APP_SECRET') ?: ''));
$encryptionReady = strlen(getenv('APP_ENCRYPTION_KEY') ?: '') >= 32;
$redirectUri = trim((string)(getenv('IG_REDIRECT_URI') ?: (APP_URL . '/meta_instagram_oauth.php')));
$error = null;
$message = null;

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

$code = trim((string)($_GET['code'] ?? ''));
if ($code !== '') {
    $expectedState = $_SESSION['instagram_oauth_state'] ?? '';
    unset($_SESSION['instagram_oauth_state']);
    if ($expectedState === '' || !hash_equals($expectedState, (string)($_GET['state'] ?? ''))) {
        $error = 'A autorização expirou ou não corresponde a esta sessão. Tente conectar novamente.';
    } elseif (!$encryptionReady) {
        $error = 'Configure APP_ENCRYPTION_KEY no serviço antes de conectar o Instagram.';
    } elseif ($appId === '' || $appSecret === '') {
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
            error_log('Instagram OAuth short-token request failed with HTTP ' . $short['status']);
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
                    error_log('Instagram OAuth token exchange failed with HTTP ' . $long['status']);
                } else {
                    $longToken = (string)($long['body']['access_token'] ?? '');
                    if ($longToken === '') {
                        $error = 'A resposta não trouxe o token de longa duração.';
                    } else {
                        try {
                            $settings = get_integration_settings((int)$user['id']);
                            save_integration_settings((int)$user['id'], [
                                ...$settings,
                                'instagram_access_token_encrypted' => encrypt_integration_secret($longToken),
                                'instagram_business_account_id' => $instagramUserId,
                            ]);
                            flash('success', 'Instagram conectado à sua conta.');
                            redirect('automation.php');
                        } catch (RuntimeException $exception) {
                            $error = $exception->getMessage();
                        }
                    }
                }
            }
        }
    }
}

$oauthError = trim((string)($_GET['error_description'] ?? $_GET['error'] ?? ''));
if ($oauthError !== '') {
    $error = $oauthError;
    unset($_SESSION['instagram_oauth_state']);
}

$state = '';
if ($code === '' && $oauthError === '') {
    $state = bin2hex(random_bytes(32));
    $_SESSION['instagram_oauth_state'] = $state;
}
$authorizeParams = http_build_query([
    'client_id' => $appId,
    'redirect_uri' => $redirectUri,
    'response_type' => 'code',
    'state' => $state,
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
  <?php if (!$encryptionReady): ?>
    <div class="alert alert-warning">Configure APP_ENCRYPTION_KEY no serviço antes de conectar o Instagram.</div>
  <?php elseif ($appId === '' || $appSecret === ''): ?>
    <div class="alert alert-warning">Preencha IG_APP_ID e IG_APP_SECRET no ambiente antes de continuar.</div>
  <?php else: ?>
    <p>A conta precisa ser profissional ou criador e estar vinculada ao aplicativo configurado na Meta.</p>
    <p class="small text-muted">URL de callback cadastrada no aplicativo: <code><?= e($redirectUri) ?></code></p>
    <a class="btn btn-primary" href="<?= e($authorizeUrl) ?>">Autorizar com Instagram</a>
  <?php endif; ?>
</div></div></div>
<?php require __DIR__ . '/partials/footer.php'; ?>

<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/catalog.php';
require_once __DIR__ . '/includes/integration_settings.php';
require_auth();
if (!is_file(__DIR__ . '/vendor/autoload.php')) {
    $error = 'Configure as dependências do projeto com composer install antes de enviar e-mails.';
} else {
    require_once __DIR__ . '/vendor/autoload.php';
}

$user = current_user();
$message = null;
$error = $error ?? null;
$settings = get_integration_settings((int)$user['id']);
$encryptionReady = strlen(getenv('APP_ENCRYPTION_KEY') ?: '') >= 32;
$hasDefaultSmtp = (bool)(getenv('SMTP_HOST') && getenv('SMTP_USER') && getenv('SMTP_PASS'));
$newsletterSettingsComplete = !empty($settings['newsletter_from_email']) && (
    ($settings['newsletter_smtp_mode'] === 'default' && $hasDefaultSmtp) ||
    ($settings['newsletter_smtp_mode'] === 'custom' && $encryptionReady && $settings['smtp_host'] && $settings['smtp_username'] && $settings['smtp_password_encrypted'])
);
$showSettings = !$newsletterSettingsComplete || isset($_GET['settings']);
$subject = trim($_POST['subject'] ?? 'Novidades da semana · Garimpo Brechó');
$customMessage = trim($_POST['custom_message'] ?? 'Separamos peças novas do nosso acervo para você garimpar primeiro:');
$productsQuery = db()->prepare("SELECT name, category, subcategory, size, price, entry_date, image_url FROM products WHERE user_id=? AND status='Disponível' AND entry_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) ORDER BY entry_date DESC, id DESC");
$productsQuery->execute([$user['id']]);
$products = $productsQuery->fetchAll();
$subscriberQuery = db()->prepare('SELECT name, email FROM contacts WHERE user_id=? AND newsletter_opt_in=1 AND email IS NOT NULL AND email <> "" ORDER BY name');
$subscriberQuery->execute([$user['id']]);
$subscribers = $subscriberQuery->fetchAll();

$buildEmail = static function (array $products, string $recipientName, string $subject, string $customMessage, callable $imageSource): string {
    $rows = '';
    foreach (array_chunk($products, 2) as $row) {
        $cards = '';
        foreach ($row as $product) {
            $image = $imageSource($product);
            $cards .= '<td style="width:50%;padding:10px;vertical-align:top"><img src="' . htmlspecialchars($image, ENT_QUOTES, 'UTF-8') . '" alt="' . htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8') . '" style="width:100%;height:190px;object-fit:cover;border-radius:12px"><h3 style="margin:12px 0 4px;color:#29233d;font-size:18px">' . htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8') . '</h3><p style="margin:0;color:#756f7e;font-size:13px">' . htmlspecialchars($product['category'] . ' · ' . $product['size'], ENT_QUOTES, 'UTF-8') . '</p><strong style="display:block;margin-top:8px;color:#c96b5c;font-size:18px">R$ ' . number_format((float)$product['price'], 2, ',', '.') . '</strong></td>';
        }
        if (count($row) === 1) $cards .= '<td style="width:50%"></td>';
        $rows .= '<tr>' . $cards . '</tr>';
    }
    $intro = $recipientName ? 'Olá, ' . htmlspecialchars($recipientName, ENT_QUOTES, 'UTF-8') . '!' : 'Olá!';
    return '<!doctype html><html><body style="margin:0;background:#f7f4ef;font-family:Arial,sans-serif;color:#29233d"><div style="max-width:680px;margin:0 auto;padding:24px 12px"><div style="background:#29233d;color:#fff;padding:34px 28px;border-radius:18px 18px 0 0"><div style="font-size:13px;letter-spacing:2px;text-transform:uppercase;color:#f2c6a8">Garimpo Brechó</div><h1 data-newsletter-subject style="margin:12px 0 0;font-size:32px">' . htmlspecialchars($subject, ENT_QUOTES, 'UTF-8') . '</h1></div><div style="background:#fff;padding:28px;border-radius:0 0 18px 18px"><p>' . $intro . '</p><p data-newsletter-message>' . nl2br(htmlspecialchars($customMessage, ENT_QUOTES, 'UTF-8')) . '</p><table role="presentation" style="width:100%;border-collapse:collapse">' . $rows . '</table><p style="margin-top:24px;color:#756f7e;font-size:13px">Os itens estão sujeitos à disponibilidade. Acesse o Garimpo Brechó para saber mais.</p></div><p style="text-align:center;color:#756f7e;font-size:12px;margin:18px">Você recebe este e-mail porque optou por receber a newsletter.</p></div><script>window.addEventListener("message",function(event){if(!event.data)return;var title=document.querySelector("[data-newsletter-subject]"),message=document.querySelector("[data-newsletter-message]");if(title&&typeof event.data.subject==="string")title.textContent=event.data.subject;if(message&&typeof event.data.message==="string")message.textContent=event.data.message;});</script></body></html>';
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    if (($_POST['action'] ?? '') === 'save_newsletter_settings') {
        $fromEmail = trim($_POST['newsletter_from_email'] ?? '');
        $smtpMode = $_POST['newsletter_smtp_mode'] ?? 'custom';
        $smtpHost = trim($_POST['smtp_host'] ?? '');
        $smtpPort = filter_var($_POST['smtp_port'] ?? 587, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 65535]]);
        $smtpUsername = trim($_POST['smtp_username'] ?? '');
        $smtpPassword = $_POST['smtp_password'] ?? '';
        $smtpEncryption = $_POST['smtp_encryption'] ?? 'tls';
        if (!filter_var($fromEmail, FILTER_VALIDATE_EMAIL)) {
            $error = 'Informe um endereço de e-mail válido para o remetente.';
        } elseif (!in_array($smtpMode, ['default', 'custom'], true)) {
            $error = 'Escolha a configuração de SMTP.';
        } elseif ($smtpMode === 'custom' && (
            $smtpHost === '' || $smtpPort === false || $smtpUsername === '' ||
            !in_array($smtpEncryption, ['tls', 'ssl'], true) ||
            ($smtpPassword === '' && empty($settings['smtp_password_encrypted']))
        )) {
            $error = 'Preencha host, porta, usuário, segurança e senha do SMTP.';
        } elseif ($smtpMode === 'default' && !$hasDefaultSmtp) {
            $error = 'A configuração padrão de e-mail ainda não está disponível. Informe seu SMTP próprio.';
        } else {
            try {
                $encryptedPassword = $settings['smtp_password_encrypted'] ?? '';
                if ($smtpMode === 'custom' && $smtpPassword !== '') {
                    $encryptedPassword = encrypt_integration_secret($smtpPassword);
                }
                save_integration_settings((int)$user['id'], [
                    ...$settings,
                    'newsletter_from_email' => $fromEmail,
                    'newsletter_smtp_mode' => $smtpMode,
                    'smtp_host' => $smtpMode === 'custom' ? $smtpHost : null,
                    'smtp_port' => $smtpMode === 'custom' ? $smtpPort : 587,
                    'smtp_username' => $smtpMode === 'custom' ? $smtpUsername : null,
                    'smtp_password_encrypted' => $smtpMode === 'custom' ? $encryptedPassword : null,
                    'smtp_encryption' => $smtpMode === 'custom' ? $smtpEncryption : 'tls',
                ]);
                flash('success', 'Configuração de e-mail salva.');
                redirect('newsletter.php');
            } catch (RuntimeException $exception) {
                $error = $exception->getMessage();
            }
        }
    } elseif (($_POST['action'] ?? '') !== 'send_newsletter') {
        $error = 'Ação inválida.';
    } elseif (!$newsletterSettingsComplete) {
        $error = 'Configure primeiro o e-mail de envio.';
    } elseif (!$products) {
        $error = 'Não há peças disponíveis cadastradas nos últimos 7 dias.';
    } elseif (!$subscribers) {
        $error = 'Não há contatos inscritos com e-mail válido.';
    } else {
        $sent = 0;
        if (!is_file(__DIR__ . '/vendor/autoload.php')) {
            $error = 'Dependência de e-mail ausente. Execute composer install.';
        } else {
            try {
                $customSmtp = $settings['newsletter_smtp_mode'] === 'custom';
                $smtpHost = $customSmtp ? (string)$settings['smtp_host'] : (getenv('SMTP_HOST') ?: '');
                $smtpUsername = $customSmtp ? (string)$settings['smtp_username'] : (getenv('SMTP_USER') ?: '');
                $smtpPassword = $customSmtp
                    ? decrypt_integration_secret($settings['smtp_password_encrypted'] ?? '')
                    : (getenv('SMTP_PASS') ?: '');
                $smtpPort = $customSmtp ? (int)$settings['smtp_port'] : (int)(getenv('SMTP_PORT') ?: 587);
                $smtpEncryption = $customSmtp
                    ? (string)$settings['smtp_encryption']
                    : (getenv('SMTP_ENCRYPTION') ?: PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS);
                if ($smtpHost === '' || $smtpUsername === '' || $smtpPassword === '') {
                    throw new RuntimeException('Configure os dados SMTP próprios ou escolha um SMTP padrão disponível.');
                }
            } catch (RuntimeException $exception) {
                $error = $exception->getMessage();
            }
            if (!$error) {
            foreach ($subscribers as $subscriber) {
                try {
                    $mailer = new PHPMailer\PHPMailer\PHPMailer(true);
                    $mailer->isSMTP();
                    $mailer->Host = $smtpHost;
                    $mailer->SMTPAuth = true;
                    $mailer->Username = $smtpUsername;
                    $mailer->Password = $smtpPassword;
                    $mailer->SMTPSecure = $smtpEncryption;
                    $mailer->Port = $smtpPort;
                    $mailer->CharSet = 'UTF-8';
                    $mailer->setFrom($settings['newsletter_from_email'], 'Garimpo Brechó');
                    $mailer->addAddress($subscriber['email'], $subscriber['name']);
                    $embeddedImages = [];
                    foreach ($products as $index => $product) {
                        $imagePath = !empty($product['image_url']) ? __DIR__ . '/' . ltrim($product['image_url'], '/') : __DIR__ . '/assets/img/newsletter-placeholder.svg';
                        if (!is_file($imagePath)) continue;
                        $cid = 'product-' . $index . '@garimpo';
                        $mimeType = (new finfo(FILEINFO_MIME_TYPE))->file($imagePath);
                        $mailer->addEmbeddedImage($imagePath, $cid, basename($imagePath), 'base64', $mimeType, 'inline');
                        $embeddedImages[(int)$index] = 'cid:' . $cid;
                    }
                    $renderIndex = 0;
                    $mailer->isHTML(true);
                    $mailer->Subject = $subject;
                    $mailer->Body = $buildEmail($products, $subscriber['name'], $subject, $customMessage, static function (array $product) use (&$embeddedImages, &$renderIndex): string {
                        $index = $renderIndex++;
                        return $embeddedImages[$index] ?? APP_URL . '/assets/img/newsletter-placeholder.svg';
                    });
                    $mailer->AltBody = 'Novidades da semana no Garimpo Brechó.';
                    $mailer->send();
                    $sent++;
                } catch (Throwable $exception) {
                    error_log('Newsletter delivery failed: ' . $exception->getMessage());
                }
            }
            }
        }
        if (!$error) {
            if ($sent === count($subscribers)) $message = "Newsletter enviada para {$sent} assinante(s).";
            else $error = "A newsletter foi enviada para {$sent} de " . count($subscribers) . " assinante(s). Verifique a configuração de e-mail do servidor.";
        }
    }
}

$preview = $buildEmail($products, 'assinante', $subject, $customMessage, static function (array $product): string {
    return !empty($product['image_url']) ? APP_URL . '/' . ltrim($product['image_url'], '/') : APP_URL . '/assets/img/newsletter-placeholder.svg';
});
$pageTitle = 'Newsletter';
require __DIR__ . '/partials/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4"><div><div class="eyebrow">Relacionamento</div><h1 class="page-title h3 mb-0">Newsletter</h1></div><a class="btn btn-outline-secondary" href="contacts.php"><i data-lucide="users"></i> Contatos</a></div>
<?php if ($message): ?><div class="alert alert-success"><?= e($message) ?></div><?php endif; ?><?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
<?php if (!$showSettings): ?><div class="panel mb-3 integration-summary"><span class="text-muted small">Remetente: <strong><?= e($settings['newsletter_from_email']) ?></strong> · <?= $settings['newsletter_smtp_mode'] === 'default' ? 'SMTP padrão' : 'SMTP próprio' ?></span> <a class="btn btn-sm btn-link text-decoration-none" href="newsletter.php?settings=1">Editar</a></div><?php endif; ?>
<?php if ($showSettings): ?><div class="panel mb-4"><div class="d-flex justify-content-between align-items-start"><div><h2 class="h5 mb-1">Configurar envio de e-mail</h2><p class="text-muted small mb-3">Faça isso uma vez; você poderá alterar a configuração depois.</p></div><?php if ($newsletterSettingsComplete): ?><a class="btn btn-sm btn-link text-decoration-none" href="newsletter.php">Cancelar</a><?php endif; ?></div><?php if (!$encryptionReady): ?><div class="alert alert-warning">Configure APP_ENCRYPTION_KEY no serviço Render para salvar senhas SMTP próprias. A configuração padrão não precisa dessa chave.</div><?php endif; ?><form method="post"><input type="hidden" name="csrf" value="<?= csrf_token() ?>"><input type="hidden" name="action" value="save_newsletter_settings"><div class="row g-3"><div class="col-md-5"><label class="form-label" for="newsletter_from_email">E-mail remetente</label><input class="form-control" id="newsletter_from_email" name="newsletter_from_email" type="email" required value="<?= e($_POST['newsletter_from_email'] ?? ($settings['newsletter_from_email'] ?: (getenv('MAIL_FROM') ?: ''))) ?>"></div><div class="col-md-4"><label class="form-label" for="newsletter_smtp_mode">Servidor de envio</label><select class="form-select" id="newsletter_smtp_mode" name="newsletter_smtp_mode"><option value="custom" <?= ($_POST['newsletter_smtp_mode'] ?? $settings['newsletter_smtp_mode']) === 'custom' ? 'selected' : '' ?>>Meu SMTP</option><option value="default" <?= ($_POST['newsletter_smtp_mode'] ?? $settings['newsletter_smtp_mode']) === 'default' ? 'selected' : '' ?> <?= !$hasDefaultSmtp ? 'disabled' : '' ?>>Padrão do aplicativo<?= $hasDefaultSmtp ? '' : ' (indisponível)' ?></option></select></div><div class="col-md-3"><label class="form-label" for="smtp_port">Porta SMTP</label><input class="form-control" id="smtp_port" name="smtp_port" type="number" min="1" max="65535" value="<?= e((string)($_POST['smtp_port'] ?? $settings['smtp_port'])) ?>" data-smtp-field></div><div class="col-md-4"><label class="form-label" for="smtp_host">Servidor SMTP</label><input class="form-control" id="smtp_host" name="smtp_host" value="<?= e($_POST['smtp_host'] ?? $settings['smtp_host']) ?>" placeholder="smtp.seuprovedor.com" data-smtp-field></div><div class="col-md-4"><label class="form-label" for="smtp_username">Usuário SMTP</label><input class="form-control" id="smtp_username" name="smtp_username" value="<?= e($_POST['smtp_username'] ?? $settings['smtp_username']) ?>" data-smtp-field></div><div class="col-md-4"><label class="form-label" for="smtp_password">Senha SMTP</label><input class="form-control" id="smtp_password" name="smtp_password" type="password" autocomplete="new-password" placeholder="<?= $settings['smtp_password_encrypted'] ? 'Deixe em branco para manter a senha salva' : 'Senha ou chave de aplicativo' ?>" data-smtp-field></div><div class="col-md-4"><label class="form-label" for="smtp_encryption">Segurança SMTP</label><select class="form-select" id="smtp_encryption" name="smtp_encryption" data-smtp-field><option value="tls" <?= ($_POST['smtp_encryption'] ?? $settings['smtp_encryption']) === 'tls' ? 'selected' : '' ?>>TLS (587)</option><option value="ssl" <?= ($_POST['smtp_encryption'] ?? $settings['smtp_encryption']) === 'ssl' ? 'selected' : '' ?>>SSL (465)</option></select></div></div><p class="text-muted small mt-3">A senha é armazenada criptografada. Para usar o padrão, configure SMTP no Render e selecione essa opção.</p><button class="btn btn-primary" type="submit">Salvar configuração</button></form></div><?php endif; ?>
<div class="row g-4"><div class="col-lg-5"><div class="panel"><h2 class="h5">Personalizar newsletter</h2><p class="text-muted small">Edite o assunto e a mensagem. A prévia é atualizada enquanto você digita.</p><form method="post"><input type="hidden" name="csrf" value="<?= csrf_token() ?>"><input type="hidden" name="action" value="send_newsletter"><label class="form-label" for="subject">Assunto do e-mail</label><input class="form-control mb-3" id="subject" name="subject" maxlength="120" required value="<?= e($subject) ?>"><label class="form-label" for="custom_message">Mensagem</label><textarea class="form-control mb-3" id="custom_message" name="custom_message" rows="5" maxlength="1000" required><?= e($customMessage) ?></textarea><p class="text-muted small">Peças disponíveis cadastradas nos últimos 7 dias: <strong><?= count($products) ?></strong><br>Assinantes com e-mail válido: <strong><?= count($subscribers) ?></strong></p><button class="btn btn-primary" type="submit" <?= !$products || !$subscribers || !$newsletterSettingsComplete ? 'disabled' : '' ?>><i data-lucide="send"></i> Enviar newsletter</button></form></div></div><div class="col-lg-7"><div class="panel"><h2 class="h5 mb-3">Prévia do e-mail</h2><iframe id="newsletter-preview" title="Prévia da newsletter" style="width:100%;height:620px;border:1px solid #e8e1da;border-radius:12px;background:#f7f4ef" srcdoc="<?= e($preview) ?>"></iframe></div></div></div><script>
const smtpMode = document.getElementById('newsletter_smtp_mode');
if (smtpMode) {
  const updateSmtpFields = () => document.querySelectorAll('[data-smtp-field]').forEach((field) => {
    const active = smtpMode.value === 'custom';
    field.disabled = !active;
    field.required = active && (field.name !== 'smtp_password' || !<?= $settings['smtp_password_encrypted'] ? 'true' : 'false' ?>);
  });
  smtpMode.addEventListener('change', updateSmtpFields);
  updateSmtpFields();
}
const preview = document.getElementById('newsletter-preview');
const updatePreview = () => preview.contentWindow.postMessage({subject: document.getElementById('subject').value, message: document.getElementById('custom_message').value}, '*');
document.getElementById('subject').addEventListener('input', updatePreview);
document.getElementById('custom_message').addEventListener('input', updatePreview);
preview.addEventListener('load', updatePreview);
</script>
<?php require __DIR__ . '/partials/footer.php'; ?>

<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/catalog.php';
require_auth();
if (!is_file(__DIR__ . '/vendor/autoload.php')) {
    $error = 'Configure as dependências do projeto com composer install antes de enviar e-mails.';
} else {
    require_once __DIR__ . '/vendor/autoload.php';
}

$user = current_user();
$message = null;
$error = $error ?? null;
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
    if (!$products) {
        $error = 'Não há peças disponíveis cadastradas nos últimos 7 dias.';
    } elseif (!$subscribers) {
        $error = 'Não há contatos inscritos com e-mail válido.';
    } else {
        $sent = 0;
        if (!is_file(__DIR__ . '/vendor/autoload.php')) {
            $error = 'Dependência de e-mail ausente. Execute composer install.';
        } elseif (!getenv('SMTP_HOST') || !getenv('SMTP_USER') || !getenv('SMTP_PASS') || !filter_var(getenv('MAIL_FROM') ?: '', FILTER_VALIDATE_EMAIL)) {
            $error = 'Configure SMTP_HOST, SMTP_USER, SMTP_PASS e MAIL_FROM antes de enviar.';
        } else {
            foreach ($subscribers as $subscriber) {
                try {
                    $mailer = new PHPMailer\PHPMailer\PHPMailer(true);
                    $mailer->isSMTP();
                    $mailer->Host = getenv('SMTP_HOST') ?: '';
                    $mailer->SMTPAuth = true;
                    $mailer->Username = getenv('SMTP_USER') ?: '';
                    $mailer->Password = getenv('SMTP_PASS') ?: '';
                    $mailer->SMTPSecure = getenv('SMTP_ENCRYPTION') ?: PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
                    $mailer->Port = (int)(getenv('SMTP_PORT') ?: 587);
                    $mailer->CharSet = 'UTF-8';
                    $mailer->setFrom(getenv('MAIL_FROM') ?: '', 'Garimpo Brechó');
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
        if ($sent === count($subscribers)) $message = "Newsletter enviada para {$sent} assinante(s).";
        else $error = "A newsletter foi enviada para {$sent} de " . count($subscribers) . " assinante(s). Verifique a configuração de e-mail do servidor.";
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
<div class="row g-4"><div class="col-lg-5"><div class="panel"><h2 class="h5">Personalizar newsletter</h2><p class="text-muted small">Edite o assunto e a mensagem. A prévia é atualizada enquanto você digita.</p><form method="post"><input type="hidden" name="csrf" value="<?= csrf_token() ?>"><label class="form-label" for="subject">Assunto do e-mail</label><input class="form-control mb-3" id="subject" name="subject" maxlength="120" required value="<?= e($subject) ?>"><label class="form-label" for="custom_message">Mensagem</label><textarea class="form-control mb-3" id="custom_message" name="custom_message" rows="5" maxlength="1000" required><?= e($customMessage) ?></textarea><p class="text-muted small">Peças disponíveis cadastradas nos últimos 7 dias: <strong><?= count($products) ?></strong><br>Assinantes com e-mail válido: <strong><?= count($subscribers) ?></strong></p><button class="btn btn-primary" type="submit" <?= !$products || !$subscribers ? 'disabled' : '' ?>><i data-lucide="send"></i> Enviar newsletter</button></form></div></div><div class="col-lg-7"><div class="panel"><h2 class="h5 mb-3">Prévia do e-mail</h2><iframe id="newsletter-preview" title="Prévia da newsletter" style="width:100%;height:620px;border:1px solid #e8e1da;border-radius:12px;background:#f7f4ef" srcdoc="<?= e($preview) ?>"></iframe></div></div></div><script>
const preview = document.getElementById('newsletter-preview');
const updatePreview = () => preview.contentWindow.postMessage({subject: document.getElementById('subject').value, message: document.getElementById('custom_message').value}, '*');
document.getElementById('subject').addEventListener('input', updatePreview);
document.getElementById('custom_message').addEventListener('input', updatePreview);
preview.addEventListener('load', updatePreview);
</script>
<?php require __DIR__ . '/partials/footer.php'; ?>

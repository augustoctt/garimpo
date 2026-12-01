<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/integration_settings.php';
require_auth();
$user = current_user();
$error = null;
$message = null;
$settings = get_integration_settings((int)$user['id']);
$encryptionReady = strlen(getenv('APP_ENCRYPTION_KEY') ?: '') >= 32;
$showSettings = empty($settings['whatsapp_access_token_encrypted']) || empty($settings['whatsapp_phone_number_id']) ||
    empty($settings['instagram_access_token_encrypted']) || empty($settings['instagram_business_account_id']) || isset($_GET['settings']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $channel = $_POST['channel'] ?? '';
    $caption = trim($_POST['caption'] ?? '');
    $messageText = trim($_POST['message'] ?? '');
    $scheduledFor = trim($_POST['scheduled_for'] ?? '');
    $imageUrl = trim($_POST['image_url'] ?? '');
    $action = $_POST['action'] ?? 'schedule';

    if ($action === 'save_whatsapp_settings') {
        $phoneNumberId = trim($_POST['whatsapp_phone_number_id'] ?? '');
        $token = trim($_POST['whatsapp_access_token'] ?? '');
        $removeToken = isset($_POST['remove_whatsapp_token']);
        if ($phoneNumberId === '' && !$removeToken) {
            $error = 'Informe o ID do número da WhatsApp Cloud API.';
        } elseif ($token === '' && empty($settings['whatsapp_access_token_encrypted']) && !$removeToken) {
            $error = 'Informe o token de acesso do WhatsApp.';
        } else {
            try {
                $encryptedToken = $removeToken ? null : ($token !== '' ? encrypt_integration_secret($token) : $settings['whatsapp_access_token_encrypted']);
                save_integration_settings((int)$user['id'], [
                    ...$settings,
                    'whatsapp_phone_number_id' => $removeToken ? null : $phoneNumberId,
                    'whatsapp_access_token_encrypted' => $encryptedToken,
                ]);
                flash('success', $removeToken ? 'WhatsApp desconectado.' : 'Configuração do WhatsApp salva.');
                redirect('automation.php');
            } catch (RuntimeException $exception) {
                $error = $exception->getMessage();
            }
        }
    } elseif ($action === 'cancel') {
        $id = (int)($_POST['job_id'] ?? 0);
        db()->prepare("UPDATE automation_jobs SET status='cancelled',updated_at=NOW() WHERE id=? AND user_id=? AND status IN ('draft','scheduled')")
            ->execute([$id, $user['id']]);
        $message = 'Agendamento cancelado.';
    } elseif (!in_array($channel, ['whatsapp', 'instagram'], true)) {
        $error = 'Escolha WhatsApp ou Instagram.';
    } elseif ($scheduledFor === '') {
        $error = 'Informe a data e hora do agendamento.';
    } else {
        $scheduledDate = date_create($scheduledFor);
        if (!$scheduledDate) {
            $error = 'Data e hora inválidas.';
        } elseif ($scheduledDate < new DateTimeImmutable('now')) {
            $error = 'O agendamento deve ser no futuro.';
        } elseif (!$encryptionReady) {
            $error = 'Configure APP_ENCRYPTION_KEY antes de agendar uma integração.';
        } elseif ($channel === 'whatsapp' && (empty($settings['whatsapp_access_token_encrypted']) || empty($settings['whatsapp_phone_number_id']))) {
            $error = 'Configure primeiro a integração do WhatsApp.';
        } elseif ($channel === 'instagram' && (empty($settings['instagram_access_token_encrypted']) || empty($settings['instagram_business_account_id']))) {
            $error = 'Conecte primeiro a conta profissional do Instagram.';
        } elseif ($channel === 'whatsapp' && $messageText === '') {
            $error = 'Informe a mensagem do WhatsApp.';
        } elseif ($channel === 'instagram' && ($imageUrl === '' || $caption === '')) {
            $error = 'Informe uma imagem pública e a legenda do Instagram.';
        } else {
            $payload = $channel === 'whatsapp'
                ? ['message' => $messageText]
                : ['caption' => $caption, 'image_url' => $imageUrl];
            $jobAction = $channel === 'whatsapp' ? 'send' : 'publish';
            db()->prepare("INSERT INTO automation_jobs (user_id,channel,action,payload,status,scheduled_for) VALUES (?,?,?,?, 'scheduled',?)")
                ->execute([$user['id'], $channel, $jobAction, json_encode($payload, JSON_UNESCAPED_UNICODE), $scheduledDate->format('Y-m-d H:i:s')]);
            $message = 'Automação adicionada à fila.';
        }
    }
}

$q = db()->prepare('SELECT * FROM automation_jobs WHERE user_id=? ORDER BY scheduled_for DESC,id DESC');
$q->execute([$user['id']]);
$jobs = $q->fetchAll();
$waConfigured = !empty($settings['whatsapp_access_token_encrypted']) && !empty($settings['whatsapp_phone_number_id']);
$igConfigured = !empty($settings['instagram_access_token_encrypted']) && !empty($settings['instagram_business_account_id']);
$pageTitle = 'Automações';
require __DIR__ . '/partials/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
  <div><div class="eyebrow">Marketing</div><h1 class="page-title h3 mb-0">WhatsApp e Instagram</h1></div>
  <?php if (!$showSettings): ?><a class="btn btn-sm btn-link text-decoration-none" href="automation.php?settings=1">Editar integrações</a><?php endif; ?>
</div>
<?php if ($message): ?><div class="alert alert-success"><?= e($message) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
<?php if (!$encryptionReady): ?><div class="alert alert-warning">Configure APP_ENCRYPTION_KEY no serviço Render (pelo menos 32 caracteres) para proteger credenciais de integração.</div><?php endif; ?>
<?php if ($showSettings): ?>
<div class="row g-3 mb-4">
  <div class="col-lg-6"><div class="panel h-100">
    <h2 class="h5">Configurar WhatsApp</h2>
    <p class="text-muted small">Use as credenciais da WhatsApp Cloud API. O token fica criptografado.</p>
    <form method="post">
      <input type="hidden" name="csrf" value="<?= csrf_token() ?>"><input type="hidden" name="action" value="save_whatsapp_settings">
      <label class="form-label" for="whatsapp_phone_number_id">ID do número</label>
      <input class="form-control mb-3" id="whatsapp_phone_number_id" name="whatsapp_phone_number_id" required value="<?= e($_POST['whatsapp_phone_number_id'] ?? $settings['whatsapp_phone_number_id']) ?>">
      <label class="form-label" for="whatsapp_access_token">Token de acesso</label>
      <input class="form-control mb-3" id="whatsapp_access_token" name="whatsapp_access_token" type="password" autocomplete="new-password" placeholder="<?= $settings['whatsapp_access_token_encrypted'] ? 'Deixe em branco para manter o token salvo' : 'Token da WhatsApp Cloud API' ?>">
      <?php if ($settings['whatsapp_access_token_encrypted']): ?><div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="remove_whatsapp_token" id="remove_whatsapp_token"><label class="form-check-label small" for="remove_whatsapp_token">Desconectar este WhatsApp</label></div><?php endif; ?>
      <button class="btn btn-primary btn-sm" <?= !$encryptionReady ? 'disabled' : '' ?>>Salvar WhatsApp</button>
    </form>
  </div></div>
  <div class="col-lg-6"><div class="panel h-100">
    <h2 class="h5">Instagram</h2>
    <p class="text-muted small"><?= $igConfigured ? 'Conta profissional conectada. Você pode autorizar outra conta a qualquer momento.' : 'Conecte uma conta profissional ou de criador usando a autorização oficial da Meta.' ?></p>
    <?php if ($encryptionReady): ?><a class="btn btn-outline-primary btn-sm" href="meta_instagram_oauth.php"><?= $igConfigured ? 'Reconectar Instagram' : 'Conectar Instagram' ?></a><?php else: ?><button class="btn btn-outline-primary btn-sm" type="button" disabled><?= $igConfigured ? 'Reconectar Instagram' : 'Conectar Instagram' ?></button><?php endif; ?>
  </div></div>
</div>
<?php endif; ?>
<div class="row g-4">
  <div class="col-lg-5">
    <div class="panel">
      <h2 class="h5">Novo agendamento</h2>
      <form method="post" class="mt-3">
        <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
        <input type="hidden" name="action" value="schedule">
        <label class="form-label">Canal</label>
        <select class="form-select mb-3" name="channel" id="automation-channel">
          <option value="whatsapp">WhatsApp</option>
          <option value="instagram">Instagram</option>
        </select>
        <div data-channel="whatsapp">
          <label class="form-label">Mensagem</label>
          <textarea class="form-control mb-3" name="message" rows="5"></textarea>
        </div>
        <div data-channel="instagram" class="d-none">
          <label class="form-label">URL pública da imagem</label>
          <input class="form-control mb-3" type="url" name="image_url" placeholder="https://seu-dominio.com/uploads/products/imagem.jpg">
          <label class="form-label">Legenda</label>
          <textarea class="form-control mb-3" name="caption" rows="5"></textarea>
        </div>
        <label class="form-label">Quando executar</label>
        <input class="form-control mb-3" type="datetime-local" name="scheduled_for" required>
        <button class="btn btn-primary">Adicionar à fila</button>
      </form>
    </div>
  </div>
  <div class="col-lg-7">
    <div class="panel">
      <h2 class="h5">Status das integrações</h2>
      <p class="mb-1">WhatsApp: <strong><?= $waConfigured ? 'configurado' : 'credenciais pendentes' ?></strong></p>
      <p class="mb-3">Instagram: <strong><?= $igConfigured ? 'configurado' : 'credenciais pendentes' ?></strong></p>
      <div class="table-responsive">
        <table class="table align-middle mb-0">
          <thead><tr><th>Canal</th><th>Status</th><th>Execução</th><th>Ações</th></tr></thead>
          <tbody>
          <?php foreach ($jobs as $job): ?>
            <tr>
              <td><?= e(ucfirst($job['channel'])) ?></td>
              <td><?= e($job['status']) ?></td>
              <td><?= e($job['scheduled_for'] ?? '-') ?></td>
              <td>
                <?php if (in_array($job['status'], ['draft','scheduled'], true)): ?>
                  <form method="post" class="d-inline">
                    <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                    <input type="hidden" name="action" value="cancel">
                    <input type="hidden" name="job_id" value="<?= (int)$job['id'] ?>">
                    <button class="btn btn-sm btn-outline-danger">Cancelar</button>
                  </form>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$jobs): ?><tr><td colspan="4" class="empty">Nenhum agendamento criado.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<script>
document.getElementById('automation-channel').addEventListener('change', function () {
  document.querySelectorAll('[data-channel]').forEach(function (node) {
    node.classList.toggle('d-none', node.dataset.channel !== this.value);
  }.bind(this));
});
</script>
<?php require __DIR__ . '/partials/footer.php'; ?>

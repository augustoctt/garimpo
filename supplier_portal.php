<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
$token=trim($_GET['token']??$_POST['token']??'');
$error=null;
$contact=null;

if($token!==''){
    $q=db()->prepare('SELECT id,name,email FROM contacts WHERE supplier_access_token=? AND is_supplier=1 AND supplier_access_expires_at>NOW()');
    $q->execute([$token]);$contact=$q->fetch();
}
if($_SERVER['REQUEST_METHOD']==='POST'){
    verify_csrf();
    if(!$contact)$error='Link de acesso inválido ou expirado.';
    else{
        $payoutId=(int)($_POST['payout_id']??0);
        $q=db()->prepare("SELECT id,status FROM consignado_payouts WHERE id=? AND contact_id=? AND user_id=(SELECT user_id FROM contacts WHERE id=? LIMIT 1) AND status='paid'");
        $q->execute([$payoutId,$contact['id'],$contact['id']]);$payout=$q->fetch();
        if(!$payout)$error='Pagamento não encontrado ou ainda não marcado como pago.';
        else{
            db()->prepare("UPDATE consignado_payouts SET status='confirmed',supplier_confirmed_at=NOW(),updated_at=NOW() WHERE id=? AND contact_id=?")
                ->execute([$payoutId,$contact['id']]);
            flash('success','Recebimento confirmado.');
            redirect('supplier_portal.php?token='.urlencode($token));
        }
    }
}

$pageTitle='Portal do fornecedor';
require __DIR__.'/partials/header.php';
?>
<div class="auth-shell" style="max-width:1100px">
<div class="w-100">
<?php if(!$contact): ?>
<div class="panel text-center"><div class="eyebrow">Acesso consignado</div><h1 class="page-title h3">Link inválido ou expirado</h1><p class="text-muted">Solicite um novo link ao brechó.</p></div>
<?php else: ?>
<div class="d-flex justify-content-between align-items-center mb-4"><div><div class="eyebrow">Portal do fornecedor</div><h1 class="page-title h3 mb-0">Olá, <?= e($contact['name']) ?></h1></div></div>
<?php if($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
<?php
$q=db()->prepare("SELECT p.code,p.name,p.price,p.consignor_percentage,p.status AS product_status,
                         py.id payout_id,py.amount,py.status payout_status,py.payment_method,py.receipt_path,py.invoice_path,py.owner_confirmed_at,py.supplier_confirmed_at
                  FROM products p LEFT JOIN consignado_payouts py ON py.product_id=p.id AND py.contact_id=p.contact_id
                  WHERE p.contact_id=? AND p.user_id=(SELECT user_id FROM contacts WHERE id=? LIMIT 1) AND p.origin='Consignação'
                  ORDER BY p.entry_date DESC,p.id DESC");
$q->execute([$contact['id'],$contact['id']]);$products=$q->fetchAll();
$totalReceivable=0;$totalPending=0;$totalConfirmed=0;
foreach($products as $row){
    $amount=$row['payout_id']?(float)$row['amount']:round((float)$row['price']*(float)$row['consignor_percentage']/100,2);
    if($row['product_status']==='Vendido'){
        $totalReceivable+=(float)$amount;
        if($row['payout_status']==='confirmed')$totalConfirmed+=(float)$amount;else $totalPending+=(float)$amount;
    }
}
?>
<div class="row g-3 mb-4"><div class="col-md-4"><div class="stat-card"><div class="text-muted small">A receber / pago</div><div class="stat-number">R$ <?= number_format($totalPending,2,',','.') ?></div></div></div><div class="col-md-4"><div class="stat-card"><div class="text-muted small">Confirmado por você</div><div class="stat-number">R$ <?= number_format($totalConfirmed,2,',','.') ?></div></div></div><div class="col-md-4"><div class="stat-card"><div class="text-muted small">Total vendido consignado</div><div class="stat-number">R$ <?= number_format($totalReceivable,2,',','.') ?></div></div></div></div>
<div class="panel p-0 overflow-hidden"><div class="table-responsive"><table class="table mb-0 align-middle"><thead><tr><th>Peça</th><th>Preço</th><th>Seu valor</th><th>Estado da peça</th><th>Pagamento</th><th>Ação</th></tr></thead><tbody>
<?php foreach($products as $row): $amount=$row['payout_id']?(float)$row['amount']:round((float)$row['price']*(float)$row['consignor_percentage']/100,2); ?>
<tr><td><strong><?= e($row['code']) ?></strong><div><?= e($row['name']) ?></div></td><td>R$ <?= number_format((float)$row['price'],2,',','.') ?></td><td>R$ <?= number_format($amount,2,',','.') ?></td><td><?= e($row['product_status']) ?></td><td><?php if($row['payout_status']==='confirmed'): ?>Confirmado<?php elseif($row['payout_status']==='paid'): ?>Aguardando sua confirmação<?php elseif($row['payout_status']==='initiated'): ?>Pagamento iniciado<?php elseif($row['payout_status']==='pending'): ?>A pagar<?php else: ?>Ainda não registrado<?php endif; ?><?php if(!empty($row['receipt_path'])): ?> · <a target="_blank" href="<?= e($row['receipt_path']) ?>">Comprovante</a><?php endif; ?></td><td><?php if($row['payout_status']==='paid'): ?><form method="post"><input type="hidden" name="csrf" value="<?= csrf_token() ?>"><input type="hidden" name="token" value="<?= e($token) ?>"><input type="hidden" name="payout_id" value="<?= $row['payout_id'] ?>"><button class="btn btn-sm btn-primary">Confirmar recebimento</button></form><?php endif; ?></td></tr>
<?php endforeach; if(!$products): ?><tr><td colspan="6" class="empty">Nenhuma peça consignada encontrada.</td></tr><?php endif; ?>
</tbody></table></div></div>
<p class="small text-muted mt-3">Integrações externas com WhatsApp e Instagram não estão configuradas neste portal.</p>
<?php endif; ?>
</div></div>
<?php require __DIR__.'/partials/footer.php'; ?>

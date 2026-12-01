<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_auth();
$user=current_user();
$error=null;

function payout_upload(array $file,string $kind): ?string
{
    if(($file['error']??UPLOAD_ERR_NO_FILE)===UPLOAD_ERR_NO_FILE)return null;
    $allowed=['application/pdf'=>'pdf','image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
    if(($file['error']??UPLOAD_ERR_OK)!==UPLOAD_ERR_OK || ($file['size']??0)>5*1024*1024)return '__INVALID__';
    $mime=(new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if(!isset($allowed[$mime]))return '__INVALID__';
    $directory=__DIR__.'/uploads/payouts/'.$kind;
    if(!is_dir($directory)&&!mkdir($directory,0755,true))return '__INVALID__';
    $name=bin2hex(random_bytes(16)).'.'.$allowed[$mime];
    if(!move_uploaded_file($file['tmp_name'],$directory.'/'.$name))return '__INVALID__';
    return 'uploads/payouts/'.$kind.'/'.$name;
}

if($_SERVER['REQUEST_METHOD']==='POST'){
    verify_csrf();
    $action=$_POST['action']??'';
    if($action==='create'){
        $productId=(int)($_POST['product_id']??0);
        $q=db()->prepare("SELECT p.id,p.price,p.consignor_percentage,p.contact_id,c.is_supplier FROM products p LEFT JOIN contacts c ON c.id=p.contact_id AND c.user_id=p.user_id WHERE p.id=? AND p.user_id=? AND p.origin='Consignação' AND p.status='Vendido'");
        $q->execute([$productId,$user['id']]);$product=$q->fetch();
        if(!$product||!$product['contact_id']||empty($product['is_supplier']))$error='A peça precisa estar vendida, ser consignada e vinculada a um fornecedor.';
        else{
            $amount=round((float)$product['price']*(float)$product['consignor_percentage']/100,2);
            $sql='INSERT INTO consignado_payouts (user_id,contact_id,product_id,amount,status) VALUES (?,?,?,?,\'pending\')
                  ON DUPLICATE KEY UPDATE amount=VALUES(amount),updated_at=NOW()';
            db()->prepare($sql)->execute([$user['id'],$product['contact_id'],$productId,$amount]);
            flash('success','Valor a pagar registrado.');
            redirect('payouts.php');
        }
    }elseif($action==='update'){
        $payoutId=(int)($_POST['payout_id']??0);
        $status=$_POST['status']??'';
        $method=trim($_POST['payment_method']??'');
        $q=db()->prepare('SELECT * FROM consignado_payouts WHERE id=? AND user_id=?');
        $q->execute([$payoutId,$user['id']]);$payout=$q->fetch();
        if(!$payout)$error='Pagamento não encontrado.';
        elseif(!in_array($status,['initiated','paid','disputed'],true))$error='Status inválido.';
        else{
            $receipt=$payout['receipt_path'];$invoice=$payout['invoice_path'];
            foreach(['receipt'=>'receipt','invoice'=>'invoice'] as $field=>$kind){
                if(isset($_FILES[$field])&&$_FILES[$field]['error']!==UPLOAD_ERR_NO_FILE){
                    $uploaded=payout_upload($_FILES[$field],$kind);
                    if($uploaded==='__INVALID__'){$error='Arquivo inválido: use PDF, JPG, PNG ou WEBP de até 5 MB.';break;}
                    if($kind==='receipt')$receipt=$uploaded;else$invoice=$uploaded;
                }
            }
            if(!$error&&$status==='paid'&&$method==='')$error='Informe o método de pagamento.';
            if(!$error&&$status==='paid'&&!$receipt)$error='Anexe o comprovante antes de marcar como pago.';
            if(!$error){
                if($status==='initiated')$sql='UPDATE consignado_payouts SET status=?,payment_method=?,receipt_path=?,invoice_path=?,initiated_at=COALESCE(initiated_at,NOW()),updated_at=NOW() WHERE id=? AND user_id=?';
                elseif($status==='paid')$sql='UPDATE consignado_payouts SET status=?,payment_method=?,receipt_path=?,invoice_path=?,owner_confirmed_at=NOW(),owner_confirmed_by=?,paid_at=COALESCE(paid_at,NOW()),updated_at=NOW() WHERE id=? AND user_id=?';
                else $sql='UPDATE consignado_payouts SET status=?,payment_method=?,receipt_path=?,invoice_path=?,updated_at=NOW() WHERE id=? AND user_id=?';
                if($status==='paid')db()->prepare($sql)->execute([$status,$method,$receipt,$invoice,$user['id'],$payoutId,$user['id']]);
                else db()->prepare($sql)->execute([$status,$method,$receipt,$invoice,$payoutId,$user['id']]);
                flash('success','Pagamento atualizado.');
                redirect('payouts.php');
            }
        }
    }
}

$sql="SELECT p.id AS product_id,p.code,p.name,p.price,p.consignor_percentage,p.status AS product_status,c.id AS contact_id,c.name AS supplier_name,
             py.id AS payout_id,py.amount,py.status,py.payment_method,py.receipt_path,py.invoice_path,py.owner_confirmed_at,py.supplier_confirmed_at
      FROM products p
      LEFT JOIN contacts c ON c.id=p.contact_id AND c.user_id=p.user_id
      LEFT JOIN consignado_payouts py ON py.product_id=p.id AND py.user_id=p.user_id
      WHERE p.user_id=? AND p.origin='Consignação' AND p.status='Vendido'
      ORDER BY p.entry_date DESC,p.id DESC";
$q=db()->prepare($sql);$q->execute([$user['id']]);$rows=$q->fetchAll();
$pageTitle='Pagamentos consignados';require __DIR__.'/partials/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4"><div><div class="eyebrow">Consignados</div><h1 class="page-title h3 mb-0">Revisar e pagar fornecedores</h1></div></div>
<?php if($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
<div class="panel p-0 overflow-hidden"><div class="table-responsive"><table class="table mb-0 align-middle"><thead><tr><th>Peça</th><th>Fornecedor</th><th>Valor fornecedor</th><th>Status</th><th>Arquivos</th><th>Ação</th></tr></thead><tbody>
<?php foreach($rows as $row): $amount=$row['payout_id']?(float)$row['amount']:round((float)$row['price']*(float)$row['consignor_percentage']/100,2); ?>
<tr><td><strong><?= e($row['code']) ?></strong><div><?= e($row['name']) ?></div></td><td><?= e($row['supplier_name']??'Não vinculado') ?></td><td>R$ <?= number_format($amount,2,',','.') ?></td>
<td><?php if(!$row['payout_id']): ?><span class="status-badge status-reserved">A criar</span><?php else: ?><span class="status-badge"><?= e(match($row['status']){'pending'=>'A pagar','initiated'=>'Pagamento iniciado','paid'=>'Pago','confirmed'=>'Confirmado','disputed'=>'Contestado',default=>$row['status']}) ?></span><?php endif; ?></td>
<td><?php if(!empty($row['receipt_path'])): ?><a class="small" target="_blank" href="<?= e($row['receipt_path']) ?>">Comprovante</a><?php endif; ?><?php if(!empty($row['invoice_path'])): ?><br><a class="small" target="_blank" href="<?= e($row['invoice_path']) ?>">Nota fiscal</a><?php endif; ?></td>
<td class="text-nowrap"><?php if(!$row['payout_id']): ?><form method="post" class="d-inline"><input type="hidden" name="csrf" value="<?= csrf_token() ?>"><input type="hidden" name="action" value="create"><input type="hidden" name="product_id" value="<?= $row['product_id'] ?>"><button class="btn btn-sm btn-outline-primary">Registrar pagamento</button></form><?php else: ?><button class="btn btn-sm btn-coral" type="button" data-bs-toggle="collapse" data-bs-target="#pay<?= $row['payout_id'] ?>">Atualizar</button><?php endif; ?></td></tr>
<?php if($row['payout_id']): ?><tr><td colspan="6" class="border-0 pt-0"><div class="collapse" id="pay<?= $row['payout_id'] ?>"><form method="post" enctype="multipart/form-data" class="panel m-2"><input type="hidden" name="csrf" value="<?= csrf_token() ?>"><input type="hidden" name="action" value="update"><input type="hidden" name="payout_id" value="<?= $row['payout_id'] ?>"><div class="row g-2 align-items-end"><div class="col-md-3"><label class="form-label">Status</label><select class="form-select" name="status"><option value="initiated" <?= $row['status']==='initiated'?'selected':'' ?>>Pagamento iniciado</option><option value="paid" <?= $row['status']==='paid'||$row['status']==='confirmed'?'selected':'' ?>>Pago</option><option value="disputed" <?= $row['status']==='disputed'?'selected':'' ?>>Contestado</option></select></div><div class="col-md-3"><label class="form-label">Método</label><input class="form-control" name="payment_method" value="<?= e($row['payment_method']??'') ?>" placeholder="PIX, TED..."></div><div class="col-md-3"><label class="form-label">Comprovante</label><input class="form-control" type="file" name="receipt" accept=".pdf,.jpg,.jpeg,.png,.webp"></div><div class="col-md-3"><label class="form-label">Nota fiscal</label><input class="form-control" type="file" name="invoice" accept=".pdf,.jpg,.jpeg,.png,.webp"></div><div class="col-12"><button class="btn btn-primary">Salvar pagamento</button><?php if($row['supplier_confirmed_at']): ?> <span class="text-success small ms-2">Fornecedor confirmou em <?= format_date(substr($row['supplier_confirmed_at'],0,10)) ?></span><?php elseif($row['owner_confirmed_at']): ?> <span class="text-muted small ms-2">Aguardando confirmação do fornecedor</span><?php endif; ?></div></div></form></div></td></tr><?php endif; ?>
<?php endforeach; if(!$rows): ?><tr><td colspan="6" class="empty">Nenhuma peça vendida em consignação encontrada.</td></tr><?php endif; ?>
</tbody></table></div></div>
<?php require __DIR__.'/partials/footer.php'; ?>

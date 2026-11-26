<?php
$sendLine = null;
if ($editOrder) {
    $st = $pdo->prepare('SELECT * FROM embroidery_order_lines WHERE order_id=? ORDER BY id LIMIT 1');
    $st->execute([$editOrder['id']]);
    $sendLine = $st->fetch();
}
$formOrderNo = $editOrder['order_no'] ?? embAutoOrderNo();
$formDate = $editOrder['order_date'] ?? date('Y-m-d');
$formFactory = (int)($editOrder['factory_id'] ?? 0);
$formWarehouse = (int)($editOrder['issue_wh_id'] ?? 0);
$formItem = $editOrder['raw_item_code'] ?? '';
$formUnit = $editOrder['raw_unit'] ?? ($sendLine['unit_name'] ?? '');
$formQty = $editOrder['raw_qty'] ?? ($sendLine['qty'] ?? 1);
$formPrice = $sendLine['price'] ?? 0;
$isEditing = (bool)$editOrder;
$isLocked = $isEditing && (int)$editOrder['is_posted'] === 1;
?>
<?php echo $msg; ?>
<div class="erp-page-head no-print">
  <div><div class="erp-kicker">التطريز والمخزون</div><h2><i class="fas fa-cut"></i> استلام عمل للتطريز</h2></div>
  <button type="button" onclick="window.print()" class="erp-btn erp-btn-secondary"><i class="fas fa-print"></i> طباعة</button>
</div>
<div class="erp-grid erp-grid-main">
  <section class="erp-card">
    <form method="POST" id="embroiderySendForm">
      <input type="hidden" name="save_embroidery_send" value="1">
      <?php if($isEditing): ?><input type="hidden" name="edit_order_id" value="<?=$editOrder['id']?>"><?php endif; ?>
      <div class="erp-form-grid">
        <label>رقم العملية<input value="<?=embEsc($formOrderNo)?>" readonly></label>
        <label>التاريخ<input type="date" name="order_date" value="<?=embEsc($formDate)?>" required <?=$isLocked?'readonly':''?>></label>
        <label>المعمل<select name="factory_id" required <?=$isLocked?'disabled':''?>><option value="">اختر المعمل</option><?php foreach($factories as $f): ?><option value="<?=$f['id']?>" <?=((int)$f['id']===$formFactory)?'selected':''?>><?=embEsc($f['factory_name'].' - '.$f['factory_code'])?></option><?php endforeach; ?></select></label>
        <label>المخزن<select name="wh_id" required <?=$isLocked?'disabled':''?>><option value="">اختر المخزن</option><?php foreach($warehouses as $w): ?><option value="<?=$w['id']?>" <?=((int)$w['id']===$formWarehouse)?'selected':''?>><?=embEsc($w['wh_name'])?></option><?php endforeach; ?></select></label>
      </div>
      <div class="erp-table-wrap"><table class="erp-table"><thead><tr><th>الصنف الخام</th><th>الوحدة</th><th>الكمية</th><th>السعر</th><th>الإجمالي</th></tr></thead><tbody><tr>
        <td><select name="item_code" id="embItem" required <?=$isLocked?'disabled':''?>><option value="">اختر الصنف</option><?php foreach($items as $it): ?><option value="<?=embEsc($it['item_code'])?>" data-cost="<?=$it['cost_price']?>" <?=$formItem===$it['item_code']?'selected':''?>><?=embEsc($it['item_code'].' - '.$it['item_name'])?></option><?php endforeach; ?></select></td>
        <td><select name="unit_name" id="embUnit" <?=$isLocked?'disabled':''?>><option value="<?=embEsc($formUnit)?>"><?=embEsc($formUnit ?: 'اختر الوحدة')?></option></select></td>
        <td><input type="number" name="qty" id="embQty" min="0.001" step="0.001" value="<?=embEsc($formQty)?>" required <?=$isLocked?'readonly':''?>></td>
        <td><input type="number" name="price" id="embPrice" min="0" step="0.01" value="<?=embEsc($formPrice)?>" <?=$isLocked?'readonly':''?>></td>
        <td id="embTotal">0.00</td>
      </tr></tbody></table></div>
      <div class="erp-actions no-print">
        <?php if(!$isLocked): ?><label class="erp-check"><input type="checkbox" name="post_now" <?=$isEditing?'':'checked'?>> ترحيل آلي وصرف مخزني</label><input type="text" name="notes" value="<?=embEsc($editOrder['notes']??'')?>" placeholder="ملاحظات العملية"><button type="submit" class="erp-btn erp-btn-primary"><i class="fas fa-save"></i> <?=$isEditing?'حفظ التعديلات':'حفظ'?></button><?php endif; ?><a href="index.php?page=embroidery&tab=send" class="erp-btn erp-btn-secondary">عملية جديدة</a>
      </div>
    </form>
    <?php if($isEditing): ?><div class="erp-actions no-print"><button type="button" class="erp-btn erp-btn-secondary" onclick="window.print()"><i class="fas fa-print"></i> طباعة</button><?php if($isLocked): ?><a class="erp-btn erp-btn-secondary" href="index.php?page=embroidery&tab=send&action=unpost&id=<?=$editOrder['id']?>" onclick="return confirm('إلغاء ترحيل العملية؟')">إلغاء الترحيل</a><?php else: ?><a class="erp-btn erp-btn-danger" href="index.php?page=embroidery&tab=send&action=delete&id=<?=$editOrder['id']?>" onclick="return confirm('حذف المسودة؟')">حذف</a><?php endif; ?></div><?php endif; ?>
  </section>
  <aside class="erp-card erp-history no-print">
    <h3>سجل عمليات استلام العمل للتطريز</h3>
    <div class="erp-list">
      <?php foreach($orders as $o): $view='index.php?page=embroidery&tab=send&edit_order='.$o['id']; ?>
        <a class="erp-list-row" href="<?=$view?>"><div><b><?=embEsc($o['order_no'])?></b><small><?=embEsc($o['factory_name'])?> · <?=embEsc($o['item_name']??$o['raw_item_code'])?></small></div><div class="erp-row-end"><b><?=embEsc($o['raw_qty'])?></b><span class="erp-status <?=$o['is_posted']?'posted':'draft'?>"><?=$o['is_posted']?'مرحّلة':'مسودة'?></span></div></a>
        <div class="erp-row-actions"><a href="<?=$view?>">معاينة</a><?php if($o['is_posted']): ?><a href="<?=$view?>&action=unpost&id=<?=$o['id']?>" onclick="return confirm('إلغاء ترحيل العملية؟')">إلغاء ترحيل</a><?php else: ?><a class="danger" href="<?=$view?>&action=delete&id=<?=$o['id']?>" onclick="return confirm('حذف المسودة؟')">حذف</a><?php endif; ?></div>
      <?php endforeach; ?>
    </div>
  </aside>
</div>
<script>
const embItem=document.getElementById('embItem'),embUnit=document.getElementById('embUnit'),embQty=document.getElementById('embQty'),embPrice=document.getElementById('embPrice'),embTotal=document.getElementById('embTotal');
function calcEmb(){embTotal.textContent=((parseFloat(embQty.value)||0)*(parseFloat(embPrice.value)||0)).toFixed(2)}
async function loadEmbUnits(){
  if(!embItem || !embItem.value || !embUnit) return;
  const selected='<?=embEsc($formUnit)?>';
  const rows=await fetch('app/unit_lookup.php?item='+encodeURIComponent(embItem.value)).then(r=>r.json());
  embUnit.innerHTML='';
  rows.forEach(u=>{const opt=new Option(u.unit_name,u.unit_name);opt.dataset.factor=u.factor||1;opt.dataset.cost=u.cost_price||0;embUnit.add(opt)});
  if(selected && [...embUnit.options].some(o=>o.value===selected)) embUnit.value=selected;
  updateEmbCost();
}
function updateEmbCost(){
  const opt=embUnit?.options[embUnit.selectedIndex];
  if(opt && opt.dataset.cost) embPrice.value=opt.dataset.cost;
  calcEmb();
}
if(embItem){embItem.addEventListener('change',loadEmbUnits);embUnit.addEventListener('change',updateEmbCost);embQty.addEventListener('input',calcEmb);embPrice.addEventListener('input',calcEmb);loadEmbUnits();}
</script>

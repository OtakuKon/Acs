<?php
$receiptEdit = $editReceipt ?: null;
$receiptPosted = $receiptEdit && (int)$receiptEdit['is_posted'] === 1;
$formDisabled = $receiptPosted ? ' disabled' : '';
$selectedOrder = (int)($receiptEdit['order_id'] ?? 0);
$selectedFactory = (int)($receiptEdit['factory_id'] ?? 0);
$totalReceived = $receiptEdit ? (float)$receiptEdit['embroidered_qty'] + (float)$receiptEdit['returned_qty'] : 0;
$selectedPattern = (string)($receiptEdit['pattern_item_code'] ?? '');
$selectedUnit = (string)($receiptEdit['pattern_unit'] ?? '');
?>
<?= $msg ?>
<div class="erp-page-head no-print"><div><div class="erp-kicker">التطريز والمخزون</div><h2><i class="fas fa-receipt"></i> استلام العمل المطرز</h2></div><button type="button" onclick="window.print()" class="erp-btn erp-btn-secondary"><i class="fas fa-print"></i> طباعة</button></div>
<div class="erp-grid erp-grid-main">
<section class="erp-card">
<?php if ($receiptEdit): ?><div class="erp-alert <?= $receiptPosted ? 'erp-alert-success' : 'erp-alert-info' ?>"><?= $receiptPosted ? 'هذا السند مرحّل ولا يمكن تعديله. ألغِ الترحيل أولاً.' : 'هذه مسودة ويمكن تعديلها ثم حفظها.' ?></div><?php endif; ?>
<form method="post" id="embroideryReceiveForm">
<input type="hidden" name="save_embroidery_receive" value="1"><input type="hidden" name="receipt_id" value="<?= (int)($receiptEdit['id'] ?? 0) ?>">
<div class="erp-form-grid">
<label>رقم الاستلام<input value="<?= embEsc($receiptEdit['receipt_no'] ?? embAutoReceiptNo()) ?>" readonly></label>
<label>التاريخ<input type="date" name="receipt_date" value="<?= embEsc($receiptEdit['receipt_date'] ?? date('Y-m-d')) ?>" required<?= $formDisabled ?>></label>
<label>المعمل<select id="recFactory" required<?= $formDisabled ?>><option value="">اختر المعمل</option><?php foreach ($factories as $f): ?><option value="<?= (int)$f['id'] ?>"<?= $selectedFactory === (int)$f['id'] ? ' selected' : '' ?>><?= embEsc($f['factory_name'].' - '.$f['factory_code']) ?></option><?php endforeach; ?></select></label>
<label>عملية التطريز<select name="order_id" id="recOrder" required<?= $formDisabled ?>><option value="">اختر العملية المرحلة</option><?php foreach ($receiveOrders as $o): ?><option value="<?= (int)$o['id'] ?>" data-factory="<?= (int)$o['factory_id'] ?>" data-remaining="<?= embEsc($o['remaining_qty']) ?>" data-item="<?= embEsc($o['item_name'] ?? $o['raw_item_code']) ?>"<?= $selectedOrder === (int)$o['id'] ? ' selected' : '' ?>><?= embEsc($o['order_no'].' - '.$o['factory_name'].' - '.($o['item_name'] ?? $o['raw_item_code'])) ?></option><?php endforeach; ?></select></label>
<label>مخزن إرجاع القماش<select name="fabric_wh_id" required<?= $formDisabled ?>><option value="">اختر المخزن</option><?php foreach ($warehouses as $w): ?><option value="<?= (int)$w['id'] ?>"<?= (int)($receiptEdit['fabric_wh_id'] ?? 0) === (int)$w['id'] ? ' selected' : '' ?>><?= embEsc($w['wh_name']) ?></option><?php endforeach; ?></select></label>
<label>مخزن المنتج المطرز<select name="pattern_wh_id" required<?= $formDisabled ?>><option value="">اختر المخزن</option><?php foreach ($warehouses as $w): ?><option value="<?= (int)$w['id'] ?>"<?= (int)($receiptEdit['pattern_wh_id'] ?? 0) === (int)$w['id'] ? ' selected' : '' ?>><?= embEsc($w['wh_name']) ?></option><?php endforeach; ?></select></label>
</div>
<div class="erp-card" style="margin-top:12px;background:rgba(15,23,42,.35)"><b>بيانات العملية:</b> <span id="recInfo">اختر عملية مرحلة</span></div>
<div class="erp-table-wrap"><table class="erp-table"><thead><tr><th>البيان</th><th>الكمية</th></tr></thead><tbody>
<tr><td>إجمالي الكمية الواردة</td><td><input type="number" name="total_qty" id="recTotalQty" min="0" step="0.001" value="<?= embEsc($totalReceived) ?>" required<?= $formDisabled ?>></td></tr>
<tr><td>الفارق غير المطرز المرتجع</td><td><input type="number" name="returned_qty" id="recReturnQty" min="0" step="0.001" value="<?= embEsc($receiptEdit['returned_qty'] ?? 0) ?>" required<?= $formDisabled ?>></td></tr>
<tr><td>الكمية المطرزة الواردة والمورّدة للمخزون</td><td><input type="number" name="embroidered_qty" id="recEmbQty" min="0" step="0.001" value="<?= embEsc($receiptEdit['embroidered_qty'] ?? 0) ?>" readonly required></td></tr>
</tbody></table></div>
<div class="erp-form-grid">
<label>الصنف المطرز الموجود<select name="pattern_item_code" id="patternItem"<?= $formDisabled ?>><option value="">-- صنف جديد --</option><?php foreach ($items as $it): ?><option value="<?= embEsc($it['item_code']) ?>" data-name="<?= embEsc($it['item_name']) ?>" data-unit="<?= embEsc($it['unit_code']) ?>" data-cost="<?= (float)$it['cost_price'] ?>"<?= $selectedPattern === (string)$it['item_code'] ? ' selected' : '' ?>><?= embEsc($it['item_code'].' - '.$it['item_name']) ?></option><?php endforeach; ?></select></label>
<label>اسم النقشة / المنتج المطرز<input name="pattern_name" id="patternName" value="<?= embEsc($receiptEdit['pattern_name'] ?? '') ?>" required<?= $formDisabled ?>></label>
<label>وحدة المنتج المطرز<select name="pattern_unit" id="patternUnit"<?= $formDisabled ?>><?php foreach ($units as $u): ?><option value="<?= embEsc($u['unit_name']) ?>"<?= $selectedUnit === (string)$u['unit_name'] ? ' selected' : '' ?>><?= embEsc($u['unit_name']) ?></option><?php endforeach; ?></select></label>
<label>سعر النقشة / الوحدة<input type="number" name="pattern_price" id="patternPrice" min="0" step="0.01" value="<?= embEsc($receiptEdit['pattern_price'] ?? 0) ?>"<?= $formDisabled ?>></label>
</div>
<div class="erp-actions no-print"><?php if (!$receiptPosted): ?><label class="erp-check"><input type="checkbox" name="post_now" checked> ترحيل الاستلام وحركات المخزون والقيد</label><?php endif; ?><input type="text" name="receipt_notes" placeholder="ملاحظات الاستلام" value="<?= embEsc($receiptEdit['notes'] ?? '') ?>"<?= $formDisabled ?>><?php if (!$receiptPosted): ?><button class="erp-btn erp-btn-primary"><i class="fas fa-save"></i> <?= $receiptEdit ? 'حفظ التعديل' : 'حفظ الاستلام' ?></button><?php endif; ?></div>
</form>
<?php if ($receiptEdit): ?><div class="erp-actions no-print"><button type="button" class="erp-btn erp-btn-secondary" onclick="window.print()"><i class="fas fa-print"></i> طباعة</button><?php if ($receiptPosted): ?><a class="erp-btn erp-btn-secondary" href="index.php?page=embroidery&tab=receive&receipt_action=unpost&receipt_id=<?= (int)$receiptEdit['id'] ?>" onclick="return confirm('إلغاء ترحيل سند الاستلام؟')">إلغاء الترحيل</a><?php else: ?><a class="erp-btn erp-btn-danger" href="index.php?page=embroidery&tab=receive&receipt_action=delete&receipt_id=<?= (int)$receiptEdit['id'] ?>" onclick="return confirm('حذف مسودة الاستلام؟')">حذف</a><?php endif; ?></div><?php endif; ?>
</section>
<aside class="erp-card erp-history no-print"><h3>سجل استلام العمل المطرز</h3><div class="erp-table-wrap"><table class="erp-table"><thead><tr><th>السند</th><th>المعمل</th><th>الوارد</th><th>الحالة</th><th>الإجراءات</th></tr></thead><tbody><?php foreach ($receipts as $r): ?><tr><td><a href="index.php?page=embroidery&tab=receive&edit_receipt=<?= (int)$r['id'] ?>"><?= embEsc($r['receipt_no']) ?></a><br><small><?= embEsc($r['receipt_date']) ?></small></td><td><?= embEsc($r['factory_name']) ?><br><small><?= embEsc($r['order_no']) ?></small></td><td><?= embEsc($r['embroidered_qty']) ?></td><td><span class="erp-status <?= $r['is_posted'] ? 'posted' : 'draft' ?>"><?= $r['is_posted'] ? 'مرحّل' : 'مسودة' ?></span></td><td><a href="index.php?page=embroidery&tab=receive&edit_receipt=<?= (int)$r['id'] ?>">معاينة</a> <button type="button" class="erp-btn erp-btn-secondary" onclick="window.open('index.php?page=embroidery&tab=receive&edit_receipt=<?= (int)$r['id'] ?>&print=1','_blank')">طباعة</button><?php if ($r['is_posted']): ?> <a href="index.php?page=embroidery&tab=receive&receipt_action=unpost&receipt_id=<?= (int)$r['id'] ?>" onclick="return confirm('إلغاء ترحيل سند الاستلام؟')">إلغاء الترحيل</a><?php else: ?> <a class="danger" href="index.php?page=embroidery&tab=receive&receipt_action=delete&receipt_id=<?= (int)$r['id'] ?>" onclick="return confirm('حذف مسودة الاستلام؟')">حذف</a><?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div></aside>
</div>
<script>
(function(){
 const rf=document.getElementById('recFactory'),ro=document.getElementById('recOrder'),ri=document.getElementById('recInfo'),pi=document.getElementById('patternItem'),pn=document.getElementById('patternName'),pu=document.getElementById('patternUnit'),pp=document.getElementById('patternPrice'),tq=document.getElementById('recTotalQty'),rq=document.getElementById('recReturnQty'),eq=document.getElementById('recEmbQty');
 const masterUnits=<?= json_encode(array_map(fn($u)=>['unit_name'=>$u['unit_name']],$units),JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES) ?>;
 function filterRec(){[...ro.options].forEach(o=>{if(o.value)o.hidden=!!rf.value&&o.dataset.factory!==rf.value});const o=ro.selectedOptions[0];if(o&&o.value)ri.textContent=o.dataset.item+' — الكمية المتبقية للاستلام '+o.dataset.remaining;}
 function calcRec(){eq.value=Math.max(0,(parseFloat(tq.value)||0)-(parseFloat(rq.value)||0)).toFixed(3);}
 function resetUnits(){pu.innerHTML='';masterUnits.forEach(u=>pu.add(new Option(u.unit_name,u.unit_name)));}
 function loadPatternUnits(){const o=pi.options[pi.selectedIndex];if(!pi.value){pn.value='';pp.value='0';resetUnits();return;}pn.value=o.dataset.name||'';pp.value=o.dataset.cost||0;fetch('app/unit_lookup.php?item='+encodeURIComponent(pi.value)).then(r=>r.json()).then(rows=>{pu.innerHTML='';rows.forEach(u=>{const x=new Option(u.unit_name,u.unit_name);x.dataset.cost=u.cost_price||0;pu.add(x);});if(o.dataset.unit&&[...pu.options].some(x=>x.value===o.dataset.unit))pu.value=o.dataset.unit;if(pu.selectedOptions[0]&&pu.selectedOptions[0].dataset.cost)pp.value=pu.selectedOptions[0].dataset.cost;}).catch(resetUnits);}
 rf.addEventListener('change',filterRec);ro.addEventListener('change',filterRec);pi.addEventListener('change',loadPatternUnits);pu.addEventListener('change',()=>{const o=pu.selectedOptions[0];if(o&&o.dataset.cost)pp.value=o.dataset.cost;});tq.addEventListener('input',calcRec);rq.addEventListener('input',calcRec);filterRec();calcRec();
 <?php if ($selectedPattern && !$receiptPosted): ?>loadPatternUnits();<?php endif; ?>
 document.getElementById('embroideryReceiveForm').addEventListener('submit',function(e){calcRec();if(Math.abs((parseFloat(eq.value)||0)-((parseFloat(tq.value)||0)-(parseFloat(rq.value)||0)))>0.001){e.preventDefault();alert('الكمية المطرزة تحسب تلقائياً من إجمالي الكمية الواردة ناقص الفارق.');}});
})();
</script>

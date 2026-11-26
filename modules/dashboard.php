<?php
$postedJournals = $pdo->query("SELECT COUNT(*) FROM journal_headers WHERE is_posted = 1")->fetchColumn();
$unpostedJournals = $pdo->query("SELECT COUNT(*) FROM journal_headers WHERE is_posted = 0")->fetchColumn();

// Inventory balance
$inventoryBalance = $pdo->query("
    SELECT SUM(CASE WHEN h.op_type IN ('opening_stock','supply','production_receipt') THEN d.qty WHEN h.op_type='supply_return' THEN -d.qty WHEN h.op_type='stocktaking' THEN d.qty-d.book_qty WHEN h.op_type='adjustment' THEN d.qty-d.book_qty ELSE 0 END) AS balance
    FROM stock_details d JOIN stock_headers h ON h.id=d.header_id WHERE h.is_posted=1
")->fetchColumn() ?: 0;

// Outstanding customer balances (unposted journals for customers)
$outstandingCustomers = $pdo->query("
    SELECT COUNT(*) FROM journal_headers WHERE is_posted = 0 AND voucher_type != 'opening'
")->fetchColumn() ?: 0;

// Unposted invoices
$unpostedInvoices = $pdo->query("
    SELECT COUNT(*) FROM invoice_headers WHERE is_posted = 0
")->fetchColumn() ?: 0;


// Embroidery work receipts count
$embroideryReceipts = $pdo->query("SELECT COUNT(*) FROM embroidery_receipts")->fetchColumn() ?: 0;

// Production receipts count
$productionReceipts = $pdo->query("SELECT COUNT(*) FROM production_orders WHERE is_posted = 1")->fetchColumn() ?: 0;

// Suppliers balance (outstanding payables)
$suppliersBalance = $pdo->query("
    SELECT SUM(total) FROM (
        SELECT SUM(d.qty * i.cost_price) AS total FROM stock_details d 
        JOIN items i ON i.item_code = d.item_code 
        WHERE d.header_id IN (SELECT id FROM stock_headers WHERE op_type = 'supply' AND is_posted = 1)
    ) AS sub
")->fetchColumn() ?: 0;

// Customers balance (outstanding receivables)
$customersBalance = $pdo->query("
    SELECT SUM(total) FROM (
        SELECT SUM(d.qty * i.cost_price) AS total FROM stock_details d 
        JOIN items i ON i.item_code = d.item_code 
        WHERE d.header_id IN (SELECT id FROM stock_headers WHERE op_type = 'opening_stock' AND is_posted = 1)
    ) AS sub
")->fetchColumn() ?: 0;

// Inventory balance
$inventoryBalance = $pdo->query("
    SELECT SUM(CASE WHEN h.op_type IN ('opening_stock','supply','production_receipt') THEN d.qty WHEN h.op_type='supply_return' THEN -d.qty WHEN h.op_type='stocktaking' THEN d.qty-d.book_qty WHEN h.op_type='adjustment' THEN d.qty-d.book_qty ELSE 0 END) AS balance
    FROM stock_details d JOIN stock_headers h ON h.id=d.header_id WHERE h.is_posted=1
")->fetchColumn() ?: 0;
?>

<div class="grid grid-cols-1 md:grid-cols-5 gap-4">
    <div class="bg-slate-900 border border-slate-800 p-5 rounded-2xl"><div class="text-slate-400 text-xs">عملاء مدينون</div><div class="text-2xl font-black text-red-400"><?php echo $customersBalance; ?></div></div>
    <div class="bg-slate-900 border border-slate-800 p-5 rounded-2xl"><div class="text-slate-400 text-xs">رصيد الموردين</div><div class="text-2xl font-black text-emerald-400"><?php echo number_format($suppliersBalance, 2); ?></div></div>
</div>

<div class="grid grid-cols-1 md:grid-cols-5 gap-4">
</div>

<div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
    <div class="bg-slate-900 border border-slate-800 p-5 rounded-2xl"><div class="text-slate-400 text-xs">رصيد المخزون</div><div class="text-2xl font-black text-emerald-400"><?php echo number_format($inventoryBalance, 2); ?></div></div>
    <div class="bg-slate-900 border border-slate-800 p-5 rounded-2xl"><div class="text-slate-400 text-xs">الأصناف</div><div class="text-2xl font-black text-white"><?php echo $totalPartners; ?></div></div>
    <div class="bg-slate-900 border border-slate-800 p-5 rounded-2xl"><div class="text-slate-400 text-xs">العملاء والموردين</div><div class="text-2xl font-black text-white"><?php echo $totalPartners; ?></div></div>
    <div class="bg-slate-900 border border-slate-800 p-5 rounded-2xl"><div class="text-slate-400 text-xs">السندات المرحلة</div><div class="text-2xl font-black text-emerald-400"><?php echo $postedJournals; ?></div></div>
    <div class="bg-slate-900 border border-slate-800 p-5 rounded-2xl"><div class="text-slate-400 text-xs">بانتظار الترحيل</div><div class="text-2xl font-black text-amber-400"><?php echo $unpostedJournals; ?></div></div>
    <div class="bg-slate-900 border border-slate-800 p-5 rounded-2xl"><div class="text-slate-40OTHEN d.qty-d.book_qty ELSE 0 END) AS balance
    FROM stock_details d JOIN stock_headers h ON h.id=d.header_id WHERE h.is_posted=1
")->fetchColumn() ?: 0;
?>

<div class="grid grid-cols-1 md:grid-cols(2); ?></ div></ div>
    <div class="bg-slate-900 border border-slate-800 p-5 rounded-2xl"><div class="text-slate-400 text-xs">إيصالات التطريز</div><div class="text-2xl font-black text-emerald-400"><?php echo $embroideryReceipts; ?></div></div>
    <div class="bg-slate-900 border border-slate-800 p-5 rounded-2xl"><div class="text-slate-400 text-xs">طلبات الإنتاج المرحلة</div><div class="text-2xl font-black text-emerald-400"><?php echo $productionReceipts; ?></div></div>
    <div class="bg-slate-900 border border-slate-800 p-5 rounded-2xl"><div class="text-slate-400 text-xs">الأصناف</div><div class="text-2xl font-black text-white"><?php echo $totalItems; ?></div></div>
</div>
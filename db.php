<?php
$host = 'localhost'; $dbname = 'acs_erp'; $username = 'root'; $password = '';
try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_general_ci"
    ]);
} catch (PDOException $e) {
    die("<div style='direction:rtl;font-family:tahoma;padding:20px;background:#fee2e2;color:#991b1b;'>خطأ في الاتصال بقاعدة البيانات acs_erp. تأكد من استيراد schema.sql.</div>");
}
function erpNextItemCode(PDO $pdo): string {
    $next = (int)$pdo->query("SELECT COALESCE(MAX(CAST(item_code AS UNSIGNED)),0)+1 FROM items WHERE item_code REGEXP '^[0-9]+$'")->fetchColumn();
    return (string)max(1, $next);
}
$stockOperationColumn=$pdo->query("SHOW COLUMNS FROM stock_headers LIKE 'op_type'")->fetch();
if($stockOperationColumn){
    $pdo->exec("ALTER TABLE stock_headers MODIFY op_type VARCHAR(50) NOT NULL");
}
$invoiceTypeColumn=$pdo->query("SHOW COLUMNS FROM invoice_headers LIKE 'inv_type'")->fetch();
if($invoiceTypeColumn){
    $pdo->exec("ALTER TABLE invoice_headers MODIFY inv_type ENUM('sales','purchases','sales_return','purchases_return') NOT NULL");
}
$invoiceSourceColumn=$pdo->query("SHOW COLUMNS FROM invoice_headers LIKE 'source_invoice_id'")->fetch();
if(!$invoiceSourceColumn){
    $pdo->exec("ALTER TABLE invoice_headers ADD source_invoice_id INT DEFAULT NULL AFTER inv_type");
}
$stockCurrencyColumn=$pdo->query("SHOW COLUMNS FROM stock_headers LIKE 'currency_code'")->fetch();
if(!$stockCurrencyColumn){
    $pdo->exec("ALTER TABLE stock_headers ADD currency_code VARCHAR(10) DEFAULT 'YER' AFTER wh_id, ADD exchange_rate DECIMAL(15,4) DEFAULT 1.0000 AFTER currency_code");
}
$pdo->exec("CREATE TABLE IF NOT EXISTS inventory_count_headers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    count_no VARCHAR(40) NOT NULL UNIQUE,
    count_date DATE NOT NULL,
    wh_id INT NOT NULL,
    currency_code VARCHAR(10) DEFAULT 'YER',
    exchange_rate DECIMAL(15,4) DEFAULT 1.0000,
    notes VARCHAR(255) DEFAULT '',
    is_reconciled TINYINT DEFAULT 0,
    adjustment_id INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
$periodColumns=$pdo->query("SHOW COLUMNS FROM fiscal_periods")->fetchAll(PDO::FETCH_COLUMN,0);
if(!in_array('closed_at',$periodColumns,true))$pdo->exec("ALTER TABLE fiscal_periods ADD closed_at DATETIME NULL AFTER is_closed");
if(!in_array('closed_by',$periodColumns,true))$pdo->exec("ALTER TABLE fiscal_periods ADD closed_by INT NULL AFTER closed_at");
if(!in_array('closing_journal_id',$periodColumns,true))$pdo->exec("ALTER TABLE fiscal_periods ADD closing_journal_id INT NULL AFTER closed_by");
$pdo->exec("CREATE TABLE IF NOT EXISTS fiscal_opening_balances (
    id INT AUTO_INCREMENT PRIMARY KEY,
    period_id INT NOT NULL,
    branch_id INT NOT NULL DEFAULT 1,
    account_code VARCHAR(30) NOT NULL,
    debit DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    credit DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    UNIQUE KEY uq_fiscal_opening_account (period_id,branch_id,account_code),
    INDEX idx_fiscal_opening_period (period_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
$pdo->exec("CREATE TABLE IF NOT EXISTS fiscal_opening_stock (
    id INT AUTO_INCREMENT PRIMARY KEY,
    period_id INT NOT NULL,
    branch_id INT NOT NULL DEFAULT 1,
    wh_id INT NOT NULL,
    item_code VARCHAR(50) NOT NULL,
    unit_name VARCHAR(50) NOT NULL,
    factor DECIMAL(10,3) NOT NULL DEFAULT 1.000,
    quantity DECIMAL(15,3) NOT NULL DEFAULT 0.000,
    cost_price DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    UNIQUE KEY uq_fiscal_opening_stock (period_id,branch_id,wh_id,item_code,unit_name),
    INDEX idx_fiscal_opening_stock_period (period_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
$pdo->exec("CREATE TABLE IF NOT EXISTS fiscal_months (
    id INT AUTO_INCREMENT PRIMARY KEY,
    period_id INT NOT NULL,
    month_no TINYINT NOT NULL,
    month_start DATE NOT NULL,
    month_end DATE NOT NULL,
    is_closed TINYINT DEFAULT 0,
    closed_at DATETIME NULL,
    closed_by INT NULL,
    UNIQUE KEY uq_fiscal_month (period_id,month_no)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
$pdo->exec("CREATE TABLE IF NOT EXISTS inventory_count_details (
    id INT AUTO_INCREMENT PRIMARY KEY,
    count_id INT NOT NULL,
    item_code VARCHAR(50) NOT NULL,
    unit_name VARCHAR(50) NOT NULL,
    factor DECIMAL(10,3) DEFAULT 1.000,
    book_qty DECIMAL(15,3) DEFAULT 0.000,
    counted_qty DECIMAL(15,3) NOT NULL,
    cost_price DECIMAL(15,2) DEFAULT 0.00,
    FOREIGN KEY (count_id) REFERENCES inventory_count_headers(id) ON DELETE CASCADE,
    INDEX idx_inventory_count_item (item_code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
$journalTypeColumn=$pdo->query("SHOW COLUMNS FROM journal_headers LIKE 'voucher_type'")->fetch();
if($journalTypeColumn){
    $pdo->exec("ALTER TABLE journal_headers MODIFY voucher_type VARCHAR(50) NOT NULL");
}
$currencyExchangeUnit=$pdo->query("SHOW COLUMNS FROM currencies LIKE 'exchange_unit'")->fetch();
if(!$currencyExchangeUnit){
    $pdo->exec("ALTER TABLE currencies ADD exchange_unit VARCHAR(80) DEFAULT '' AFTER exchange_rate");
    $pdo->exec("UPDATE currencies SET exchange_unit=currency_name WHERE exchange_unit='' ");
}
$pdo->exec("CREATE TABLE IF NOT EXISTS production_materials (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    item_code VARCHAR(50) NOT NULL,
    unit_name VARCHAR(50) NOT NULL,
    factor DECIMAL(10,3) NOT NULL DEFAULT 1.000,
    qty DECIMAL(15,3) NOT NULL,
    unit_cost DECIMAL(15,2) NOT NULL,
    total_cost DECIMAL(15,2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES production_orders(id) ON DELETE CASCADE,
    INDEX idx_production_materials_item (item_code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
$pdo->exec("CREATE TABLE IF NOT EXISTS embroidery_factories (
    id INT AUTO_INCREMENT PRIMARY KEY, factory_code VARCHAR(30) NOT NULL UNIQUE, factory_name VARCHAR(150) NOT NULL,
    phone VARCHAR(50) DEFAULT '', notes VARCHAR(255) DEFAULT '', is_active TINYINT DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
$pdo->exec("CREATE TABLE IF NOT EXISTS embroidery_orders (
    id INT AUTO_INCREMENT PRIMARY KEY, order_no VARCHAR(40) NOT NULL UNIQUE, order_date DATE NOT NULL, currency_code VARCHAR(10) DEFAULT 'YER',
    factory_id INT NOT NULL, customer_id INT DEFAULT NULL, issue_wh_id INT NOT NULL, raw_item_code VARCHAR(50) NOT NULL, raw_unit VARCHAR(50) DEFAULT NULL, raw_factor DECIMAL(10,3) DEFAULT 1, raw_qty DECIMAL(15,3) NOT NULL,
    pattern_item_code VARCHAR(50) DEFAULT NULL, pattern_name VARCHAR(150) DEFAULT NULL, pattern_unit VARCHAR(50) DEFAULT NULL, pattern_factor DECIMAL(10,3) DEFAULT 1, pattern_qty DECIMAL(15,3) NOT NULL DEFAULT 1, pattern_price DECIMAL(15,2) NOT NULL DEFAULT 0,
    notes VARCHAR(255) DEFAULT '', status ENUM('sent','received','cancelled') DEFAULT 'sent', is_posted TINYINT DEFAULT 0, journal_id INT DEFAULT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_embroidery_factory_status (factory_id,status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
$embOrderCols=array_column($pdo->query("SHOW COLUMNS FROM embroidery_orders")->fetchAll(),'Field');
if(in_array('pattern_name',$embOrderCols,true)){$pdo->exec("ALTER TABLE embroidery_orders MODIFY pattern_item_code VARCHAR(50) DEFAULT NULL, MODIFY pattern_name VARCHAR(150) DEFAULT NULL");}
if(!in_array('pattern_unit',$embOrderCols,true)){$pdo->exec("ALTER TABLE embroidery_orders ADD pattern_unit VARCHAR(50) DEFAULT NULL AFTER pattern_name");}
if(!in_array('journal_id',$embOrderCols,true)){$pdo->exec("ALTER TABLE embroidery_orders ADD journal_id INT DEFAULT NULL AFTER is_posted");}
if(!in_array('raw_unit',$embOrderCols,true)){$pdo->exec("ALTER TABLE embroidery_orders ADD raw_unit VARCHAR(50) DEFAULT NULL AFTER raw_item_code");}
if(!in_array('raw_factor',$embOrderCols,true)){$pdo->exec("ALTER TABLE embroidery_orders ADD raw_factor DECIMAL(10,3) DEFAULT 1 AFTER raw_unit");}
if(!in_array('pattern_factor',$embOrderCols,true)){$pdo->exec("ALTER TABLE embroidery_orders ADD pattern_factor DECIMAL(10,3) DEFAULT 1 AFTER pattern_unit");}
$pdo->exec("CREATE TABLE IF NOT EXISTS embroidery_receipts (
    id INT AUTO_INCREMENT PRIMARY KEY, order_id INT NOT NULL, receipt_no VARCHAR(40) NOT NULL UNIQUE, receipt_date DATE NOT NULL,
    fabric_wh_id INT NOT NULL, pattern_wh_id INT NOT NULL, embroidered_qty DECIMAL(15,3) NOT NULL, returned_qty DECIMAL(15,3) NOT NULL DEFAULT 0,
    pattern_qty DECIMAL(15,3) NOT NULL, journal_id INT DEFAULT NULL, notes VARCHAR(255) DEFAULT '', is_posted TINYINT DEFAULT 0, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES embroidery_orders(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
$embReceiptCols=array_column($pdo->query("SHOW COLUMNS FROM embroidery_receipts")->fetchAll(),'Field');
if(!in_array('journal_id',$embReceiptCols,true)){$pdo->exec("ALTER TABLE embroidery_receipts ADD journal_id INT DEFAULT NULL AFTER pattern_qty");}
foreach($pdo->query("SHOW INDEX FROM embroidery_receipts")->fetchAll() as $idx){
    if((int)$idx['Non_unique']===0 && $idx['Key_name']!=='PRIMARY' && $idx['Column_name']==='order_id'){
        $hasFkIndex=$pdo->query("SHOW INDEX FROM embroidery_receipts WHERE Key_name='emb_receipts_order_fk_idx'")->fetch();
        if(!$hasFkIndex){$pdo->exec('ALTER TABLE embroidery_receipts ADD INDEX emb_receipts_order_fk_idx (order_id)');}
        $pdo->exec('ALTER TABLE embroidery_receipts DROP INDEX `'.$idx['Key_name'].'`');
    }
}
if(!in_array('pattern_item_code',$embReceiptCols,true)){$pdo->exec("ALTER TABLE embroidery_receipts ADD pattern_item_code VARCHAR(50) DEFAULT NULL AFTER pattern_qty");}
if(!in_array('pattern_name',$embReceiptCols,true)){$pdo->exec("ALTER TABLE embroidery_receipts ADD pattern_name VARCHAR(150) DEFAULT NULL AFTER pattern_item_code");}
if(!in_array('pattern_unit',$embReceiptCols,true)){$pdo->exec("ALTER TABLE embroidery_receipts ADD pattern_unit VARCHAR(50) DEFAULT NULL AFTER pattern_name");}
if(!in_array('pattern_factor',$embReceiptCols,true)){$pdo->exec("ALTER TABLE embroidery_receipts ADD pattern_factor DECIMAL(10,3) DEFAULT 1 AFTER pattern_unit");}
if(!in_array('pattern_price',$embReceiptCols,true)){$pdo->exec("ALTER TABLE embroidery_receipts ADD pattern_price DECIMAL(15,2) DEFAULT 0 AFTER pattern_factor");}
$pdo->exec("CREATE TABLE IF NOT EXISTS embroidery_order_lines (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    item_code VARCHAR(50) NOT NULL,
    item_name VARCHAR(150) DEFAULT '',
    unit_name VARCHAR(50) NOT NULL,
    factor DECIMAL(10,3) NOT NULL DEFAULT 1.000,
    qty DECIMAL(15,3) NOT NULL,
    price DECIMAL(15,2) NOT NULL DEFAULT 0,
    total DECIMAL(15,2) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES embroidery_orders(id) ON DELETE CASCADE,
    INDEX idx_embroidery_order_lines_order (order_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
$embOrdCols2=array_column($pdo->query("SHOW COLUMNS FROM embroidery_orders")->fetchAll(),'Field');
if(in_array('raw_item_code',$embOrdCols2,true)){$pdo->exec("ALTER TABLE embroidery_orders MODIFY raw_item_code VARCHAR(50) DEFAULT NULL");}
if(in_array('raw_qty',$embOrdCols2,true)){$pdo->exec("ALTER TABLE embroidery_orders MODIFY raw_qty DECIMAL(15,3) DEFAULT NULL");}
if(in_array('raw_unit',$embOrdCols2,true)){$pdo->exec("ALTER TABLE embroidery_orders MODIFY raw_unit VARCHAR(50) DEFAULT NULL");}
if(in_array('raw_factor',$embOrdCols2,true)){$pdo->exec("ALTER TABLE embroidery_orders MODIFY raw_factor DECIMAL(10,3) DEFAULT NULL");}
function getUserPerms($pdo) {
    $uid = $_SESSION['user_id'] ?? 1;
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?"); $stmt->execute([$uid]);
    return $stmt->fetch() ?: ['can_add'=>1,'can_edit'=>1,'can_delete'=>1,'can_post'=>1,'can_unpost'=>1];
}
function getAccSettings($pdo) { return $pdo->query("SELECT * FROM accounting_settings WHERE id = 1")->fetch(); }
function erpAssertAccountingDateOpen(PDO $pdo,string $date):void{
    $periodId=(int)($_SESSION['period_id']??1);$st=$pdo->prepare("SELECT * FROM fiscal_periods WHERE id=?");$st->execute([$periodId]);$period=$st->fetch();if(!$period||$period['is_closed'])throw new Exception('الفترة المالية الحالية مغلقة. لا يمكن إضافة أو ترحيل عمليات.');if($date<$period['start_date']||$date>$period['end_date'])throw new Exception('تاريخ العملية خارج حدود السنة المالية المحددة.');
    $monthNo=(int)date('n',strtotime($date));$monthStart=date('Y-m-01',strtotime($date));$monthEnd=date('Y-m-t',strtotime($date));$m=$pdo->prepare("SELECT * FROM fiscal_months WHERE period_id=? AND month_no=?");$m->execute([$periodId,$monthNo]);$row=$m->fetch();if(!$row){$pdo->prepare("INSERT INTO fiscal_months(period_id,month_no,month_start,month_end) VALUES(?,?,?,?)")->execute([$periodId,$monthNo,$monthStart,$monthEnd]);}elseif($row['is_closed'])throw new Exception('الشهر المحاسبي مغلق. لا يمكن إضافة أو ترحيل أو إلغاء ترحيل العملية.');
}
function createAutoJournal($pdo, $type, $refNo, $date, $desc, $lines) {
    if(!in_array($type,['year_close','opening'],true))erpAssertAccountingDateOpen($pdo,$date);
    $pdo->prepare("DELETE FROM journal_headers WHERE reference_no = ? AND voucher_type = ?")->execute([$refNo, $type]);
    $vNo = 'JV-' . strtoupper(substr($type, 0, 3)) . '-' . date('His') . rand(10,99);
    $branchId=(int)($_SESSION['branch_id']??1);$periodId=(int)($_SESSION['period_id']??1);
    $pdo->prepare("INSERT INTO journal_headers (voucher_no, voucher_type, voucher_date, branch_id, period_id, reference_no, description, is_posted, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, 1, ?)")
        ->execute([$vNo, $type, $date, $branchId, $periodId, $refNo, $desc, $_SESSION['user_id'] ?? 1]);
    $jId = $pdo->lastInsertId();
    $ins = $pdo->prepare("INSERT INTO journal_details (header_id, account_code, currency_code, exchange_rate, debit_foreign, credit_foreign, debit_local, credit_local, line_notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    foreach ($lines as $l) {
        $r = $l['rate'] ?? 1; $df = $l['debit'] ?? 0; $cf = $l['credit'] ?? 0;
        $ins->execute([$jId, $l['account'], $l['currency'] ?? 'YER', $r, $df, $cf, $df*$r, $cf*$r, $l['notes'] ?? $desc]);
    }
    return $jId;
}
function getItemStock($pdo, $itemCode, $whId = null) {
    $qty = 0.0;
    $periodId=(int)($_SESSION['period_id']??1);$periodStmt=$pdo->prepare("SELECT start_date,end_date FROM fiscal_periods WHERE id=?");$periodStmt->execute([$periodId]);$period=$periodStmt->fetch();$periodStart=$period['start_date']??'1900-01-01';$periodEnd=$period['end_date']??'2999-12-31';
    $opening=$pdo->prepare("SELECT COALESCE(SUM(quantity),0) FROM fiscal_opening_stock WHERE period_id=? AND branch_id=? AND item_code=?" );$opening->execute([$periodId,(int)($_SESSION['branch_id']??1),$itemCode]);$qty+=(float)$opening->fetchColumn();
    $sql = "SELECT sh.op_type, sd.qty, sd.book_qty, sd.factor FROM stock_details sd JOIN stock_headers sh ON sd.header_id = sh.id WHERE sh.is_posted = 1 AND sd.item_code = ? AND sh.doc_date BETWEEN ? AND ?";
    $params = [$itemCode,$periodStart,$periodEnd];
    if ($whId) { $sql .= " AND sh.wh_id = ?"; $params[] = $whId; }
    $st = $pdo->prepare($sql); $st->execute($params);
    foreach ($st->fetchAll() as $r) {
        $rq = floatval($r['qty']);
        if (in_array($r['op_type'], ['opening_stock', 'supply', 'production_receipt', 'embroidery_receive'])) $qty += $rq;
        elseif (in_array($r['op_type'], ['supply_return', 'production_issue', 'embroidery_send'])) $qty -= $rq;
        elseif (in_array($r['op_type'], ['stocktaking', 'adjustment'])) $qty += floatval($r['qty']) - floatval($r['book_qty']);
    }

    $sql2 = "SELECT ih.inv_type, idt.qty, idt.factor FROM invoice_details idt JOIN invoice_headers ih ON idt.inv_id = ih.id WHERE ih.is_posted = 1 AND idt.item_code = ? AND ih.inv_date BETWEEN ? AND ?";
    $params2 = [$itemCode,$periodStart,$periodEnd];
    if ($whId) { $sql2 .= " AND ih.wh_id = ?"; $params2[] = $whId; }
    $st2 = $pdo->prepare($sql2); $st2->execute($params2);
    foreach ($st2->fetchAll() as $r) {
        $rq = floatval($r['qty']) * floatval($r['factor']);
        if (in_array($r['inv_type'], ['purchases','sales_return'], true)) $qty += $rq;
        if (in_array($r['inv_type'], ['sales','purchases_return'], true)) $qty -= $rq;
    }

    $sql3 = "SELECT SUM(po.raw_qty_used) FROM production_orders po WHERE po.is_posted = 1 AND po.raw_item_code = ? AND po.order_date BETWEEN ? AND ? AND NOT EXISTS (SELECT 1 FROM production_materials pm WHERE pm.order_id=po.id)";
    $params3 = [$itemCode,$periodStart,$periodEnd];
    if ($whId) { $sql3 .= " AND raw_wh_id = ?"; $params3[] = $whId; }
    $st3 = $pdo->prepare($sql3); $st3->execute($params3); $qty -= floatval($st3->fetchColumn());

    $sql4 = "SELECT SUM(po.fg_qty_produced) FROM production_orders po WHERE po.is_posted = 1 AND po.fg_item_code = ? AND po.order_date BETWEEN ? AND ? AND NOT EXISTS (SELECT 1 FROM production_materials pm WHERE pm.order_id=po.id)";
    $params4 = [$itemCode,$periodStart,$periodEnd];
    if ($whId) { $sql4 .= " AND fg_wh_id = ?"; $params4[] = $whId; }
    $st4 = $pdo->prepare($sql4); $st4->execute($params4); $qty += floatval($st4->fetchColumn());

    return round($qty, 3);
}

function erpItemUnit($pdo, $itemCode, $unitName) {
    $st = $pdo->prepare("SELECT factor, sale_price FROM item_units WHERE item_code=? AND unit_name=? LIMIT 1");
    $st->execute([$itemCode, $unitName]);
    $row = $st->fetch();
    if ($row) return $row;
    $st = $pdo->prepare("SELECT unit_code AS unit_name, 1.000 AS factor, sale_price FROM items WHERE item_code=? LIMIT 1");
    $st->execute([$itemCode]);
    return $st->fetch() ?: ['unit_name'=>$unitName, 'factor'=>1, 'sale_price'=>0];
}

function erpPostJournal(PDO $pdo, $headerId) {
    $pdo->prepare("UPDATE journal_headers SET is_posted=1 WHERE id=?")->execute([$headerId]);
}

function erpUnpostJournal(PDO $pdo, $headerId) {
    $pdo->prepare("UPDATE journal_headers SET is_posted=0 WHERE id=?")->execute([$headerId]);
}

function recalculateItemAverageCost(PDO $pdo, string $itemCode): void {
    $purchase = $pdo->prepare("SELECT COALESCE(SUM(CASE WHEN h.inv_type IN ('purchases','sales_return') THEN d.qty*d.factor ELSE -(d.qty*d.factor) END),0) AS quantity, COALESCE(SUM(CASE WHEN h.inv_type IN ('purchases','sales_return') THEN d.total*h.exchange_rate ELSE -(d.total*h.exchange_rate) END),0) AS value FROM invoice_details d JOIN invoice_headers h ON h.id=d.inv_id WHERE h.is_posted=1 AND h.inv_type IN ('purchases','purchases_return','sales_return') AND d.item_code=?");
    $purchase->execute([$itemCode]);
    $purchases = $purchase->fetch();

    $stock = $pdo->prepare("SELECT COALESCE(SUM(CASE WHEN h.op_type IN ('opening_stock','supply','production_receipt') THEN d.qty WHEN h.op_type='supply_return' THEN -d.qty WHEN h.op_type IN ('stocktaking','adjustment') THEN d.qty-d.book_qty ELSE 0 END),0) AS quantity, COALESCE(SUM(CASE WHEN h.op_type IN ('opening_stock','supply','production_receipt') THEN d.total_cost WHEN h.op_type='supply_return' THEN -d.total_cost WHEN h.op_type IN ('stocktaking','adjustment') AND d.qty>=d.book_qty THEN d.total_cost WHEN h.op_type IN ('stocktaking','adjustment') THEN -d.total_cost ELSE 0 END),0) AS value FROM stock_details d JOIN stock_headers h ON h.id=d.header_id WHERE h.is_posted=1 AND d.item_code=?");
    $stock->execute([$itemCode]);
    $stockReceipts = $stock->fetch();

    $quantity = floatval($purchases['quantity']) + floatval($stockReceipts['quantity']);
    $value = floatval($purchases['value']) + floatval($stockReceipts['value']);
    if ($quantity > 0 && $value > 0) {
        $pdo->prepare("UPDATE items SET cost_price=? WHERE item_code=?")->execute([round($value/$quantity, 2), $itemCode]);
    }
}
?>

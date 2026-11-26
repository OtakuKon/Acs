<?php
session_start();
if(!isset($_SESSION['user_id'])){header('Location: login.php');exit;}
require_once __DIR__.'/../db.php';
$perms=getUserPerms($pdo);
$company=$pdo->query("SELECT * FROM company_info WHERE id=1")->fetch();
$branchStmt=$pdo->prepare("SELECT * FROM branches WHERE id=? AND is_active=1");$branchStmt->execute([(int)($_SESSION['branch_id']??1)]);$branch=$branchStmt->fetch()?:$pdo->query("SELECT * FROM branches WHERE is_active=1 LIMIT 1")->fetch();
$periodStmt=$pdo->prepare("SELECT * FROM fiscal_periods WHERE id=? AND is_closed=0");$periodStmt->execute([(int)($_SESSION['period_id']??0)]);$period=$periodStmt->fetch()?:$pdo->query("SELECT * FROM fiscal_periods WHERE is_current=1 AND is_closed=0 LIMIT 1")->fetch();
$page=$_GET['page']??'dashboard';
$allowed=['dashboard','system_setup','financial','partners','inventory','purchases','sales','production','embroidery','reports'];
?><!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?=htmlspecialchars($company['company_name']??'ACS ERP')?></title>
<link rel="stylesheet" href="assets/css/tailwind.css">
<link rel="stylesheet" href="assets/css/fontawesome.min.css">
<link rel="stylesheet" href="assets/css/app.css">
<link rel="stylesheet" href="assets/css/fonts.css">
<link rel="stylesheet" href="assets/css/responsive.css">
<style>
.erp-print-header,.erp-print-footer{display:none}
@media print{
 body{background:#fff!important;color:#111!important;font-family:Tahoma,Arial,sans-serif!important}
 .erp-print-header{display:block!important;border-bottom:2px solid #111;margin:0 0 18px;padding:0 0 10px;color:#111}
 .erp-print-head-row{display:grid;grid-template-columns:1fr 2fr 1fr;align-items:start;gap:12px}
 .erp-print-branch{text-align:right;font-size:15px;font-weight:700}
 .erp-print-branch small{display:block;font-size:10px;font-weight:400;margin-top:3px}
 .erp-print-title{text-align:center;font-size:20px;font-weight:700;padding-top:22px}
 .erp-print-period{text-align:left;font-size:10px;padding-top:4px}
 .erp-print-meta{display:flex;justify-content:center;gap:28px;margin-top:12px;font-size:11px}
 .erp-print-meta span{font-weight:700;margin-left:4px}
 .erp-print-footer{display:grid!important;grid-template-columns:repeat(3,1fr);gap:25px;margin-top:40px;padding-top:10px;border-top:1px solid #111;text-align:center;font-size:11px;color:#111}
 .erp-print-footer div{padding-top:18px}
 .no-print,.erp-top,.erp-nav,.erp-actions,.erp-history{display:none!important}
 .erp-main{max-width:none!important;padding:0!important;margin:0!important;color:#111!important}
 .erp-card{border:0!important;background:#fff!important;box-shadow:none!important;padding:0!important}
 .erp-table{color:#111!important;border:1px solid #444!important}
 .erp-table th,.erp-table td{color:#111!important;border:1px solid #aaa!important;background:#fff!important}
 .erp-table th{font-weight:700!important}
 input,select,textarea{color:#111!important;background:#fff!important;border:0!important}
}
</style>
</head>
<body>
<div class="erp-shell">
<header class="erp-top no-print">
 <div class="erp-brandbar">
  <div class="erp-brand"><div class="erp-logo"><i class="fas fa-chart-line"></i></div><div><b><?=htmlspecialchars($company['company_name']??'ACS ERP')?></b><small style="display:block;color:#34d399;font-size:10px"><?=htmlspecialchars($branch['branch_name']??'')?></small></div></div>
  <div style="text-align:left;font-size:11px"><b><?=htmlspecialchars($_SESSION['full_name'])?></b><br><span style="color:#64748b"><?=htmlspecialchars($period['period_name']??'')?></span></div>
 </div>
 <nav class="erp-nav"><?php $nav=[['dashboard','home','الرئيسية'],['system_setup','sliders-h','الإعدادات'],['financial','vault','المالي'],['inventory','boxes','المخزون'],['purchases','shopping-cart','المشتريات'],['sales','cash-register','المبيعات'],['production','cut','الإنتاج'],['embroidery','border-style','التطريز'],['reports','chart-pie','التقارير']];foreach($nav as$item):?><a class="<?=$page===$item[0]?'active':''?>" href="index.php?page=<?=$item[0]?>"><i class="fas fa-<?=$item[1]?>"></i> <?=$item[2]?></a><?php endforeach;?><a href="logout.php" style="color:#fb7185"><i class="fas fa-sign-out-alt"></i> خروج</a></nav>
</header>
<?php
$printTitle='النظام المحاسبي المتكامل';
$printMeta=[];
if($page==='purchases'||$page==='sales'){$printTitle=isset($_GET['return'])?($page==='purchases'?'مردود مشتريات':'مردود مبيعات'):($page==='purchases'?'فاتورة مشتريات':'فاتورة مبيعات');if(isset($_GET['edit'])){$ps=$pdo->prepare('SELECT inv_no,inv_date FROM invoice_headers WHERE id=?');$ps->execute([(int)$_GET['edit']]);if($pm=$ps->fetch())$printMeta=['رقم المستند'=>$pm['inv_no'],'التاريخ'=>$pm['inv_date']];}}
elseif($page==='reports'){$reportTitles=['journal_detail'=>'اليومية العامة التفصيلية','item_movement'=>'حركة الصنف التفصيلية','stock'=>'أرصدة المخازن','statement'=>'كشف الحساب','trial'=>'ميزان المراجعة'];$printTitle=$reportTitles[($_GET['sub']??'')]??'التقارير المالية والمخزنية';}
elseif($page==='inventory'){$printTitle='الحركة المخزنية';}
elseif($page==='production'){$printTitle='أمر إنتاج';}
elseif($page==='embroidery'){$printTitle='معمل التطريز';}
?>
<main class="erp-main"><div class="erp-print-header"><div class="erp-print-head-row"><div class="erp-print-branch"><?=htmlspecialchars($branch['branch_name']??'')?><small><?=htmlspecialchars($company['company_name']??'')?></small></div><div class="erp-print-title"><?=htmlspecialchars($printTitle)?></div><div class="erp-print-period"><?=htmlspecialchars($period['period_name']??'')?><br><?=date('Y-m-d')?></div></div><?php if($printMeta):?><div class="erp-print-meta"><?php foreach($printMeta as$k=>$v):?><div><span><?=htmlspecialchars($k)?>:</span><?=htmlspecialchars($v)?></div><?php endforeach;?></div><?php endif;?></div><?php $periodGuardError='';try{if($_SERVER['REQUEST_METHOD']==='POST'&&(isset($_POST['save_invoice'])||isset($_POST['save_stock'])||isset($_POST['save_production'])||isset($_POST['save_embroidery_send'])||isset($_POST['save_embroidery_receive'])||isset($_POST['save_voucher']))){$guardDate=$_POST['inv_date']??$_POST['doc_date']??$_POST['order_date']??$_POST['receipt_date']??$_POST['voucher_date']??date('Y-m-d');erpAssertAccountingDateOpen($pdo,$guardDate);}if($_SERVER['REQUEST_METHOD']==='GET'&&isset($_GET['action'],$_GET['id'])&&in_array($_GET['action'],['post','unpost','delete','delete_stock'],true)){if($page==='purchases'||$page==='sales'){$q=$pdo->prepare('SELECT inv_date FROM invoice_headers WHERE id=?');$q->execute([(int)$_GET['id']]);$guardDate=$q->fetchColumn();}elseif($page==='inventory'){$q=$pdo->prepare('SELECT doc_date FROM stock_headers WHERE id=?');$q->execute([(int)$_GET['id']]);$guardDate=$q->fetchColumn();}elseif($page==='production'){$q=$pdo->prepare('SELECT order_date FROM production_orders WHERE id=?');$q->execute([(int)$_GET['id']]);$guardDate=$q->fetchColumn();}elseif($page==='embroidery'){$q=$pdo->prepare('SELECT order_date FROM embroidery_orders WHERE id=?');$q->execute([(int)$_GET['id']]);$guardDate=$q->fetchColumn();}if(!empty($guardDate))erpAssertAccountingDateOpen($pdo,$guardDate);}}catch(Throwable$e){$periodGuardError=$e->getMessage();}if($periodGuardError):?><div class="erp-alert erp-alert-error"><?=htmlspecialchars($periodGuardError)?></div><?php elseif(in_array($page,$allowed,true)):if($page==='purchases'||$page==='sales'){$invType=$page==='purchases'?(isset($_GET['return'])?'purchases_return':'purchases'):(isset($_GET['return'])?'sales_return':'sales');include __DIR__.'/invoice_module_v3.php';}elseif($page==='inventory'){include __DIR__.'/inventory_module_v5.php';}elseif($page==='financial'){include __DIR__.'/financial_module_v3.php';}else include __DIR__.'/../modules/'.$page.'.php';endif;?></main><div class="erp-print-footer"><div>المحاسب<br>التوقيع: ______________</div><div>مدير المبيعات<br>التوقيع: ______________</div><div>مدير الفرع<br>التوقيع: ______________</div></div>
</div>
</body>
</html>

<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_partner'])) {
    $pdo->prepare("INSERT INTO partners (partner_code, partner_name, partner_type, phone, account_code) VALUES (?, ?, ?, ?, ?)")->execute([$_POST['partner_code'],$_POST['partner_name'],$_POST['partner_type'],$_POST['phone'],$_POST['account_code']]);
}
$partners = $pdo->query("SELECT * FROM partners ORDER BY id DESC")->fetchAll();
$accounts = $pdo->query("SELECT * FROM accounts")->fetchAll();
?>
<div class="bg-slate-900 border border-slate-800 p-6 rounded-2xl mb-6">
    <h2 class="text-xl font-bold text-white mb-4">العملاء والموردين</h2>
    <form method="POST" class="grid grid-cols-5 gap-3"><input type="hidden" name="add_partner" value="1">
        <input type="text" name="partner_code" value="P-<?php echo rand(100,999); ?>" class="bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-white">
        <input type="text" name="partner_name" placeholder="الاسم" required class="bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-white">
        <select name="partner_type" class="bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-white"><option value="customer">عميل</option><option value="supplier">مورد</option><option value="both">عميل ومورد</option></select>
        <input type="text" name="phone" placeholder="الهاتف" class="bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-white">
        <select name="account_code" class="bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-white"><?php foreach($accounts as $a) echo "<option value='{$a['account_code']}'>{$a['account_name']}</option>"; ?></select>
        <button class="col-span-5 bg-indigo-600 py-2 rounded-xl font-bold">حفظ</button>
    </form>
</div>
<div class="bg-slate-900 border border-slate-800 p-6 rounded-2xl"><table class="w-full text-right text-sm"><thead><tr class="bg-slate-800/60"><th class="p-3">الكود</th><th class="p-3">الاسم</th><th class="p-3">النوع</th><th class="p-3">الهاتف</th></tr></thead><tbody><?php foreach($partners as $p) echo "<tr class='border-t border-slate-800'><td class='p-3'>{$p['partner_code']}</td><td class='p-3 font-bold'>{$p['partner_name']}</td><td class='p-3'>{$p['partner_type']}</td><td class='p-3'>{$p['phone']}</td></tr>"; ?></tbody></table></div>
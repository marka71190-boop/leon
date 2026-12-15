<?php
require dirname(__DIR__) . '/inc/bootstrap.php';
require __DIR__ . '/_layout.php';
$admin = require_admin('orders');

// Запросы «Рассчитать смету»: простые заявки без реквизитов
$statuses = lead_statuses();
$channels = lead_channels();

/** Удалить файлы заявки с диска */
function lead_files_purge(int $id): void
{
    $dir = lead_files_dir($id);
    foreach (glob($dir . '/*') ?: [] as $f) @unlink($f);
    @rmdir($dir);
}

if (is_post()) {
    csrf_check();
    $id = (int)post('id');
    $action = post('action');
    $lead = q('SELECT * FROM leads WHERE id = ?', [$id])->fetch();
    if (!$lead) {
        redirect('admin/leads.php');
    }
    if ($action === 'save') {
        $st = array_key_exists(post('status'), $statuses) ? post('status') : $lead['status'];
        q('UPDATE leads SET status = ?, note = ?, updated_at = ? WHERE id = ?', [$st, mb_substr(post('note'), 0, 5000), date('Y-m-d H:i:s'), $id]);
        flash('Запрос № ' . $id . ' сохранён: «' . $statuses[$st] . '».');
        redirect('admin/leads.php?id=' . $id);
    }
    if ($action === 'delete') {
        lead_files_purge($id);
        q('DELETE FROM leads WHERE id = ?', [$id]);
        flash('Запрос № ' . $id . ' удалён вместе с файлами.');
        redirect('admin/leads.php');
    }
    redirect('admin/leads.php');
}

$id = is_string($_GET['id'] ?? null) ? (int)$_GET['id'] : 0;
if ($id) {
    $l = q('SELECT * FROM leads WHERE id = ?', [$id])->fetch();
    if (!$l) {
        redirect('admin/leads.php');
    }
    $files = json_decode((string)$l['files'], true) ?: [];
    $tel = preg_replace('~[^\d+]~', '', $l['phone']);
    $wa = preg_replace('~\D~', '', normalize_phone($l['phone']));
    admin_header('Запрос сметы № ' . $id, 'leads');
    ?>
    <div class="a-head"><h1>Запрос сметы № <?= $id ?> <span class="pill pill-<?= e($l['status']) ?>" style="vertical-align:middle"><?= e($statuses[$l['status']] ?? $l['status']) ?></span></h1><div class="a-actions"><a href="<?= url('admin/leads.php') ?>">← Все запросы</a></div></div>
    <div class="a-grid" style="grid-template-columns: minmax(0, 1.4fr) minmax(0, 1fr); align-items:start">
      <div class="a-card">
        <h2>Клиент</h2>
        <table class="a-table a-kv"><tbody>
          <tr><th>Имя</th><td><b><?= e($l['name']) ?></b></td></tr>
          <tr><th>Телефон</th><td><a href="tel:<?= e($tel) ?>"><?= e($l['phone']) ?></a></td></tr>
          <tr><th>Эл. почта</th><td><?= $l['email'] !== '' ? '<a href="mailto:' . e($l['email']) . '?subject=' . rawurlencode('Расчёт по запросу № ' . $id . ' — ' . setting('site_name')) . '">' . e($l['email']) . '</a>' : '—' ?></td></tr>
          <tr><th>Прислать смету</th><td><b><?= e($channels[$l['contact_via']] ?? $l['contact_via']) ?></b>
            <?php if ($l['contact_via'] === 'whatsapp' && $wa): ?> · <a href="https://wa.me/<?= e($wa) ?>" target="_blank" rel="noopener">открыть чат</a><?php endif; ?></td></tr>
          <tr><th>Когда</th><td><?= date('d.m.Y H:i', strtotime($l['created_at'])) ?></td></tr>
          <tr><th>Откуда</th><td><?= e($l['source'] ?: '—') ?><?php if ($l['page_url'] !== ''): ?><div class="a-muted" style="font-size:12px; word-break:break-all"><?= e($l['page_url']) ?></div><?php endif; ?></td></tr>
        </tbody></table>
        <h2 style="margin-top:20px">Сообщение</h2>
        <div style="white-space:pre-wrap; background:var(--soft); padding:14px 16px; border-radius:8px"><?= $l['message'] !== '' ? e($l['message']) : '<span class="a-muted">Без сообщения</span>' ?></div>
        <h2 style="margin-top:20px">Файлы</h2>
        <?php if (!$files): ?><p class="a-muted">Файлов нет.</p><?php else: ?>
          <ul style="margin:0; padding-left:20px">
          <?php foreach ($files as $i => $f): ?>
            <li><a href="<?= url('admin/lead_file.php?id=' . $id . '&n=' . $i) ?>"><?= e($f['name']) ?></a> <span class="a-muted">· <?= number_format(((int)$f['size']) / 1048576, 1, ',', ' ') ?> МБ</span></li>
          <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </div>
      <div class="a-card">
        <h2>Работа с запросом</h2>
        <form method="post" style="display:flex; flex-direction:column; gap:12px"><?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= $id ?>">
          <label class="a-field">Статус
            <select name="status"><?php foreach ($statuses as $k => $label): ?><option value="<?= $k ?>"<?= $l['status'] === $k ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select>
          </label>
          <?= a_textarea('note', 'Заметка менеджера', $l['note'], 'Видна только в админке: сумма сметы, договорённости, когда перезвонить', false, 5) ?>
          <button class="a-btn" type="submit">Сохранить</button>
        </form>
        <p class="a-muted" style="font-size:13px">Когда клиент будет готов заказать, оформите заказ как обычно — через корзину на сайте или по телефону.</p>
        <form method="post" data-confirm="Удалить запрос № <?= $id ?> вместе с файлами?" style="margin-top:14px"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $id ?>"><button class="a-btn a-btn-danger a-btn-sm" type="submit">Удалить запрос</button></form>
      </div>
    </div>
    <?php
    admin_footer();
    exit;
}

$filter = is_string($_GET['status'] ?? null) && isset($statuses[$_GET['status']]) ? $_GET['status'] : '';
$rows = $filter
    ? q('SELECT * FROM leads WHERE status = ? ORDER BY id DESC LIMIT 500', [$filter])->fetchAll()
    : q("SELECT * FROM leads WHERE status <> 'spam' ORDER BY id DESC LIMIT 500")->fetchAll();
$counts = q('SELECT status, COUNT(*) AS n FROM leads GROUP BY status')->fetchAll(PDO::FETCH_KEY_PAIR);

admin_header('Запросы сметы', 'leads');
?>
<div class="a-head"><h1>Запросы сметы</h1><div class="a-actions"><a class="a-btn a-btn-out a-btn-sm" href="<?= url('admin/settings.php#g-Заявка на смету') ?>">Тексты формы</a><a class="a-btn a-btn-out a-btn-sm" href="<?= url('raschet-smety') ?>" target="_blank">Форма на сайте ↗</a></div></div>
<p class="a-muted" style="margin-top:-12px">Заявки из формы «<?= e(setting('estimate_button')) ?>»: клиент оставляет имя, телефон, почту, сообщение и файлы без реквизитов и корзины. Уведомления приходят туда же, куда и заказы.</p>
<div class="a-filters">
  <a class="a-chip <?= $filter === '' ? 'on' : '' ?>" href="<?= url('admin/leads.php') ?>">Все</a>
  <?php foreach ($statuses as $k => $label): ?><a class="a-chip <?= $filter === $k ? 'on' : '' ?>" href="<?= url('admin/leads.php?status=' . $k) ?>"><?= e($label) ?><?= !empty($counts[$k]) ? ' · ' . (int)$counts[$k] : '' ?></a><?php endforeach; ?>
</div>
<?php if (!$rows): ?>
  <div class="a-card a-muted">Запросов пока нет.</div>
<?php else: ?>
<div class="a-table-wrap"><table class="a-table">
  <thead><tr><th>№</th><th>Когда</th><th>Клиент</th><th>Прислать</th><th>Сообщение</th><th>Статус</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): $nf = count(json_decode((string)$r['files'], true) ?: []); ?>
    <tr>
      <td><a href="<?= url('admin/leads.php?id=' . $r['id']) ?>"><b><?= (int)$r['id'] ?></b></a></td>
      <td style="white-space:nowrap"><?= date('d.m.Y H:i', strtotime($r['created_at'])) ?></td>
      <td><a href="<?= url('admin/leads.php?id=' . $r['id']) ?>"><b><?= e($r['name']) ?></b></a><div class="a-muted" style="font-size:13px"><?= e($r['phone']) ?><?= $r['email'] !== '' ? ' · ' . e($r['email']) : '' ?></div></td>
      <td><?= e($channels[$r['contact_via']] ?? $r['contact_via']) ?></td>
      <td style="max-width:360px"><?= e(seo_cut($r['message'], 120)) ?: '<span class="a-muted">—</span>' ?><?= $nf ? ' <span class="pill">файлов: ' . $nf . '</span>' : '' ?><?php if ($r['source'] !== ''): ?><div class="a-muted" style="font-size:12px"><?= e($r['source']) ?></div><?php endif; ?></td>
      <td><span class="pill pill-<?= e($r['status']) ?>"><?= e($statuses[$r['status']] ?? $r['status']) ?></span></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<?php endif; ?>
<?php admin_footer();

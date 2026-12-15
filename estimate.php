<?php
// «Рассчитать смету»: простая заявка без реквизитов. Адрес: /raschet-smety
require_once __DIR__ . '/inc/bootstrap.php';

if (!estimate_on()) {
    page_404();
}
seo_canonical_redirect('raschet-smety');

$errors = [];
$old = ['from' => 'Страница «' . setting('estimate_title') . '»'];
if (is_post()) {
    csrf_check();
    $tooFast = time() - (int)post('t') < 3;               // форму заполнили быстрее, чем человек
    $bot = trim((string)($_POST['website'] ?? '')) !== ''; // заполнено скрытое поле
    $recent = (int)q("SELECT COUNT(*) FROM leads WHERE ip = ? AND created_at > ?", [client_ip(), date('Y-m-d H:i:s', time() - 3600)])->fetchColumn();
    if ($bot || $tooFast) {
        redirect('raschet-smety?sent=1');
    }
    if ($recent >= 5) {
        $errors[] = 'Слишком много запросов с вашего адреса. Позвоните нам: ' . setting('phone') . '.';
        $old = $_POST;
    } else {
        $r = lead_create($_POST, $_FILES['files'] ?? []);
        if (isset($r['id'])) {
            $_SESSION['goal_estimate'] = $r['id'];
            redirect('raschet-smety?sent=' . $r['id']);
        }
        $errors = $r['errors'];
        $old = $r['old'];
    }
}

$sent = isset($_GET['sent']);
$goal = $sent && (int)($_SESSION['goal_estimate'] ?? 0) === (int)$_GET['sent'];
if ($goal) {
    unset($_SESSION['goal_estimate']);
}
page_header(setting('estimate_title'), [
    'title_raw' => setting('estimate_title') . ' — ' . setting('site_name'),
    'description' => setting('estimate_text') . ' Тарельчатые дюбели, площадки под стяжку, якорные скобы и СВП оптом от производителя в Краснодаре.',
    'canonical' => 'raschet-smety',
    'robots' => $sent ? 'noindex, follow' : '',
    'jsonld' => [ld_breadcrumbs([['Главная', ''], [setting('estimate_title'), 'raschet-smety']])],
]);
?>
<div class="container page-pad">
  <nav class="crumbs" aria-label="Навигация"><a href="<?= url() ?>">Главная</a> / <?= e(setting('estimate_title')) ?></nav>
  <?php if ($sent): ?>
    <section class="od-head est-done"<?= $goal ? ' data-goal-estimate' : '' ?>>
      <span class="od-check" aria-hidden="true"><?= icon('check', 30) ?></span>
      <h1 style="margin:0">Запрос отправлен</h1>
      <p style="margin:0; max-width:640px"><?= e(setting('estimate_done')) ?></p>
      <p style="margin:0">Если нужно срочно — звоните: <a href="tel:<?= e(preg_replace('~[^\d+]~', '', setting('phone'))) ?>"><b><?= e(setting('phone')) ?></b></a></p>
      <div class="hero-actions" style="margin-top:6px"><a class="btn btn-accent" href="<?= url('catalog') ?>">Перейти в каталог</a><a class="btn btn-outline" href="<?= url() ?>">На главную</a></div>
    </section>
  <?php else: ?>
    <div class="est-page">
      <div>
        <h1><?= e(setting('estimate_title')) ?></h1>
        <p class="est-lead"><?= e(setting('estimate_text')) ?></p>
        <ul class="est-why">
          <li><b>Без реквизитов и корзины.</b> Достаточно имени и телефона — остальное уточнит менеджер.</li>
          <li><b>Любой формат.</b> Пришлите спецификацию, смету проекта, фото списка или просто напишите позиции и количество.</li>
          <li><b>Документы для юрлиц.</b> Подготовим смету или коммерческое предложение, затем счёт и договор.</li>
        </ul>
        <p class="muted">Удобнее позвонить? <a href="tel:<?= e(preg_replace('~[^\d+]~', '', setting('phone'))) ?>"><b><?= e(setting('phone')) ?></b></a><?php if (setting('email') !== ''): ?> · <a href="mailto:<?= e(setting('email')) ?>"><?= e(setting('email')) ?></a><?php endif; ?></p>
      </div>
      <form class="est-form box" method="post" action="<?= url('raschet-smety') ?>" enctype="multipart/form-data">
        <?php if ($errors): ?>
          <div class="flash flash-error" role="alert"><b>Проверьте форму:</b><ul style="margin:6px 0 0; padding-left:20px"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div>
        <?php endif; ?>
        <?= estimate_fields($old) ?>
        <button class="btn btn-accent btn-lg btn-block" type="submit">Отправить запрос</button>
      </form>
    </div>
  <?php endif; ?>
</div>
<?php page_footer();

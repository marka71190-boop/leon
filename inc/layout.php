<?php
declare(strict_types=1);

function icon(string $name, int $size = 22): string
{
    $paths = [
        'menu'   => '<path d="M4 6h16M4 12h16M4 18h16"/>',
        'search' => '<circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/>',
        'user'   => '<circle cx="12" cy="8" r="4"/><path d="M4 21c1.5-4 4.5-6 8-6s6.5 2 8 6"/>',
        'cart'   => '<path d="M3 4h2l2.4 11.2a1 1 0 0 0 1 .8h9.2a1 1 0 0 0 1-.8L20 8H6"/><circle cx="9" cy="20" r="1.4"/><circle cx="17" cy="20" r="1.4"/>',
        'doc'    => '<path d="M6 2h9l5 5v15H6z"/><path d="M15 2v5h5"/><path d="M9 13h7M9 17h5"/>',
        'trash'  => '<path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/>',
        'check'  => '<path d="M5 12l5 5 9-10"/>',
        'close'  => '<path d="M6 6l12 12M18 6L6 18"/>',
        'clip'   => '<path d="M21 11.5l-8.6 8.6a5 5 0 0 1-7.1-7.1l8.6-8.6a3.3 3.3 0 0 1 4.7 4.7l-8.6 8.6a1.7 1.7 0 0 1-2.4-2.4l7.9-7.9"/>',
        'mail'   => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>',
        'calc'   => '<rect x="5" y="2" width="14" height="20" rx="2"/><path d="M8 6h8M8 11h2M14 11h2M8 15h2M14 15h2M8 19h2M14 19h2"/>',
    ];
    return '<svg class="ic" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($paths[$name] ?? '') . '</svg>';
}

/** Знак-гора Leon_pro. $onDark — вариант для тёмного фона */
function logo_mark(int $w = 46, bool $onDark = false): string
{
    $peak = $onDark ? '#F4F1EC' : '#17171A';
    $sep  = $onDark ? '#1A1A1C' : '#FFFFFF';
    $h = (int)round($w * 0.8);
    return '<svg width="' . $w . '" height="' . $h . '" viewBox="0 0 120 96" aria-hidden="true">'
        . '<polygon points="46,6 6,74 86,74" fill="' . $peak . '"/>'
        . '<polygon points="66,14 28,74 104,74" fill="' . $peak . '" stroke="' . $sep . '" stroke-width="4" stroke-linejoin="round"/>'
        . '<polygon points="66,34 40,74 92,74" fill="var(--accent)"/>'
        . '<polygon points="14,66 106,66 116,92 4,92" fill="var(--accent)"/></svg>';
}

function logo_big(int $w = 300): string
{
    $h = (int)round($w * 470 / 600);
    return '<svg viewBox="0 0 600 470" width="' . $w . '" height="' . $h . '" role="img" aria-label="' . e(setting('site_name')) . '">'
        . '<defs><linearGradient id="lgOr" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#F59A3A"/><stop offset="1" stop-color="#D9620F"/></linearGradient></defs>'
        . '<polygon points="250,40 40,400 460,400" fill="#F4F1EC"/><polygon points="330,70 130,400 530,400" fill="#F4F1EC"/>'
        . '<polygon points="320,140 170,400 470,400" fill="url(#lgOr)"/><polygon points="90,360 510,360 560,450 40,450" fill="var(--accent)"/>'
        . '<text x="300" y="424" text-anchor="middle" fill="#17171A" font-family="Unbounded, sans-serif" font-weight="700" font-size="54">' . e(setting('site_name')) . '</text></svg>';
}

function wordmark(): string
{
    $name = setting('site_name');
    $first = mb_substr($name, 0, 1);
    $rest = mb_substr($name, 1);
    return '<span class="wordmark"><span class="accent-text">' . e($first) . '</span>' . e($rest) . '</span>';
}

function accent_css(): string
{
    $c = setting('accent_color');
    if (!preg_match('~^#[0-9a-f]{6}$~i', $c)) {
        $c = '#F07F1F';
    }
    return '<style>:root{--accent:' . $c . '}</style>';
}

/**
 * Шапка страницы. $opt: description, robots, canonical (путь как у url()), image (файл из uploads/assets),
 * type (website|product), jsonld (массив схем schema.org), title_raw (готовый title без добавки названия сайта).
 */
function page_header(string $title = '', array $opt = []): void
{
    $siteTitle = $opt['title_raw'] ?? ($title ? $title . ' — ' . setting('site_name') : setting('seo_title'));
    $desc = seo_cut((string)($opt['description'] ?? '') ?: setting('seo_description'), 200);
    $robots = setting('seo_noindex') === '1' ? 'noindex, nofollow' : (string)($opt['robots'] ?? '');
    if (array_key_exists('canonical', $opt)) {
        $canonical = $opt['canonical'] === null ? '' : abs_url((string)$opt['canonical']);
    } else {
        $script = ltrim(substr((string)($_SERVER['SCRIPT_NAME'] ?? ''), strlen(BASE)), '/');
        $canonical = abs_url($script === 'index.php' ? '' : $script);
    }
    $img = (string)($opt['image'] ?? '') ?: setting('seo_og_image') ?: 'assets/og-image.jpg';
    if (str_starts_with($img, 'assets/')) {
        $ogImage = abs_url($img);
    } else {
        // Для соцсетей и мессенджеров — JPEG до 1200 px (не тяжёлый оригинал с телефона)
        $og = img_variant($img, 1200, 'jpg');
        $ogImage = abs_url(ltrim(substr(strtok($og['src'], '?'), strlen(BASE)), '/'));
    }
    $jsonld = (array)($opt['jsonld'] ?? []);
    $menuPages = q('SELECT slug, title FROM pages WHERE in_menu = 1 ORDER BY sort, id')->fetchAll();
    $cats = q('SELECT id, name, slug FROM categories WHERE active = 1 ORDER BY sort, id')->fetchAll();
    $cartCount = cart_count();
    $user = current_user();
    ?>
<!doctype html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($siteTitle) ?></title>
<meta name="description" content="<?= e($desc) ?>">
<?php if ($robots !== ''): ?><meta name="robots" content="<?= e($robots) ?>"><?php endif; ?>
<?php if ($canonical !== ''): ?><link rel="canonical" href="<?= e($canonical) ?>">
<?php endif; ?><meta property="og:type" content="<?= e($opt['type'] ?? 'website') ?>">
<meta property="og:site_name" content="<?= e(setting('site_name')) ?>">
<meta property="og:locale" content="ru_RU">
<meta property="og:title" content="<?= e($siteTitle) ?>">
<meta property="og:description" content="<?= e($desc) ?>">
<?php if ($canonical !== ''): ?><meta property="og:url" content="<?= e($canonical) ?>">
<?php endif; ?><meta property="og:image" content="<?= e($ogImage) ?>">
<?php if ($ogImage === abs_url('assets/og-image.jpg')): ?><meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<?php endif; ?><meta property="og:image:alt" content="<?= e($opt['image_alt'] ?? setting('site_name')) ?>">
<meta name="twitter:card" content="summary_large_image">
<?php if (setting('yandex_verification') !== ''): ?><meta name="yandex-verification" content="<?= e(setting('yandex_verification')) ?>"><?php endif; ?>
<?php if (setting('google_verification') !== ''): ?><meta name="google-site-verification" content="<?= e(setting('google_verification')) ?>"><?php endif; ?>
<link rel="icon" href="<?= url('favicon.ico') ?>" sizes="32x32">
<link rel="icon" href="<?= url('assets/favicon.svg') ?>" type="image/svg+xml">
<link rel="apple-touch-icon" href="<?= url('assets/apple-touch-icon.png') ?>">
<meta name="theme-color" content="#17171A">
<?php foreach ($jsonld as $ld): ?>
<script type="application/ld+json"><?= json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?></script>
<?php endforeach; ?>
<link rel="preload" href="<?= url('assets/fonts/golos-text.woff2') ?>" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="<?= url('assets/fonts/unbounded.woff2') ?>" as="font" type="font/woff2" crossorigin>
<?php if (!empty($opt['preload_image'])): ?><link rel="preload" as="image" href="<?= e($opt['preload_image']) ?>" fetchpriority="high">
<?php endif; ?><link rel="stylesheet" href="<?= asset('assets/style.css') ?>">
<?= accent_css() ?>
<?= metrika_code() ?>
<?= setting('head_code') ?>
</head>
<body>
<a class="skip" href="#main">Перейти к содержимому</a>
<?php if (maintenance_on()): ?><div class="maint-bar">Технический перерыв: посетители видят заглушку. Вы видите сайт, потому что вошли как администратор. <a href="<?= url('admin/index.php') ?>">Выключить в админке</a></div><?php endif; ?>
<?php if (IS_DEMO): ?><div class="demo-bar">Демо-версия для просмотра: заказы и изменения в админке не сохраняются надолго.</div><?php endif; ?>
<header class="site-header">
  <div class="topbar">
    <div class="container topbar-in">
      <span><?= e(setting('topbar_text')) ?></span>
      <?php if (min_order() > 0): ?><span>Заказ от <?= fmt_qty(min_order()) ?> шт.</span><?php endif; ?>
      <?php if (setting('email') !== ''): ?><a class="topbar-mail" href="mailto:<?= e(setting('email')) ?>"><?= icon('mail', 15) ?><?= e(setting('email')) ?></a><?php endif; ?>
      <a class="topbar-phone" href="tel:<?= e(preg_replace('~[^\d+]~', '', setting('phone'))) ?>"><?= e(setting('phone')) ?></a>
    </div>
  </div>
  <div class="container header-main">
    <button class="burger" type="button" aria-label="Меню" aria-expanded="false" data-burger><?= icon('menu') ?></button>
    <a class="brand" href="<?= url() ?>" aria-label="<?= e(setting('site_name')) ?> — на главную">
      <?php if (setting('logo_image')): ?>
        <img src="<?= e(upload_url(setting('logo_image'))) ?>" alt="<?= e(setting('site_name')) ?>" class="brand-img">
      <?php else: ?>
        <?= logo_mark() ?><?= wordmark() ?>
      <?php endif; ?>
    </a>
    <a class="btn btn-accent btn-catalog" href="<?= url('catalog') ?>"><?= icon('menu', 18) ?> Каталог</a>
    <form class="search" action="<?= url('catalog') ?>" method="get" role="search">
      <input type="search" name="q" value="<?= e($_GET['q'] ?? '') ?>" aria-label="Поиск по каталогу" placeholder="Поиск: название, размер, артикул">
      <button type="submit" aria-label="Найти"><?= icon('search', 20) ?></button>
    </form>
    <div class="header-actions">
      <a href="<?= url($user ? 'account.php' : 'login.php') ?>" class="hact"><?= icon('user') ?><span><?= $user ? 'Кабинет' : 'Войти' ?></span></a>
      <a href="<?= url('cart.php') ?>" class="hact"><?= icon('cart') ?><span>Корзина</span><?php if ($cartCount): ?><b class="badge"><?= $cartCount ?></b><?php endif; ?></a>
    </div>
  </div>
  <nav class="container mainnav" aria-label="Разделы" data-nav>
    <?php foreach ($cats as $c): ?>
      <a href="<?= url(cat_url($c)) ?>"><?= e($c['name']) ?></a>
    <?php endforeach; ?>
    <span class="nav-sep"></span>
    <?php foreach ($menuPages as $p): ?>
      <a class="muted-link" href="<?= url(page_url($p['slug'])) ?>"><?= e($p['title']) ?></a>
    <?php endforeach; ?>
    <a class="muted-link" href="<?= url('certificates') ?>">Сертификаты</a>
    <a class="muted-link" href="<?= url('contacts') ?>">Контакты</a>
  </nav>
</header>
<main id="main">
<?php foreach (flash() as $f): ?>
  <div class="container"><div class="flash flash-<?= e($f['type']) ?>" role="status"><?= e($f['msg']) ?></div></div>
<?php endforeach; ?>
<?php
}

function page_footer(): void
{
    $cats = q('SELECT id, name, slug FROM categories WHERE active = 1 ORDER BY sort, id')->fetchAll();
    $pages = q("SELECT slug, title FROM pages WHERE slug NOT IN ('privacy', 'consent', 'oferta') ORDER BY sort, id")->fetchAll();
    ?>
</main>
<footer class="site-footer">
  <div class="container footer-grid">
    <div class="footer-about">
      <span class="wordmark wordmark-light"><?= wordmark() ?></span>
      <p><?= e(setting('company_short')) ?></p>
      <p class="footer-slogan"><?= e(setting('slogan')) ?></p>
    </div>
    <nav aria-label="Каталог">
      <p class="footer-h">Каталог</p>
      <?php foreach ($cats as $c): ?><a href="<?= url(cat_url($c)) ?>"><?= e($c['name']) ?></a><?php endforeach; ?>
    </nav>
    <nav aria-label="Покупателям">
      <p class="footer-h">Покупателям</p>
      <?php foreach ($pages as $p): ?><a href="<?= url(page_url($p['slug'])) ?>"><?= e($p['title']) ?></a><?php endforeach; ?>
      <a href="<?= url('certificates') ?>">Сертификаты</a>
      <a href="<?= url('contacts') ?>">Контакты</a>
      <a href="<?= url('account.php') ?>">Личный кабинет</a>
    </nav>
    <address>
      <p class="footer-h">Контакты</p>
      <span><?= e(setting('address')) ?></span>
      <a class="footer-phone" href="tel:<?= e(preg_replace('~[^\d+]~', '', setting('phone'))) ?>"><?= e(setting('phone')) ?></a>
      <?php if (setting('email')): ?><a href="mailto:<?= e(setting('email')) ?>"><?= e(setting('email')) ?></a><?php endif; ?>
      <?php if (setting('work_hours')): ?><span><?= e(setting('work_hours')) ?></span><?php endif; ?>
      <span class="messengers">
        <?php if (setting('telegram')): ?><a class="btn btn-ghost-light" href="<?= e(setting('telegram')) ?>" target="_blank" rel="noopener">Telegram</a><?php endif; ?>
        <?php if (setting('whatsapp')): ?><a class="btn btn-ghost-light" href="<?= e(setting('whatsapp')) ?>" target="_blank" rel="noopener">WhatsApp</a><?php endif; ?>
      </span>
    </address>
  </div>
  <div class="container footer-bottom">
    <span>© <?= e(setting('site_name')) ?>, <?= date('Y') ?><?php if (setting('legal_name')): ?> · <?= e(setting('legal_name')) ?><?php endif; ?><?php if (setting('legal_inn')): ?> · ИНН <?= e(setting('legal_inn')) ?><?php endif; ?><?php if (setting('legal_ogrn')): ?> · ОГРНИП <?= e(setting('legal_ogrn')) ?><?php endif; ?></span>
    <a href="<?= url(page_url('privacy')) ?>">Политика обработки персональных данных</a>
    <a href="<?= url(page_url('consent')) ?>">Согласие на обработку персональных данных</a>
    <a href="<?= url(page_url('oferta')) ?>">Публичная оферта</a>
  </div>
</footer>
<?php if ((metrika_id() !== '' || callibri_on()) && empty($_COOKIE['lp_cookie_ok']) && empty($_SESSION['admin_id'])):
    $svc = array_filter([metrika_id() !== '' ? '«Яндекс Метрику»' . (setting('metrika_webvisor') === '1' ? ' с Вебвизором (запись действий на страницах)' : '') : '', callibri_on() ? 'сервис учёта звонков Callibri' : '']); ?>
<div class="cookie-note" data-cookie-note role="region" aria-label="Уведомление о cookie">
  <span>Сайт использует файлы cookie, <?= implode(' и ', $svc) ?>, чтобы понимать, как им пользуются и откуда приходят обращения. Продолжая пользоваться сайтом, вы соглашаетесь с этим. Подробнее — в <a href="<?= url(page_url('privacy')) ?>">политике обработки персональных данных</a>.</span>
  <button class="btn btn-accent" type="button" data-cookie-ok>Понятно</button>
</div>
<?php endif; ?>
<?= estimate_modal() ?>
<script src="<?= asset('assets/app.js') ?>"></script>
<?= callibri_code() ?>
</body>
</html>
<?php
}

/** Поле количества со степпером */
/**
 * Поле количества со стрелками. Для товара с фасовкой ($pack > 0) покупатель вводит упаковки,
 * а под полем видно, сколько это штук.
 */
function qty_input(string $name, int $value, int $step, string $id = '', int $pack = 0): string
{
    $id = $id ?: preg_replace('~[^a-z0-9_-]~i', '-', $name) . '-' . bin2hex(random_bytes(3));
    if ($pack > 0) {
        $value = max(1, $value);
        return '<div class="qty-box"><div class="stepper" data-stepper data-step="1" data-pack="' . $pack . '">'
            . '<button type="button" data-dec aria-label="Убрать упаковку">−</button>'
            . '<input type="number" id="' . e($id) . '" name="' . e($name) . '" value="' . $value . '" min="1" step="1" inputmode="numeric" aria-label="Количество упаковок по ' . fmt_qty($pack) . ' шт.">'
            . '<span class="stepper-unit">уп.</span>'
            . '<button type="button" data-inc aria-label="Добавить упаковку">+</button></div>'
            . '<span class="qty-pieces" data-pieces>= ' . fmt_qty($value * $pack) . ' шт.</span></div>';
    }
    return '<div class="qty-box"><div class="stepper" data-stepper data-step="' . $step . '">'
        . '<button type="button" data-dec aria-label="Уменьшить на ' . $step . '">−</button>'
        . '<input type="number" id="' . e($id) . '" name="' . e($name) . '" value="' . $value . '" min="' . $step . '" step="' . $step . '" inputmode="numeric" aria-label="Количество, шт.">'
        . '<span class="stepper-unit">шт.</span>'
        . '<button type="button" data-inc aria-label="Увеличить на ' . $step . '">+</button></div></div>';
}

function product_thumb(array $p, string $class = 'thumb', int $w = 80): string
{
    if (!empty($p['image'])) {
        return img_tag($p['image'], $w, trim($p['name'] . ' ' . ($p['size'] ?? '')), ['class' => $class, 'loading' => 'lazy', 'decoding' => 'async']);
    }
    return '<div class="' . $class . ' thumb-empty" aria-hidden="true">' . logo_mark(34) . '</div>';
}

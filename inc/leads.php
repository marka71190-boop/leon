<?php
declare(strict_types=1);

/* ---------- Заявки «Рассчитать смету» ---------- */

function estimate_on(): bool
{
    return setting('estimate_on') === '1';
}

function lead_statuses(): array
{
    return ['new' => 'Новая', 'work' => 'В работе', 'sent' => 'Смета отправлена', 'done' => 'Закрыта', 'spam' => 'Спам'];
}

/** Способы, которыми клиент хочет получить смету */
function lead_channels(): array
{
    return ['email' => 'На почту', 'phone' => 'Позвонить', 'whatsapp' => 'WhatsApp', 'telegram' => 'Telegram', 'max' => 'MAX'];
}

/** Файлы заявок не лежат в открытой папке uploads: их скачивает только менеджер в админке */
function lead_files_dir(int $leadId): string
{
    return DATA_DIR . '/leads/' . $leadId;
}

function lead_file_ext(): array
{
    return ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'csv', 'txt', 'rtf', 'odt', 'ods', 'jpg', 'png', 'webp', 'heic', 'dwg', 'zip', 'rar', '7z'];
}

/**
 * Кнопка, открывающая форму. $from — где нажали (видно менеджеру),
 * $prefill — текст, который сразу подставится в сообщение (например, состав корзины).
 */
function estimate_button(string $from, string $class = 'btn btn-outline', string $label = '', string $prefill = ''): string
{
    if (!estimate_on()) {
        return '';
    }
    return '<a class="' . e($class) . '" href="' . url('raschet-smety') . '" data-estimate="' . e($from) . '"'
        . ($prefill !== '' ? ' data-estimate-text="' . e($prefill) . '"' : '') . '>' . e($label !== '' ? $label : setting('estimate_button')) . '</a>';
}

/** Поля формы (общие для всплывающего окна и отдельной страницы) */
function estimate_fields(array $old = [], string $prefix = 'est'): string
{
    $v = fn(string $k) => e((string)($old[$k] ?? ''));
    $via = (string)($old['contact_via'] ?? 'email');
    $opts = '';
    foreach (lead_channels() as $k => $label) {
        $opts .= '<label class="est-chip"><input type="radio" name="contact_via" value="' . $k . '"' . ($via === $k ? ' checked' : '') . '><span>' . e($label) . '</span></label>';
    }
    $ext = implode(',', array_map(fn($x) => '.' . $x, lead_file_ext()));
    return csrf_field()
        . '<input type="hidden" name="from" value="' . $v('from') . '" data-estimate-from>'
        . '<input type="hidden" name="t" value="' . time() . '">'
        // Ловушка для спам-ботов: поле не видно людям
        . '<div class="est-hp" aria-hidden="true"><label>Сайт<input name="website" tabindex="-1" autocomplete="off"></label></div>'
        . '<div class="est-grid">'
        . '<label class="field">Имя *<input name="name" required maxlength="100" autocomplete="name" value="' . $v('name') . '" placeholder="Как к вам обращаться"></label>'
        . '<label class="field">Телефон *<input name="phone" type="tel" required maxlength="30" autocomplete="tel" value="' . $v('phone') . '" placeholder="+7"></label>'
        . '<label class="field est-wide">Эл. почта<input name="email" type="email" maxlength="120" autocomplete="email" value="' . $v('email') . '" placeholder="name@company.ru — сюда пришлём смету"></label>'
        . '</div>'
        . '<fieldset class="est-via"><legend>Куда прислать смету</legend><div class="est-chips">' . $opts . '</div></fieldset>'
        . '<label class="field">Сообщение<textarea name="message" rows="5" maxlength="5000" data-estimate-message placeholder="Список продукции и количество, объект, сроки — всё, что поможет рассчитать">' . $v('message') . '</textarea></label>'
        . '<label class="est-file"><span class="est-file-btn">' . icon('clip', 18) . ' Прикрепить файл</span>'
        . '<input type="file" name="files[]" multiple accept="' . e($ext) . '" data-estimate-files>'
        . '<span class="muted small" data-estimate-files-label>Спецификация, смета, фото — до 5 файлов, каждый до 20 МБ</span></label>'
        . '<label class="check"><input type="checkbox" name="agree_pd" value="1" required> <span>Даю <a href="' . url(page_url('consent')) . '" target="_blank">согласие на обработку персональных данных</a> в соответствии с <a href="' . url(page_url('privacy')) . '" target="_blank">политикой</a> *</span></label>';
}

/** Всплывающее окно с формой — одно на страницу, открывается любой кнопкой с data-estimate */
function estimate_modal(): string
{
    if (!estimate_on()) {
        return '';
    }
    return '<dialog class="est-modal" data-estimate-modal aria-labelledby="est-title">'
        . '<form class="est-form" method="post" action="' . url('raschet-smety') . '" enctype="multipart/form-data">'
        . '<button class="est-close" type="button" aria-label="Закрыть" data-estimate-close>' . icon('close', 22) . '</button>'
        . '<h2 id="est-title">' . e(setting('estimate_title')) . '</h2>'
        . '<p class="est-lead">' . e(setting('estimate_text')) . '</p>'
        . estimate_fields()
        . '<button class="btn btn-accent btn-lg btn-block" type="submit">Отправить запрос</button>'
        . '<p class="muted small" style="margin:0">Это ни к чему не обязывает: менеджер пришлёт расчёт, а заказ вы оформите, только если вас всё устроит.</p>'
        . '</form></dialog>';
}

/** Новая заявка: сохранить, записать согласие, уведомить менеджеров. Возвращает номер или список ошибок */
function lead_create(array $in, array $files): array
{
    $errors = [];
    $d = [
        'name' => mb_substr(trim((string)($in['name'] ?? '')), 0, 100),
        'phone' => mb_substr(trim((string)($in['phone'] ?? '')), 0, 30),
        'email' => mb_substr(trim((string)($in['email'] ?? '')), 0, 120),
        'contact_via' => array_key_exists((string)($in['contact_via'] ?? ''), lead_channels()) ? (string)$in['contact_via'] : 'email',
        'message' => mb_substr(trim((string)($in['message'] ?? '')), 0, 5000),
        'from' => mb_substr(trim((string)($in['from'] ?? '')), 0, 200),
    ];
    if ($d['name'] === '') $errors[] = 'Укажите имя.';
    if (strlen(normalize_phone($d['phone'])) < 11) $errors[] = 'Проверьте номер телефона.';
    if ($d['email'] !== '' && !filter_var($d['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Проверьте адрес эл. почты.';
    if ($d['contact_via'] === 'email' && $d['email'] === '') $errors[] = 'Укажите эл. почту — или выберите другой способ получить смету.';
    if (empty($in['agree_pd'])) $errors[] = 'Нужно согласие на обработку персональных данных.';

    // Файлы: проверяем до сохранения заявки
    $list = [];
    if (!empty($files['name']) && is_array($files['name'])) {
        foreach ($files['name'] as $i => $n) {
            if (($files['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE || $n === '') continue;
            if ($files['error'][$i] !== UPLOAD_ERR_OK) { $errors[] = 'Файл «' . $n . '» не загрузился — возможно, он больше 20 МБ.'; continue; }
            $ext = strtolower(pathinfo((string)$n, PATHINFO_EXTENSION));
            if ($ext === 'jpeg') $ext = 'jpg';
            if (!in_array($ext, lead_file_ext(), true)) { $errors[] = 'Файл «' . $n . '»: такой тип не принимается. Подойдут PDF, Word, Excel, фото, архив.'; continue; }
            if ((int)$files['size'][$i] > 20 * 1024 * 1024) { $errors[] = 'Файл «' . $n . '» больше 20 МБ.'; continue; }
            $list[] = ['tmp' => $files['tmp_name'][$i], 'name' => (string)$n, 'ext' => $ext, 'size' => (int)$files['size'][$i]];
        }
    }
    if (count($list) > 5) $errors[] = 'Можно прикрепить до 5 файлов.';
    if ($errors && $list) $errors[] = 'Файлы нужно прикрепить ещё раз.';
    if ($errors) {
        return ['errors' => $errors, 'old' => $d];
    }

    $now = date('Y-m-d H:i:s');
    q('INSERT INTO leads (created_at, updated_at, name, phone, email, contact_via, message, source, page_url, status, ip, user_agent) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)', [
        $now, $now, $d['name'], $d['phone'], $d['email'], $d['contact_via'], $d['message'], $d['from'],
        mb_substr((string)($_SERVER['HTTP_REFERER'] ?? ''), 0, 300), 'new', client_ip(), mb_substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 300),
    ]);
    $id = (int)db()->lastInsertId();

    $saved = [];
    if ($list) {
        $dir = lead_files_dir($id);
        @mkdir($dir, 0775, true);
        foreach ($list as $i => $f) {
            $stored = ($i + 1) . '-' . bin2hex(random_bytes(4)) . '.' . $f['ext'];
            if (@move_uploaded_file($f['tmp'], $dir . '/' . $stored)) {
                $saved[] = ['file' => $stored, 'name' => mb_substr(basename(str_replace('\\', '/', $f['name'])), 0, 150), 'size' => $f['size']];
            }
        }
        q('UPDATE leads SET files = ? WHERE id = ?', [json_encode($saved, JSON_UNESCAPED_UNICODE), $id]);
    }
    consent_log('estimate', ['pd'], ['contact' => $d['name'], 'email' => $d['email'], 'phone' => $d['phone']], current_user()['id'] ?? null, null, $id);

    // Уведомления: Telegram (без персональных данных по умолчанию) и почта менеджерам
    $via = lead_channels()[$d['contact_via']];
    $adminUrl = site_base_url() . '/admin/leads.php?id=' . $id;
    $hidePd = setting('tg_hide_pd') !== '0';
    tg_notify('<b>Запрос сметы № ' . $id . '</b>' . "\n\n"
        . ($hidePd ? 'Контакты — в админке по ссылке ниже.' . "\n" : tg_h($d['name']) . "\n" . tg_h($d['phone']) . ($d['email'] !== '' ? "\n" . tg_h($d['email']) : '') . "\n")
        . 'Прислать: ' . tg_h($via) . "\n"
        . ($d['from'] !== '' ? 'Откуда: ' . tg_h($d['from']) . "\n" : '')
        . (!$hidePd && $d['message'] !== '' ? "\n" . tg_h(mb_substr($d['message'], 0, 1500)) . "\n" : '')
        . ($saved ? 'Файлов: ' . count($saved) . "\n" : '')
        . "\n" . '<a href="' . tg_h($adminUrl) . '">Открыть в админке</a>');
    $body = "Запрос сметы № $id от " . date('d.m.Y H:i') . "\n\n"
        . "Имя: {$d['name']}\nТелефон: {$d['phone']}\nЭл. почта: " . ($d['email'] ?: '—') . "\nКуда прислать смету: $via\n"
        . ($d['from'] !== '' ? "Откуда: {$d['from']}\n" : '')
        . "\nСообщение:\n" . ($d['message'] ?: '—') . "\n"
        . ($saved ? "\nФайлы (скачать в админке): " . implode(', ', array_column($saved, 'name')) . "\n" : '')
        . "\n$adminUrl";
    foreach (array_filter(array_map('trim', explode(',', setting('manager_email')))) as $to) {
        send_mail($to, 'Запрос сметы № ' . $id . ' — ' . $d['name'], $body);
    }
    if ($d['email'] !== '') {
        send_mail($d['email'], 'Мы получили ваш запрос на расчёт — ' . setting('site_name'),
            "Здравствуйте, {$d['name']}!\n\n" . setting('estimate_done') . "\n\nНомер запроса: $id\n"
            . ($d['message'] !== '' ? "\nВаше сообщение:\n{$d['message']}\n" : '')
            . "\n" . setting('site_name') . "\n" . setting('phone') . "\n" . setting('email'));
    }
    return ['id' => $id];
}

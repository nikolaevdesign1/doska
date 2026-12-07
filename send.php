<?php
/*
 * Приём заявок с форм сайта и отправка письма владельцу.
 * Лежит на хостинге рег.ру (там работает PHP). Формы обоих сайтов (doskaagency.ru и doska.agency)
 * отправляют сюда запрос. Секретов в файле нет.
 */
// Письмо уходит прямо в почту владельца: адрес hello@doskaagency.ru этот хостинг мог считать своим и не пересылать дальше.
const ПОЛУЧАТЕЛЬ = 'nikolaev.design1@gmail.com';
const ОТПРАВИТЕЛЬ = 'hello@doskaagency.ru';
const МАКС_ФАЙЛ = 5 * 1024 * 1024;
const ЛИМИТ_ЗАЯВОК = 5;       // с одного адреса
const ОКНО_ЛИМИТА = 600;      // за 10 минут
const РАЗРЕШЕНО = ['https://doskaagency.ru', 'https://www.doskaagency.ru', 'https://doska.agency', 'https://www.doska.agency'];
const РАСШИРЕНИЯ = ['pdf', 'png', 'jpg', 'jpeg', 'webp', 'gif', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'zip', 'txt', 'fig'];

mb_internal_encoding('UTF-8');
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if (in_array($origin, РАЗРЕШЕНО, true)) {
    header('Access-Control-Allow-Origin: ' . $origin);
    header('Vary: Origin');
}
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    header('Access-Control-Allow-Methods: POST, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type');
    http_response_code(204);
    exit;
}

function ответ(bool $ok, string $ошибка = '', int $код = 200): void {
    http_response_code($код);
    echo json_encode($ok ? ['ok' => true] : ['ok' => false, 'error' => $ошибка], JSON_UNESCAPED_UNICODE);
    exit;
}
function поле(string $имя, int $макс): string {
    $v = isset($_POST[$имя]) && is_string($_POST[$имя]) ? $_POST[$имя] : '';
    $v = str_replace("\0", '', $v);
    return trim(mb_substr($v, 0, $макс));
}

// Отправка напрямую на почтовый сервер получателя (в обход почты хостинга). Возвращает [успех, протокол].
function письмо_напрямую(string $кому, string $от, string $тема, string $заголовки, string $тело, bool $пробная = false): array {
    $лог = [];
    $домен = substr(strrchr($кому, '@'), 1);
    $серверы = [];
    if (@getmxrr($домен, $mx, $вес)) { array_multisort($вес, $mx); $серверы = $mx; }
    if (!$серверы) $серверы = [$домен];
    foreach (array_slice($серверы, 0, 3) as $хост) {
        $лог[] = "MX $хост";
        $с = @stream_socket_client("tcp://$хост:25", $ен, $ес, 12);
        if (!$с) { $лог[] = "нет соединения: $ес"; continue; }
        stream_set_timeout($с, 15);
        $чтение = function () use ($с, &$лог) {
            $o = '';
            while (($l = fgets($с, 1024)) !== false) { $o .= $l; if (strlen($l) < 4 || $l[3] === ' ') break; }
            $лог[] = '< ' . trim($o);
            return $o;
        };
        $слать = function (string $к) use ($с, &$лог, $чтение) { $лог[] = '> ' . (strpos($к, 'DATA') === 0 ? 'DATA' : $к); fwrite($с, $к . "\r\n"); return $чтение(); };
        $ok = function (string $о, string $ждем) { return strpos($о, $ждем) === 0; };
        $чтение();
        $имяХоста = 'doskaagency.ru';
        $о = $слать("EHLO $имяХоста");
        if (stripos($о, 'STARTTLS') !== false) {
            $слать('STARTTLS');
            if (@stream_socket_enable_crypto($с, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) { $лог[] = 'TLS включен'; $слать("EHLO $имяХоста"); }
            else $лог[] = 'TLS не удалось';
        }
        $о = $слать("MAIL FROM:<$от>");
        if (!$ok($о, '250')) { fclose($с); continue; }
        $о = $слать("RCPT TO:<$кому>");
        if (!$ok($о, '250')) { $слать('QUIT'); fclose($с); continue; }
        if ($пробная) { $слать('RSET'); $слать('QUIT'); fclose($с); return [true, $лог]; }
        $о = $слать('DATA');
        if (!$ok($о, '354')) { fclose($с); continue; }
        $письмо = 'Date: ' . date('r') . "\r\nMessage-ID: <" . bin2hex(random_bytes(8)) . "@doskaagency.ru>\r\nTo: $кому\r\nSubject: $тема\r\n" . $заголовки . "\r\n\r\n" . $тело;
        $письмо = preg_replace('/^\./m', '..', str_replace("\r\n", "\n", $письмо));
        $письмо = str_replace("\n", "\r\n", $письмо);
        fwrite($с, $письмо . "\r\n.\r\n");
        $о = $чтение();
        $слать('QUIT'); fclose($с);
        if ($ok($о, '250')) return [true, $лог];
    }
    return [false, $лог];
}

function одна_строка(string $s): string {
    return trim(preg_replace('/[\r\n]+/', ' ', $s));
}


// временная диагностика (убрать после настройки)
if (isset($_GET['diag']) && hash_equals('dg-c6dc448c44d62b99', (string)$_GET['diag'])) {
    $порты = [];
    foreach ([['smtp.gmail.com', 587], ['smtp.gmail.com', 465], ['localhost', 25], ['localhost', 587]] as [$х, $п]) {
        $с = @stream_socket_client("tcp://$х:$п", $ен, $ес, 6);
        $порты["$х:$п"] = $с ? 'открыт' : "закрыт ($ес)";
        if ($с) { stream_set_timeout($с, 4); $порты["$х:$п"] .= ' ' . trim((string)fgets($с, 200)); fclose($с); }
    }
    $имя = gethostname();
    echo json_encode([
        'host' => $имя, 'ip' => @gethostbyname($имя),
        'dmarc' => @dns_get_record('_dmarc.doskaagency.ru', DNS_TXT),
        'spf_reg' => @dns_get_record('_spf.hosting.reg.ru', DNS_TXT),
        'порты' => $порты,
        'sendmail_from' => ini_get('sendmail_from'),
    ], JSON_UNESCAPED_UNICODE);
    exit;
}
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') ответ(false, 'Метод не поддерживается', 405);
if ($origin !== '' && !in_array($origin, РАЗРЕШЕНО, true)) ответ(false, 'Запрещено', 403);

// ловушка для ботов: настоящий человек это поле не видит и не заполняет
if (поле('website', 200) !== '') ответ(true);

$имя = одна_строка(поле('имя', 100));
$связь = одна_строка(поле('связь', 200));
$тема = одна_строка(поле('тема', 100));
$услуга = одна_строка(поле('услуга', 100));
$бюджет = одна_строка(поле('бюджет', 100));
$тариф = одна_строка(поле('тариф', 200));
$задача = поле('задача', 5000);
$источник = одна_строка(поле('источник', 60));
$страница = одна_строка(поле('страница', 300));

if ($имя === '' || $связь === '') ответ(false, 'Заполните имя и способ связи', 422);

// не чаще нескольких заявок с одного адреса
$ip = $_SERVER['REMOTE_ADDR'] ?? '0';
$файлЛимита = sys_get_temp_dir() . '/doska_form_' . md5($ip);
$метки = [];
if (is_file($файлЛимита)) {
    $метки = array_filter(array_map('intval', explode(',', (string)@file_get_contents($файлЛимита))), function ($t) {
        return $t > time() - ОКНО_ЛИМИТА;
    });
}
if (count($метки) >= ЛИМИТ_ЗАЯВОК) ответ(false, 'Слишком много заявок, попробуйте позже', 429);
$метки[] = time();
@file_put_contents($файлЛимита, implode(',', $метки));

// вложение
$вложение = null;
if (!empty($_FILES['файл']) && is_array($_FILES['файл']) && ($_FILES['файл']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
    $ф = $_FILES['файл'];
    if ($ф['error'] !== UPLOAD_ERR_OK || $ф['size'] > МАКС_ФАЙЛ) ответ(false, 'Файл слишком большой (до 5 МБ)', 422);
    $расш = strtolower(pathinfo($ф['name'], PATHINFO_EXTENSION));
    if (!in_array($расш, РАСШИРЕНИЯ, true)) ответ(false, 'Этот тип файла не принимаем', 422);
    $вложение = ['имя' => preg_replace('/[^\p{L}\p{N}._-]+/u', '_', basename($ф['name'])), 'данные' => file_get_contents($ф['tmp_name'])];
}

$строки = [
    'Новая заявка с сайта',
    '',
    'Имя: ' . $имя,
    'Связь: ' . $связь,
];
if ($тема !== '') $строки[] = 'Тема: ' . $тема;
if ($услуга !== '') $строки[] = 'Услуга: ' . $услуга;
if ($бюджет !== '') $строки[] = 'Бюджет: ' . $бюджет;
if ($тариф !== '') $строки[] = 'Тариф: ' . $тариф;
if ($задача !== '') { $строки[] = ''; $строки[] = 'Задача:'; $строки[] = $задача; }
$строки[] = '';
$строки[] = 'Форма: ' . ($источник !== '' ? $источник : 'не указана');
if ($страница !== '') $строки[] = 'Страница: ' . $страница;
$строки[] = 'Время: ' . date('d.m.Y H:i:s') . ' (сервер)';
$текст = implode("\n", $строки);

$тема_письма = 'Заявка с сайта: ' . ($тема !== '' ? $тема : 'без темы') . ' – ' . $имя;
$заголовки = [
    'From: =?UTF-8?B?' . base64_encode('Сайт ДОСКА') . '?= <' . ОТПРАВИТЕЛЬ . '>',
    'MIME-Version: 1.0',
];
// ответ из почты сразу пойдет клиенту, если он указал адрес
if (filter_var($связь, FILTER_VALIDATE_EMAIL)) $заголовки[] = 'Reply-To: ' . $связь;

if ($вложение) {
    $г = 'doska' . md5(uniqid('', true));
    $заголовки[] = 'Content-Type: multipart/mixed; boundary="' . $г . '"';
    $тело = '--' . $г . "\r\n"
        . "Content-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
        . chunk_split(base64_encode($текст)) . "\r\n"
        . '--' . $г . "\r\n"
        . 'Content-Type: application/octet-stream; name="=?UTF-8?B?' . base64_encode($вложение['имя']) . "?=\"\r\n"
        . "Content-Transfer-Encoding: base64\r\n"
        . 'Content-Disposition: attachment; filename="=?UTF-8?B?' . base64_encode($вложение['имя']) . "?=\"\r\n\r\n"
        . chunk_split(base64_encode($вложение['данные'])) . "\r\n"
        . '--' . $г . '--';
} else {
    $заголовки[] = 'Content-Type: text/plain; charset=UTF-8';
    $заголовки[] = 'Content-Transfer-Encoding: base64';
    $тело = chunk_split(base64_encode($текст));
}

$тема_кодированная = '=?UTF-8?B?' . base64_encode($тема_письма) . '?=';
[$отправлено] = письмо_напрямую(ПОЛУЧАТЕЛЬ, ОТПРАВИТЕЛЬ, $тема_кодированная, implode("\r\n", $заголовки), $тело);
if (!$отправлено) $отправлено = @mail(ПОЛУЧАТЕЛЬ, $тема_кодированная, $тело, implode("\r\n", $заголовки), '-f' . ОТПРАВИТЕЛЬ);
if (!$отправлено) $отправлено = @mail(ПОЛУЧАТЕЛЬ, $тема_кодированная, $тело, implode("\r\n", $заголовки));

if (!$отправлено) ответ(false, 'Не удалось отправить письмо', 500);
ответ(true);

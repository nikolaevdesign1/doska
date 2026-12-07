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

function одна_строка(string $s): string {
    return trim(preg_replace('/[\r\n]+/', ' ', $s));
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
$отправлено = @mail(ПОЛУЧАТЕЛЬ, $тема_кодированная, $тело, implode("\r\n", $заголовки), '-f' . ОТПРАВИТЕЛЬ);
if (!$отправлено) $отправлено = @mail(ПОЛУЧАТЕЛЬ, $тема_кодированная, $тело, implode("\r\n", $заголовки));

if (!$отправлено) ответ(false, 'Не удалось отправить письмо', 500);
ответ(true);

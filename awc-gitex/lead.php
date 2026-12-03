<?php
// PHP 7.4+. Store personal data outside the public web root.
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
function respond($code, $ok, $message)
{
    http_response_code($code);
    echo json_encode(['ok' => $ok, 'message' => $message]);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') respond(405, false, 'POST required.');
if ((int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 20000) respond(413, false, 'Request too large.');
function field($key, $max)
{
    $v = $_POST[$key] ?? '';
    if (!is_string($v)) respond(400, false, 'Invalid input.');
    $v = trim($v);
    if (strlen($v) > $max) respond(400, false, 'A field is too long.');
    return $v;
}
function configValue($key)
{
    $value = getenv($key);
    if ($value !== false && trim($value) !== '') return trim($value);
    static $config = null;
    if ($config === null) {
        $path = dirname(__DIR__) . DIRECTORY_SEPARATOR . '.env';
        $config = is_file($path) ? parse_ini_file($path, false, INI_SCANNER_RAW) : [];
        if ($config === false) {
            error_log('Unable to parse project-root .env configuration.');
            $config = [];
        }
    }
    return isset($config[$key]) && is_string($config[$key]) ? trim($config[$key]) : '';
}
function emailHtml($record)
{
    $escape = function ($value) {
        return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    };
    $message = $record['message'] !== '' ? $record['message'] : 'Not provided';
    $received = gmdate('D, d M Y H:i \U\T\C', strtotime($record['received_at']));
    $fields = [
        'Name' => $record['name'],
        'Email' => $record['email'],
        'Phone' => $record['phone'] !== '' ? $record['phone'] : 'Not provided',
        'Area of interest' => $record['interest'],
        'Message' => nl2br($escape($message), false),
        'Consent' => 'Yes',
        'Received' => $received,
        'Reference' => $record['id'],
    ];
    $rows = '';
    foreach ($fields as $label => $value) {
        $displayValue = $label === 'Message' ? $value : $escape($value);
        $rows .= '<tr><th align="left" style="padding:12px 14px;border-bottom:1px solid #e8ebf2;color:#64708a;font-size:13px;font-weight:600;vertical-align:top;width:145px;">' . $escape($label) . '</th><td style="padding:12px 14px;border-bottom:1px solid #e8ebf2;color:#18233b;font-size:14px;line-height:1.6;overflow-wrap:anywhere;">' . $displayValue . '</td></tr>';
    }
    return '<!doctype html><html><body style="margin:0;padding:24px;background:#f3f5f9;font-family:Arial,Helvetica,sans-serif;color:#18233b;"><div style="max-width:680px;margin:0 auto;background:#ffffff;border:1px solid #e5e9f1;border-radius:12px;overflow:hidden;"><div style="padding:24px 28px;background:#080e21;color:#ffffff;"><div style="font-size:12px;letter-spacing:1.5px;color:#c9a96e;font-weight:700;">AWC SOFTWARE · GITEX 2026</div><h1 style="margin:10px 0 0;font-size:22px;line-height:1.3;">New website enquiry</h1></div><div style="padding:24px 28px;"><p style="margin:0 0 18px;color:#47536b;font-size:14px;line-height:1.6;">A visitor submitted the meeting enquiry form. Their details are below.</p><table role="presentation" cellpadding="0" cellspacing="0" style="width:100%;border:1px solid #e8ebf2;border-collapse:collapse;">' . $rows . '</table><p style="margin:20px 0 0;color:#778198;font-size:12px;line-height:1.5;">This notification was generated automatically by the AWC GITEX 2026 website.</p></div></div></body></html>';
}
function sendLeadNotification($record)
{
    $host = configValue('SMTP_HOST');
    $port = filter_var(configValue('SMTP_PORT'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 65535]]);
    $username = configValue('SMTP_USERNAME');
    $password = configValue('SMTP_PASSWORD');
    $recipient = configValue('LEAD_NOTIFICATION_TO') ?: $username;
    $from = configValue('SMTP_FROM') ?: $username;
    if (!$recipient || !$host || !$port || !$username || !$password || !filter_var($recipient, FILTER_VALIDATE_EMAIL) || !filter_var($from, FILTER_VALIDATE_EMAIL)) {
        error_log('Lead email notification not sent: recipient or SMTP configuration is incomplete.');
        return false;
    }
    $autoload = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR . 'autoload.php';
    if (!is_file($autoload)) {
        error_log('Lead email notification not sent: Composer autoloader is missing.');
        return false;
    }
    require_once $autoload;
    try {
        $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = $host;
        $mail->SMTPAuth = true;
        $mail->Username = $username;
        $mail->Password = $password;
        $mail->Port = $port;
        $mail->SMTPSecure = $port === 465
            ? \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS
            : \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $mail->CharSet = 'UTF-8';
        $mail->Timeout = 10;
        $mail->setFrom($from, 'AWC Software Website');
        $mail->addAddress($recipient);
        $mail->addReplyTo($record['email'], preg_replace('/[\r\n]+/', ' ', $record['name']));
        $mail->Subject = 'New AWC GITEX 2026 enquiry';
        $mail->isHTML(true);
        $mail->Body = emailHtml($record);
        $mail->AltBody = "New AWC GITEX 2026 Lead enquiry\n\n"
            . "Name: {$record['name']}\n"
            . "Email: {$record['email']}\n"
            . 'Phone: ' . ($record['phone'] !== '' ? $record['phone'] : 'Not provided') . "\n"
            . "Area of interest: {$record['interest']}\n"
            . 'Message: ' . ($record['message'] !== '' ? $record['message'] : 'Not provided') . "\n"
            . 'Consent: Yes' . "\n"
            . "Received: {$record['received_at']}\n"
            . "Reference: {$record['id']}";
        $mail->send();
        return true;
    } catch (\PHPMailer\PHPMailer\Exception $error) {
        error_log('Lead email notification failed: ' . $error->getMessage());
        return false;
    }
}
if (field('website', 200) !== '') respond(400, false, 'Invalid submission.');
$name = field('name', 120);
$email = field('email', 180);
$phone = field('phone', 40);
$interest = field('interest', 100);
$message = field('message', 2000);
$consent = field('consent', 10);
$allowed = ['Enterprise Applications', 'Cloud & Digital Transformation', 'AI & Intelligent Automation', 'Data Analytics & Business Intelligence', 'Digital Engineering', 'Managed IT Services', 'Other'];
if (!$name || !filter_var($email, FILTER_VALIDATE_EMAIL) || !in_array($interest, $allowed, true) || $consent !== 'yes') respond(422, false, 'Please complete the required fields and consent.');
$dir = getenv('AWC_LEAD_DIR') ?: dirname(rtrim($_SERVER['DOCUMENT_ROOT'], '/\\')) . DIRECTORY_SEPARATOR . 'awc-private-leads';
if (!is_dir($dir) && !@mkdir($dir, 0700, true)) respond(500, false, 'Unable to save enquiry. Please contact us by email.');
$root = realpath($_SERVER['DOCUMENT_ROOT']);
$real = realpath($dir);
if (!$root || !$real || $real === $root || strpos($real, $root . DIRECTORY_SEPARATOR) === 0) respond(500, false, 'Lead storage configuration error.');
$record = ['id' => bin2hex(random_bytes(12)), 'received_at' => gmdate('c'), 'name' => $name, 'email' => $email, 'phone' => $phone, 'interest' => $interest, 'message' => $message, 'consent' => true, 'source' => 'GITEX 2026'];
$file = $real . DIRECTORY_SEPARATOR . 'leads.jsonl';
$line = json_encode($record, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) . PHP_EOL;
if (@file_put_contents($file, $line, FILE_APPEND | LOCK_EX) === false) respond(500, false, 'Unable to save enquiry. Please contact us by email.');
@chmod($file, 0600);
$notified = sendLeadNotification($record);
$response = $notified
    ? 'Thank you! Your enquiry has been received and our team notified.'
    : 'Your enquiry was received and saved, but email notification could not be sent yet.';
respond(200, true, $response);

<?php
// Order e-mail notifications. NEVER throws: a mail problem must not break checkout or a status update.
// Config (environment variables, all optional):
//   MAIL_HOST, MAIL_PORT (587), MAIL_USER, MAIL_PASS, MAIL_SECURE (tls|ssl), MAIL_FROM, MAIL_FROM_NAME
// With MAIL_HOST + PHPMailer installed (composer require phpmailer/phpmailer) it sends via SMTP,
// otherwise it tries PHP mail(). Every attempt is also written to storage/mail.log (good for demos).

function mail_log(string $status, string $to, string $subject, string $body, string $detail = ''): void {
    $dir = __DIR__ . '/../storage';
    if (!is_dir($dir)) @mkdir($dir, 0750, true);
    if (!is_file($dir . '/.htaccess')) @file_put_contents($dir . '/.htaccess', "Require all denied\n");
    $entry = '[' . date('Y-m-d H:i:s') . "] $status" . ($detail !== '' ? " ($detail)" : '') . "\nTo: $to\nSubject: $subject\n\n$body\n"
           . str_repeat('-', 60) . "\n";
    @file_put_contents($dir . '/mail.log', $entry, FILE_APPEND | LOCK_EX);
}

function send_mail(string $to, string $subject, string $body): array {
    $from     = getenv('MAIL_FROM') ?: 'no-reply@sarawakcrafts.test';
    $fromName = getenv('MAIL_FROM_NAME') ?: 'Sarawak Crafts';
    $host     = getenv('MAIL_HOST');
    $autoload = __DIR__ . '/../vendor/autoload.php';
    if ($host && is_file($autoload)) require_once $autoload;

    try {
        if ($host && class_exists('\PHPMailer\PHPMailer\PHPMailer')) {
            $m = new \PHPMailer\PHPMailer\PHPMailer(true);
            $m->isSMTP();
            $m->Host       = $host;
            $m->Port       = (int)(getenv('MAIL_PORT') ?: 587);
            $m->SMTPAuth   = true;
            $m->Username   = (string)getenv('MAIL_USER');
            $m->Password   = (string)getenv('MAIL_PASS');
            $m->SMTPSecure = getenv('MAIL_SECURE') === 'ssl'
                ? \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS
                : \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
            $m->CharSet    = 'UTF-8';
            $m->setFrom($from, $fromName);
            $m->addAddress($to);
            $m->Subject = $subject;
            $m->Body    = $body;
            $m->send();
            return [true, 'smtp'];
        }
        $headers = "From: $fromName <$from>\r\nContent-Type: text/plain; charset=UTF-8\r\nMIME-Version: 1.0";
        return @mail($to, $subject, $body, $headers) ? [true, 'mail()'] : [false, 'mail() is not configured on this server'];
    } catch (Throwable $e) {
        return [false, $e->getMessage()];
    }
}


function order_email_notify(mysqli $conn, int $orderId, string $event, ?string $oldStatus = null): void {
    try {
        $st = $conn->prepare('SELECT o.order_number, o.order_status, o.delivery_address, o.total_amount, o.created_at,
                                     u.full_name, u.email, p.payment_method, p.payment_status
                              FROM orders o JOIN users u ON u.user_id = o.user_id
                              LEFT JOIN payments p ON p.order_id = o.order_id WHERE o.order_id = ?');
        $st->bind_param('i', $orderId); $st->execute();
        $o = $st->get_result()->fetch_assoc(); $st->close();
        if (!$o || !filter_var($o['email'], FILTER_VALIDATE_EMAIL)) return;

        $st = $conn->prepare('SELECT product_name_snapshot, unit_price, quantity, line_total FROM order_items WHERE order_id = ?');
        $st->bind_param('i', $orderId); $st->execute();
        $items = $st->get_result()->fetch_all(MYSQLI_ASSOC); $st->close();

        $lines = '';
        foreach ($items as $i)
            $lines .= sprintf("  - %s x %d @ RM %s = RM %s\n", $i['product_name_snapshot'], $i['quantity'],
                              number_format((float)$i['unit_price'], 2), number_format((float)$i['line_total'], 2));

        if ($event === 'placed') {
            $subject = "Order {$o['order_number']} received";
            $intro   = "Thank you for your order. We have received it and it is now {$o['order_status']}.";
        } else {
            $subject = "Order {$o['order_number']} is now {$o['order_status']}";
            $intro   = "The status of your order changed from " . ($oldStatus ?? 'previous status') . " to {$o['order_status']}.";
        }
        $body = "Hi {$o['full_name']},\n\n$intro\n\n"
              . "Order number: {$o['order_number']}\nPlaced on: {$o['created_at']}\n\nItems:\n$lines\n"
              . "Total: RM " . number_format((float)$o['total_amount'], 2) . "\n"
              . "Payment: " . ($o['payment_method'] ?? '-') . " (" . ($o['payment_status'] ?? '-') . ")\n"
              . "Delivery address: {$o['delivery_address']}\n\n"
              . "Thank you for supporting Sarawak crafts.\nThis is a demo store (course project).\n";

        [$ok, $detail] = send_mail($o['email'], $subject, $body);
        mail_log($ok ? 'SENT' : 'NOT SENT', $o['email'], $subject, $body, $detail);
    } catch (Throwable $e) {
        error_log('Order e-mail failed: ' . $e->getMessage());
    }
}

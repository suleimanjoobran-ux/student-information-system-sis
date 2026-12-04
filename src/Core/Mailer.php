<?php
declare(strict_types=1);

namespace App\Core;

final class Mailer
{
    /** MAIL_DRIVER=log writes to storage/logs/mail.log (development); MAIL_DRIVER=mail uses PHP mail(). */
    public static function send(string $to, string $subject, string $body): void
    {
        $to = str_replace(["\r", "\n"], '', $to);
        $subject = str_replace(["\r", "\n"], ' ', $subject);
        if ((Env::get('MAIL_DRIVER', 'log')) === 'mail') {
            $from = str_replace(["\r", "\n"], '', Env::get('MAIL_FROM', 'no-reply@example.edu') ?? '');
            @mail($to, '=?UTF-8?B?' . base64_encode($subject) . '?=', $body, "From: $from\r\nContent-Type: text/plain; charset=UTF-8");
            return;
        }
        @file_put_contents(ROOT . '/storage/logs/mail.log', "[" . now() . "] To: $to | $subject\n$body\n---\n", FILE_APPEND);
    }
}

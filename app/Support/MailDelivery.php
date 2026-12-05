<?php

namespace App\Support;

use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

final class MailDelivery
{
    public static function ensureConfigured(): void
    {
        $mailer = config('mail.default');
        // Allow the isolated test transport only during automated tests.
        if (app()->environment('testing') && $mailer === 'array') {
            return;
        }
        if ($mailer !== 'smtp') {
            throw new RuntimeException('mail_not_configured');
        }
        $smtp = config('mail.mailers.smtp');
        $host = strtolower((string) ($smtp['host'] ?? ''));
        if ($host === 'smtp.gmail.com') {
            $user = trim((string) ($smtp['username'] ?? ''));
            $password = preg_replace('/\s+/', '', (string) ($smtp['password'] ?? ''));
            $from = (string) config('mail.from.address');
            if (!filter_var($user, FILTER_VALIDATE_EMAIL) || $user === 'diachi@gmail.com'
                || !preg_match('/^[a-zA-Z0-9]{16}$/', $password) || strcasecmp($from, $user) !== 0) {
                throw new RuntimeException('mail_not_configured');
            }
        }
        if (!filter_var(config('mail.from.address'), FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('mail_not_configured');
        }
    }

    public static function failureMessage(Throwable $e): string
    {
        if ($e->getMessage() === 'mail_not_configured') {
            return 'Chưa cấu hình máy chủ gửi email. Vui lòng kiểm tra cấu hình SMTP.';
        }
        $message = $e->getMessage();
        if (preg_match('/535|534|authentication|authenticate/i', $message)) {
            return 'Máy chủ email từ chối xác thực. Hãy kiểm tra tài khoản gửi và mật khẩu ứng dụng.';
        }
        if (preg_match('/timed out|connection|network|socket|getaddrinfo/i', $message)) {
            return 'Không kết nối được máy chủ gửi email. Hãy kiểm tra mạng và cổng SMTP.';
        }
        return 'Không thể gửi email lúc này. Vui lòng thử lại hoặc kiểm tra cấu hình gửi thư.';
    }

    public static function logFailure(Throwable $e): void
    {
        // Do not log credentials, SMTP transcripts or recipient addresses.
        Log::warning('Gửi email thất bại', ['type' => get_class($e), 'reason' => self::failureMessage($e)]);
    }
}

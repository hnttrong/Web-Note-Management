<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('mail:check {email?}', function () {
    $recipient = $this->argument('email') ?: $this->ask('Nhập email nhận thư thử');
    if (!filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
        $this->error('Địa chỉ email không hợp lệ.');
        return 1;
    }
    try {
        \App\Support\MailDelivery::ensureConfigured();
        \Illuminate\Support\Facades\Mail::raw('Đây là thư kiểm tra cấu hình gửi email của Ghi chú.', function ($message) use ($recipient) {
            $message->to($recipient)->subject('Ghi chú - Kiểm tra gửi email');
        });
        $this->info('Máy chủ SMTP đã chấp nhận thư. Hãy kiểm tra hộp thư và thư rác (hoặc Mailpit nếu dùng Mailpit).');
        return 0;
    } catch (\Throwable $e) {
        \App\Support\MailDelivery::logFailure($e);
        $this->error(\App\Support\MailDelivery::failureMessage($e));
        return 1;
    }
})->purpose('Kiểm tra gửi email SMTP thực tế');

Artisan::command('mail:setup', function () {
    $path = app()->environmentFilePath();
    if (!is_file($path) || !is_writable($path)) {
        $this->error('Không tìm thấy file .env có thể ghi. Hãy tạo file .env trước.');
        return 1;
    }
    $sender = trim((string) $this->ask('Địa chỉ Gmail dùng để gửi thư (có thể là Gmail riêng của nhóm)'));
    if (!filter_var($sender, FILTER_VALIDATE_EMAIL) || !preg_match('/^[a-zA-Z0-9._+\-]+@gmail\.com$/i', $sender)) {
        $this->error('Vui lòng nhập địa chỉ Gmail hợp lệ.');
        return 1;
    }
    $password = preg_replace('/\s+/', '', (string) $this->secret('Mật khẩu ứng dụng Google (16 ký tự, không hiển thị)'));
    if (!preg_match('/^[a-zA-Z0-9]{16}$/', $password)) {
        $this->error('Mật khẩu ứng dụng phải gồm 16 ký tự.');
        return 1;
    }
    $contents = file_get_contents($path);
    if ($contents === false) {
        $this->error('Không đọc được file .env.');
        return 1;
    }
    $values = [
        'MAIL_MAILER' => 'smtp', 'MAIL_SCHEME' => 'smtp', 'MAIL_HOST' => 'smtp.gmail.com',
        'MAIL_PORT' => '587', 'MAIL_USERNAME' => $sender, 'MAIL_PASSWORD' => '"'.$password.'"',
        'MAIL_FROM_ADDRESS' => $sender, 'MAIL_FROM_NAME' => '"Ghi chú"', 'MAIL_URL' => 'null',
    ];
    foreach ($values as $key => $value) {
        $pattern = '/^\h*'.preg_quote($key, '/').'\h*=.*$/m';
        $line = $key.'='.$value;
        if (preg_match($pattern, $contents)) {
            $contents = preg_replace_callback($pattern, fn () => $line, $contents);
        } else {
            $contents = rtrim($contents).PHP_EOL.$line.PHP_EOL;
        }
    }
    if (file_put_contents($path, $contents, LOCK_EX) === false) {
        $this->error('Không ghi được file .env.');
        return 1;
    }
    $this->call('config:clear');
    $this->info('Đã lưu cấu hình SMTP. Chạy php artisan mail:check để gửi thư thử.');
    return 0;
})->purpose('Cấu hình Gmail SMTP bằng câu hỏi tương tác');

Artisan::command('views:check', function () {
    $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('views')));
    $count = 0;
    $failed = 0;
    foreach ($iterator as $file) {
        if (!$file->isFile() || !str_ends_with($file->getFilename(), '.blade.php')) continue;
        $temp = tempnam(sys_get_temp_dir(), 'blade');
        try {
            $compiled = app('blade.compiler')->compileString(file_get_contents($file->getPathname()));
            file_put_contents($temp, $compiled);
            $process = new \Symfony\Component\Process\Process([PHP_BINARY, '-l', $temp]);
            $process->run();
            $count++;
            if (!$process->isSuccessful()) {
                $failed++;
                $this->error($file->getPathname().': '.$process->getErrorOutput().$process->getOutput());
            }
        } catch (\Throwable $e) {
            $failed++;
            $this->error($file->getPathname().': '.$e->getMessage());
        } finally {
            if ($temp && is_file($temp)) unlink($temp);
        }
    }
    $this->info("Đã kiểm tra $count giao diện Blade; số lỗi: $failed.");
    return $failed ? 1 : 0;
})->purpose('Biên dịch Blade và kiểm tra cú pháp PHP của toàn bộ giao diện dự án');


Artisan::command('realtime:setup', function () {
    $url = trim((string) $this->ask('Địa chỉ WebSocket WSS (VD: wss://ws.stillnote.id.vn/ws)'));
    $parts = parse_url($url);
    if (!is_array($parts) || !isset($parts['host']) || !in_array($parts['scheme'] ?? '', ['ws','wss'], true)
        || preg_match('/[\s"\\\\#]/', $url) || isset($parts['user']) || isset($parts['pass'])
        || (($parts['scheme'] ?? '') === 'ws' && !in_array($parts['host'], ['localhost','127.0.0.1'], true))) {
        $this->warn('Địa chỉ không hợp lệ. Website HTTPS cần WSS.'); return 1;
    }
    $path = app()->environmentFilePath();
    $contents = is_file($path) ? file_get_contents($path) : false;
    if ($contents === false || !is_writable($path)) { $this->warn('Không thể ghi .env.'); return 1; }
    $secret = (string) config('services.realtime.secret');
    if (strlen($secret) < 32 || !preg_match('/^[a-zA-Z0-9_-]+$/', $secret)) $secret = bin2hex(random_bytes(32));
    $origin = rtrim((string) config('app.url'), '/');
    if (!filter_var($origin, FILTER_VALIDATE_URL) || preg_match('/[\s"\\\\#]/', $origin)) { $this->warn('APP_URL không hợp lệ.'); return 1; }
    foreach (['REALTIME_URL'=>$url,'REALTIME_SECRET'=>$secret,'REALTIME_ORIGIN'=>$origin] as $key=>$value) {
        $line = $key.'="'.$value.'"';
        $pattern = '/^\h*'.preg_quote($key, '/').'\h*=.*$/m';
        $contents = preg_match($pattern,$contents) ? preg_replace_callback($pattern,fn()=>$line,$contents) : rtrim($contents).PHP_EOL.$line.PHP_EOL;
    }
    if (file_put_contents($path,$contents,LOCK_EX) === false) { $this->warn('Không thể ghi .env.'); return 1; }
    $this->call('config:clear');
    $this->info('Đã lưu cấu hình WebSocket. Không thay đổi SMTP hoặc database.');
    $this->info('Nếu chạy Node trên dịch vụ khác, sao chép riêng REALTIME_SECRET vào WS_SECRET và APP_URL vào WS_ORIGIN tại dịch vụ đó.');
    return 0;
})->purpose('Cấu hình địa chỉ WSS và khóa xác thực');

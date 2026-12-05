<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OTPNotification extends Notification
{
    use Queueable;

    protected $otp;

    public function __construct($otp)
    {
        $this->otp = $otp;
    }

    public function via($notifiable): array
    {
        return ['mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Mã xác nhận đặt lại mật khẩu')
            ->line('Mã xác nhận đặt lại mật khẩu của bạn là: ' . $this->otp)
            ->line('Mã chỉ có hiệu lực trong thời gian giới hạn.')
            ->line('Cảm ơn bạn đã sử dụng ứng dụng!');
    }
}

<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OtpCodeNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly string $context,
        private readonly string $otp,
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $subject = $this->context === 'onboarding'
            ? 'Kode OTP Aktivasi Akun Gudang PH'
            : 'Kode OTP Login Gudang PH';

        return (new MailMessage)
            ->subject($subject)
            ->greeting('Halo!')
            ->line($this->context === 'onboarding'
                ? 'Berikut kode OTP untuk aktivasi akun Gudang PH Anda.'
                : 'Berikut kode OTP untuk login ke akun Gudang PH Anda.')
            ->line('Kode OTP: ' . $this->otp)
            ->line('Kode ini berlaku selama 10 menit.')
            ->salutation('Terima kasih, Gudang PH');
    }
}

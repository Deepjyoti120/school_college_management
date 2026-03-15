<?php

namespace App\Notifications\Auth;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class LoginOtpNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly string $otp,
        public readonly int $expiresInMinutes,
    ) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->mailer(config('mail.otp_mailer'))
            ->subject('Your '.config('app.name').' login OTP')
            ->greeting('Hello!')
            ->line('Use the following one-time password to sign in to your account.')
            ->line('OTP: '.$this->otp)
            ->line('This code will expire in '.$this->expiresInMinutes.' minutes.')
            ->line('If you did not request this code, you can safely ignore this email.');
    }
}

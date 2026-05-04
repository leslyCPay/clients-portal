<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;

class LoginOtpNotification extends Notification
{
    public function __construct(public string $otp) {}

    public function via($notifiable): array
    {
        return ['mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Your Login Verification Code')
            ->line('Use the code below to complete your sign in. It expires in 10 minutes.')
            ->line("**{$this->otp}**")
            ->line('If you did not attempt to log in, ignore this email.');
    }
}

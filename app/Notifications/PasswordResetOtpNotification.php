<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;

class PasswordResetOtpNotification extends Notification
{
    public $otp;

    public function __construct($otp)
    {
        $this->otp = $otp;
    }

    public function via($notifiable)
    {
        return ['mail'];
    }

    public function toMail($notifiable)
    {
        return (new MailMessage)
            ->subject('Your Password Reset OTP - ' . config('app.name'))
            ->greeting('Hello ' . $notifiable->name . '!')
            ->line('You requested to reset your password for your Solar radian account.')
            ->line('Your OTP code is: **' . $this->otp . '**')
            ->line('This OTP will expire in 10 minutes.')
            ->line('If you did not request a password reset, please ignore this email.')
            ->salutation('Best Regards, Solar Radian Team');
    }
}
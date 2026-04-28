<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail as VerifyEmailBase;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;

class VerifyEmailNotification extends VerifyEmailBase implements ShouldQueue
{
    use Queueable;

    public function toMail($notifiable): MailMessage
    {
        $url = $this->verificationUrl($notifiable);

        return (new MailMessage)
            ->subject('Verify your CourseForge email')
            ->greeting("Hi {$notifiable->name},")
            ->line('Click the button below to verify your email and unlock your CourseForge account.')
            ->action('Verify email', $url)
            ->line("If you didn't sign up for CourseForge, you can ignore this email.");
    }
}

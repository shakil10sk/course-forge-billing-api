<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword as ResetPasswordBase;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;

class ResetPasswordNotification extends ResetPasswordBase implements ShouldQueue
{
    use Queueable;

    public function toMail($notifiable): MailMessage
    {
        // Frontend SPA owns the reset UI — we just hand it the token + email.
        $base = rtrim(config('app.frontend_url', config('app.url')), '/');
        $query = http_build_query([
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ]);
        $url = "{$base}/reset-password?{$query}";

        return (new MailMessage)
            ->subject('Reset your CourseForge password')
            ->greeting("Hi {$notifiable->name},")
            ->line('We got a request to reset your password. Use the button below to set a new one.')
            ->action('Reset password', $url)
            ->line('This link expires in 60 minutes.')
            ->line("If you didn't request a password reset, you can ignore this email — your password is still safe.");
    }
}

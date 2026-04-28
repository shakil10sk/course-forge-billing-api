<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TrialEndedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public User $user, public bool $converted) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->converted
            ? 'Your CourseForge trial just ended — welcome to the paid plan'
            : 'Your CourseForge trial has ended');
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.trial-ended',
            with: ['user' => $this->user, 'converted' => $this->converted],
        );
    }
}

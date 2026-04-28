<?php

namespace App\Mail;

use App\Models\Plan;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PlanChangedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public User $user,
        public Plan $previous,
        public Plan $current,
        public bool $isUpgrade,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->isUpgrade
            ? "You're now on the {$this->current->name} plan"
            : "Plan change confirmed — {$this->current->name}");
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.plan-changed',
            with: [
                'user' => $this->user,
                'previous' => $this->previous,
                'current' => $this->current,
                'isUpgrade' => $this->isUpgrade,
            ],
        );
    }
}

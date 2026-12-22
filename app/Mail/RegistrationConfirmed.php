<?php

namespace App\Mail;

use App\Models\Event;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

// "implements ShouldQueue" means this email is never sent while the user waits.
// Mail::send() puts it in the jobs table instead, and `php artisan queue:work` sends it later.
class RegistrationConfirmed extends Mailable implements ShouldQueue
{
    // SerializesModels stores only the ids of $user and $event in the queue,
    // and loads fresh copies from the database when the email is sent.
    use Queueable, SerializesModels;

    // Public properties are available in the email view as $user and $event.
    public function __construct(
        public User $user,
        public Event $event,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'You are registered: '.$this->event->title,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.registration-confirmed',
        );
    }
}

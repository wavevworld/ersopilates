<?php

namespace App\Mail;

use App\Filament\Resources\SessionRequests\SessionRequestResource;
use App\Models\SessionRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\Attributes\DeleteWhenMissingModels;
use Illuminate\Queue\SerializesModels;

// The request may be deleted as spam or pruned before the queue sends this; then there is nothing to send.
#[DeleteWhenMissingModels]
class NewSessionRequest extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public SessionRequest $sessionRequest) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: [new Address($this->sessionRequest->email, $this->sessionRequest->name)],
            subject: 'New session request from '.$this->sessionRequest->name,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.new-session-request',
            text: 'mail.new-session-request-text',
            with: [
                'adminUrl' => SessionRequestResource::getUrl('index'),
            ],
        );
    }
}

<?php

namespace App\Mail;

use App\Models\SchoolInvitation;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class SchoolInvitationMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(public SchoolInvitation $invitation, public string $token) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Undangan bergabung di '.($this->invitation->school?->name ?? 'sekolah'),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.school-invitation',
            with: [
                'schoolName' => $this->invitation->school?->name ?? 'Sekolah',
                'inviterName' => $this->invitation->inviter?->name,
                'roleLabel' => $this->invitation->role->label(),
                'url' => route('invitations.show', ['token' => $this->token]),
                'expiresAt' => $this->invitation->expires_at,
            ],
        );
    }
}

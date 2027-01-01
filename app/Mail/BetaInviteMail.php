<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;

class BetaInviteMail extends Mailable implements ShouldQueue, ShouldBeEncrypted
{
    use Concerns\TracksDelivery, Queueable;

    public function __construct(public string $recipientName, public string $senderName)
    {
        $this->initializeDelivery();
        $this->onQueue('email');
    }

    public function build()
    {
        $details = ['portalUrl' => config('services.provider.portal_url')];

        return $this->subject($this->recipientName.', will you test Cozy Health?')
            ->replyTo('team@cozyhealth.org', 'Cozy Health Team')
            ->view('emails.beta-invite', $details)
            ->text('emails.beta-invite-text', $details);
    }
}

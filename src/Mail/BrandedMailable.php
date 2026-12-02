<?php

namespace Axcore\CoreSaas\Mail;

use Axcore\CoreSaas\Models\Organization;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/**
 * Base Mailable for anything sent "from" an organization (waiver copies, invoices, payment-due
 * reminders). Extend this, set $subjectLine and $bodyHtml in the constructor, and the shared
 * branded layout (org name/logo + Axcore footer) takes care of the rest.
 */
abstract class BrandedMailable extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public Organization $organization,
        public string $subjectLine,
        public string $bodyHtml,
    ) {
    }

    public function build(): static
    {
        return $this->subject($this->subjectLine)
            ->view('core-saas::mail.layout')
            ->with([
                'organization' => $this->organization,
                'content' => $this->bodyHtml,
            ]);
    }
}

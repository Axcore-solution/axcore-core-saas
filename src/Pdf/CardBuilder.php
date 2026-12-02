<?php

namespace Axcore\CoreSaas\Pdf;

use Axcore\CoreSaas\Models\Organization;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as PdfInstance;

/**
 * Branded ID/membership card PDF: the org's own logo, the member's name, a "lost card"
 * instruction line, and a small Axcore footer. Sized for a standard CR80 card (85.6mm x 54mm).
 */
class CardBuilder
{
    public function build(Organization $organization, array $data): PdfInstance
    {
        return Pdf::loadView('core-saas::pdf.card', [
            'organization' => $organization,
            'holderName' => $data['holder_name'],
            'memberSince' => $data['member_since'],
            'extraLines' => $data['extra_lines'] ?? [],
            'lostCardInstructions' => $data['lost_card_instructions']
                ?? 'If found, please return to '.$organization->name.($organization->phone ? ' ('.$organization->phone.')' : '').'.',
            'footer' => config('core-saas.branding.footer'),
        ])->setPaper([0, 0, 242.6, 153.0]); // points, ~CR80 landscape
    }
}

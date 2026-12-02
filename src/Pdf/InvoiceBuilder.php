<?php

namespace Axcore\CoreSaas\Pdf;

use Axcore\CoreSaas\Models\Organization;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as PdfInstance;

/**
 * Branded invoice PDF, pulling the org's own name/address/currency from Organization settings.
 * Product apps call this with their own line items; the Blade template and branding are shared.
 */
class InvoiceBuilder
{
    public function build(Organization $organization, array $data): PdfInstance
    {
        return Pdf::loadView('core-saas::pdf.invoice', [
            'organization' => $organization,
            'invoiceNumber' => $data['invoice_number'],
            'issuedOn' => $data['issued_on'],
            'billedTo' => $data['billed_to'],
            'lines' => $data['lines'], // [['description' => ..., 'amount' => 12.50], ...]
            'total' => collect($data['lines'])->sum('amount'),
            'footer' => config('core-saas.branding.footer'),
        ]);
    }
}

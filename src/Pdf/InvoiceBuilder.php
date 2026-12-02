<?php

namespace Axcore\CoreSaas\Pdf;

use Axcore\CoreSaas\Models\Organization;
use Axcore\CoreSaas\Support\Pdf;
use Barryvdh\DomPDF\PDF as PdfInstance;

/**
 * Branded invoice. $data: invoice_number, issued_on, billed_to, billed_to_lines[],
 * lines[] (description, amount), status ('Paid' | 'Due'), notes.
 */
class InvoiceBuilder
{
    public function build(Organization $organization, array $data): PdfInstance
    {
        return Pdf::make('core-saas::pdf.invoice', Pdf::brandData($organization) + [
            'invoiceNumber' => $data['invoice_number'],
            'issuedOn' => $data['issued_on'],
            'billedTo' => $data['billed_to'],
            'billedToLines' => array_values(array_filter($data['billed_to_lines'] ?? [])),
            'lines' => $data['lines'],
            'total' => (float) collect($data['lines'])->sum('amount'),
            'status' => $data['status'] ?? 'Paid',
            'notes' => $data['notes'] ?? null,
        ]);
    }
}

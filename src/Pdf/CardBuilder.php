<?php

namespace Axcore\CoreSaas\Pdf;

use Axcore\CoreSaas\Cards\CardBackground;
use Axcore\CoreSaas\Models\Organization;
use Axcore\CoreSaas\Support\Color;
use Axcore\CoreSaas\Support\Pdf;
use Axcore\CoreSaas\Support\QrCode;
use Barryvdh\DomPDF\PDF as PdfInstance;

/**
 * Branded ID card (CR80, 85.6 x 54 mm), front and back. The same view data drives the PDF and the
 * in-browser print view, so both always look identical.
 *
 * $data keys: holder_name, code, subtitle, valid_label, valid_value, since, qr_url,
 *             card_title, lost_card_instructions, terms
 */
class CardBuilder
{
    public const DEFAULT_ACCENT = '#1fc8bc';

    public function viewData(Organization $organization, array $data): array
    {
        $primary = $organization->brandColor();
        $accent = $primary === Organization::DEFAULT_BRAND
            ? self::DEFAULT_ACCENT
            : (Color::isLight($primary) ? $primary : Color::mix($primary, '#ffffff', 0.5));

        $name = trim((string) ($data['holder_name'] ?? ''));
        $length = mb_strlen($name);

        $contact = array_values(array_filter([
            $organization->address,
            implode('  ·  ', array_filter([$organization->phone, $organization->billing_email])),
        ]));

        return [
            'org' => $organization,
            'logo' => $organization->logoDataUri(),
            'logoBox' => Pdf::fit($organization->logoFile(), 26, 8.2),
            'primary' => $primary,
            'accent' => $accent,
            'frontBg' => Pdf::dataUri(CardBackground::front($primary, $accent)),
            'backBg' => Pdf::dataUri(CardBackground::back($primary, $accent)),
            'qr' => ! empty($data['qr_url']) ? QrCode::png($data['qr_url']) : null,
            'nameSize' => $length <= 18 ? 12.5 : ($length <= 26 ? 10.5 : 9),
            'contact' => $contact,
            'card' => array_merge([
                'holder_name' => $name,
                'code' => '',
                'subtitle' => '',
                'valid_label' => __('core-saas::card.valid_label'),
                'valid_value' => '',
                'since' => '',
                'card_title' => __('core-saas::card.card_title'),
                'id_label' => __('core-saas::card.id_label'),
                'holder_label' => __('core-saas::card.holder_label'),
                'since_label' => __('core-saas::card.since_label'),
                'lost_card_instructions' => __('core-saas::card.lost_card', ['org' => $organization->name]),
                'terms' => __('core-saas::card.terms', ['org' => $organization->name]),
            ], array_filter($data, fn ($v) => $v !== null && $v !== '')),
            'powered' => __('core-saas::pdf.powered_by', ['brand' => 'Axcore Solutions · axcore.org']),
        ];
    }

    public function build(Organization $organization, array $data): PdfInstance
    {
        return Pdf::make('core-saas::pdf.card', $this->viewData($organization, $data), [0, 0, 242.65, 153.0]);
    }
}

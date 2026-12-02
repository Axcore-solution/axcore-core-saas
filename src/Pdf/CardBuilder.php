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

        $contact = array_values(array_filter([$organization->address, $organization->phone, $organization->billing_email]));

        return [
            'org' => $organization,
            'logo' => $organization->logoDataUri(),
            'logoBox' => $this->logoBox($organization->logoFile(), 26, 8.2),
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
                'valid_label' => 'Member since',
                'valid_value' => '',
                'since' => '',
                'card_title' => 'Membership Card',
                'lost_card_instructions' => 'If found, please return to '.$organization->name.'.',
                'terms' => 'This card is personal and non-transferable. It remains the property of '
                    .$organization->name.' and must be shown on every visit. Please report a lost card right away.',
            ], array_filter($data, fn ($v) => $v !== null && $v !== '')),
            'powered' => 'Powered by Axcore Solutions · axcore.org',
        ];
    }

    public function build(Organization $organization, array $data): PdfInstance
    {
        return Pdf::make('core-saas::pdf.card', $this->viewData($organization, $data), [0, 0, 242.65, 153.0]);
    }

    /** Fits the logo inside a box (mm) keeping its aspect ratio, so dompdf never has to guess. */
    private function logoBox(?string $file, float $maxW, float $maxH): array
    {
        $size = $file ? @getimagesize($file) : false;

        if (! $size || ! $size[0] || ! $size[1]) {
            return ['w' => $maxW, 'h' => $maxH];
        }

        $scale = min($maxW / $size[0], $maxH / $size[1]);

        return ['w' => round($size[0] * $scale, 2), 'h' => round($size[1] * $scale, 2)];
    }
}

<?php

namespace Axcore\CoreSaas\Support;

use Axcore\CoreSaas\Models\Organization;
use Barryvdh\DomPDF\Facade\Pdf as DomPdfFacade;
use Barryvdh\DomPDF\PDF as PdfInstance;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\File;

/**
 * One place that configures dompdf for every branded document (cards, invoices, waivers, reports):
 * bundled Poppins fonts, font subsetting for small files, no remote fetching (images are always
 * embedded as data URIs, which also keeps private files like signatures off the public web).
 */
final class Pdf
{
    public static function fontDir(): string
    {
        return str_replace('\\', '/', realpath(__DIR__.'/../../resources/fonts'));
    }

    public static function make(string $view, array $data = [], array|string $paper = 'a4', string $orientation = 'portrait'): PdfInstance
    {
        File::ensureDirectoryExists(storage_path('fonts'));

        return DomPdfFacade::loadView($view, $data + ['fontDir' => self::fontDir()])
            ->setPaper($paper, $orientation)
            ->setOption([
                'isRemoteEnabled' => false,
                'isFontSubsettingEnabled' => true,
                'defaultFont' => 'Poppins',
            ]);
    }

    /**
     * Renders with "Page X of Y" stamped bottom-right on every page and returns a ready response.
     */
    public static function respond(PdfInstance $pdf, string $filename, bool $download = false, bool $pageNumbers = true): Response
    {
        $dompdf = $pdf->getDomPDF();
        $dompdf->render();

        if ($pageNumbers) {
            $canvas = $dompdf->getCanvas();
            $metrics = $dompdf->getFontMetrics();
            $font = $metrics->getFont('Poppins') ?? $metrics->getFont('helvetica');
            $size = 7;
            $width = $metrics->getTextWidth(__('core-saas::pdf.page_of', ['current' => '00', 'total' => '00']), $font, $size);
            $canvas->page_text($canvas->get_width() - 45.35 - $width, $canvas->get_height() - 44, __('core-saas::pdf.page_of', ['current' => '{PAGE_NUM}', 'total' => '{PAGE_COUNT}']), $font, $size, [0.45, 0.47, 0.55]);
        }

        return new Response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => ($download ? 'attachment' : 'inline').'; filename="'.$filename.'"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    /** Shared branding variables every document template expects. */
    public static function brandData(Organization $org, float $logoW = 46, float $logoH = 15): array
    {
        $primary = $org->brandColor();

        return [
            'org' => $org,
            'logo' => $org->logoDataUri(),
            'logoBox' => self::fit($org->logoFile(), $logoW, $logoH),
            'primary' => $primary,
            'accent' => $primary === Organization::DEFAULT_BRAND ? '#1fc8bc' : Color::mix($primary, '#ffffff', 0.45),
            'tint' => Color::mix($primary, '#ffffff', 0.9),
            'productName' => ucfirst((string) config('core-saas.product', 'Axcore')),
            'money' => fn (float $amount) => self::money($amount, $org->currency ?: 'USD'),
        ];
    }

    /** Fits an image inside a box (in mm) keeping its aspect ratio, so dompdf never has to guess sizes. */
    public static function fit(?string $file, float $maxW, float $maxH): array
    {
        $size = $file ? @getimagesize($file) : false;

        if (! $size || ! $size[0] || ! $size[1]) {
            return ['w' => $maxW, 'h' => $maxH];
        }

        $scale = min($maxW / $size[0], $maxH / $size[1]);

        return ['w' => round($size[0] * $scale, 2), 'h' => round($size[1] * $scale, 2)];
    }

    public static function money(float $amount, string $currency = 'USD'): string
    {
        return Currencies::format($amount, $currency, null, true);
    }

    /** Date (optionally with time) in the app locale: en_US "Jun 27, 2026", en_GB "27 Jun 2026", de "27.06.2026"... */
    public static function date(mixed $value, bool $withTime = false): string
    {
        return \Illuminate\Support\Carbon::parse($value)
            ->locale(Locales::base())
            ->translatedFormat(__($withTime ? 'core-saas::pdf.datetime_format' : 'core-saas::pdf.date_format'));
    }

    public static function dataUri(?string $absolutePath): ?string
    {
        if (! $absolutePath || ! is_file($absolutePath)) {
            return null;
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($absolutePath) ?: 'image/png';

        return 'data:'.$mime.';base64,'.base64_encode(file_get_contents($absolutePath));
    }
}

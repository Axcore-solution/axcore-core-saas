<?php

namespace Axcore\CoreSaas\Support;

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
                'dpi' => 144,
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
            $width = $metrics->getTextWidth('Page 00 of 00', $font, $size);
            $canvas->page_text($canvas->get_width() - 34 - $width, $canvas->get_height() - 26, 'Page {PAGE_NUM} of {PAGE_COUNT}', $font, $size, [0.45, 0.47, 0.55]);
        }

        return new Response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => ($download ? 'attachment' : 'inline').'; filename="'.$filename.'"',
            'Cache-Control' => 'private, no-store',
        ]);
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

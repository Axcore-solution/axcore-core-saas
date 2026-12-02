<?php

namespace Axcore\CoreSaas\Export;

use Axcore\CoreSaas\Models\Organization;
use Axcore\CoreSaas\Support\Pdf;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * One report definition, three outputs: CSV (spreadsheets), branded PDF, and a print-ready page.
 *
 * $sections: [['title' => ?string, 'columns' => [key => ['label' => .., 'align' => 'left|right|center']],
 *              'rows' => [[key => scalar | ['display' => .., 'raw' => ..]]], 'empty' => ?string]]
 * $meta:     ['subtitle' => ?string, 'summary' => [['label' => .., 'value' => ..]]]
 */
final class Report
{
    public function __construct(
        private Organization $organization,
        private string $title,
        private array $sections,
        private array $meta = [],
        private string $orientation = 'portrait',
    ) {
    }

    public function respond(string $format, string $basename): Response
    {
        $file = Str::slug($basename).'-'.now()->format('Y-m-d');

        return match ($format) {
            'csv' => $this->csv($file.'.csv'),
            'pdf' => Pdf::respond(Pdf::make('core-saas::pdf.report', $this->viewData(true), 'a4', $this->orientation), $file.'.pdf', download: true),
            default => response()->view('core-saas::exports.print', $this->viewData(false)),
        };
    }

    private function csv(string $filename): StreamedResponse
    {
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            $multi = count($this->sections) > 1;

            if ($multi) {
                $this->row($out, [$this->title.' - '.$this->organization->name]);
                if (! empty($this->meta['subtitle'])) {
                    $this->row($out, [$this->meta['subtitle']]);
                }
                $this->row($out, []);
            }

            foreach ($this->sections as $section) {
                if ($multi && ! empty($section['title'])) {
                    $this->row($out, [$section['title']]);
                }
                $this->row($out, array_map(fn ($c) => $c['label'], $section['columns']));
                foreach ($section['rows'] as $row) {
                    $this->row($out, array_map(fn ($key) => self::raw($row[$key] ?? ''), array_keys($section['columns'])));
                }
                if ($multi) {
                    $this->row($out, []);
                }
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }

    private function row($out, array $fields): void
    {
        fputcsv($out, $fields, ',', '"', '');
    }

    /** Raw value for spreadsheets, guarded against formula injection (=, +, -, @ at the start). */
    private static function raw(mixed $cell): string
    {
        $value = (string) (is_array($cell) ? ($cell['raw'] ?? $cell['display'] ?? '') : $cell);

        if ($value !== '' && ! is_numeric($value) && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }

    private function viewData(bool $forPdf): array
    {
        $brand = Pdf::brandData($this->organization, 46, 14);

        if (! $forPdf) {
            $brand['logo'] = $this->organization->logoUrl();
        }

        return $brand + [
            'title' => $this->title,
            'subtitle' => $this->meta['subtitle'] ?? null,
            'summary' => $this->meta['summary'] ?? [],
            'sections' => $this->sections,
            'generatedAt' => now(),
            'orientation' => $this->orientation,
            'display' => fn ($cell) => (string) (is_array($cell) ? ($cell['display'] ?? $cell['raw'] ?? '') : $cell),
        ];
    }
}

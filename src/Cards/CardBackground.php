<?php

namespace Axcore\CoreSaas\Cards;

use Axcore\CoreSaas\Support\Color;
use GdImage;
use Illuminate\Support\Facades\Storage;

/**
 * Renders the artwork behind ID cards (front and back) in the organization's brand colour.
 * CR80 size at 300 dpi, drawn at 2x and downsampled for smooth edges, cached on the public
 * disk so it is generated once per colour.
 */
final class CardBackground
{
    private const VERSION = 4;
    private const W = 1012;
    private const H = 638;
    private const SS = 2;

    public static function front(string $primary, string $accent): string
    {
        return self::cached('front', $primary, $accent, function (GdImage $im, int $w, int $h) use ($primary, $accent) {
            $left = Color::mix($primary, '#05070f', 0.80);
            $right = Color::mix($primary, '#05070f', 0.56);
            for ($x = 0; $x < $w; $x++) {
                imageline($im, $x, 0, $x, $h, self::color($im, Color::mix($left, $right, $x / ($w - 1))));
            }

            // soft light from the top-left corner
            for ($i = 10; $i >= 1; $i--) {
                $r = (int) ($h * 0.16 * $i);
                imagefilledellipse($im, (int) ($w * 0.10), (int) ($h * 0.02), $r * 2, $r * 2, self::color($im, '#ffffff', 0.016));
            }

            // darken the lower edge a little for depth
            for ($y = (int) ($h * 0.55); $y < $h; $y++) {
                $t = ($y - $h * 0.55) / ($h * 0.45);
                imageline($im, 0, $y, $w, $y, self::color($im, '#000000', 0.22 * $t * $t));
            }

            imagefilledpolygon($im, self::pts([0.56, 0, 1, 0, 1, 1, 0.38, 1], $w, $h), self::color($im, $primary, 0.42));

            // octagon outlines echoing the mark
            imagesetthickness($im, 12);
            imagepolygon($im, self::octagon($w * 0.885, $h * 0.50, $h * 0.66), self::color($im, Color::mix($primary, '#ffffff', 0.45), 0.26));
            imagesetthickness($im, 6);
            imagepolygon($im, self::octagon($w * 0.885, $h * 0.50, $h * 0.44), self::color($im, Color::mix($primary, '#ffffff', 0.45), 0.14));
            imagesetthickness($im, 1);

            imagefilledpolygon($im, self::pts([0.665, 0, 0.705, 0, 0.525, 1, 0.485, 1], $w, $h), self::color($im, $accent, 0.62));
            imagefilledpolygon($im, self::pts([0.725, 0, 0.738, 0, 0.558, 1, 0.545, 1], $w, $h), self::color($im, $accent, 0.34));

            $dot = self::color($im, '#ffffff', 0.075);
            for ($x = 44; $x < $w * 0.47; $x += 38) {
                for ($y = 44; $y < $h - 30; $y += 38) {
                    imagefilledellipse($im, $x, $y, 5, 5, $dot);
                }
            }

            imagefilledrectangle($im, 0, $h - 12, $w, $h, self::color($im, $accent, 0.95));
        });
    }

    public static function back(string $primary, string $accent): string
    {
        return self::cached('back', $primary, $accent, function (GdImage $im, int $w, int $h) use ($primary, $accent) {
            imagefilledrectangle($im, 0, 0, $w, $h, self::color($im, '#f6f7fb'));

            imagesetthickness($im, 2);
            $tint = self::color($im, Color::mix($primary, '#ffffff', 0.93));
            for ($d = -$h; $d < $w; $d += 30) {
                imageline($im, $d, $h, $d + $h, 0, $tint);
            }

            imagesetthickness($im, 8);
            imagepolygon($im, self::octagon($w * 0.92, $h * 0.86, $h * 0.34), self::color($im, $primary, 0.07));
            imagesetthickness($im, 1);

            $band = (int) ($h * 0.205);
            $dark = Color::mix($primary, '#05070f', 0.45);
            for ($x = 0; $x < $w; $x++) {
                imageline($im, $x, 0, $x, $band, self::color($im, Color::mix($dark, $primary, $x / ($w - 1))));
            }
            imagefilledpolygon($im, self::pts([0.70, 0, 0.74, 0, 0.70, 0.205, 0.66, 0.205], $w, $h), self::color($im, $accent, 0.55));
            imagefilledrectangle($im, 0, $band, $w, $band + 8, self::color($im, $accent));
            imagefilledrectangle($im, 0, $h - 8, $w, $h, self::color($im, $primary, 0.9));
        });
    }

    private static function cached(string $side, string $primary, string $accent, callable $draw): string
    {
        $path = 'cards/'.$side.'-'.substr(md5($primary.$accent.self::VERSION), 0, 12).'.png';
        $disk = Storage::disk('public');

        if (! $disk->exists($path)) {
            $w = self::W * self::SS;
            $h = self::H * self::SS;
            $im = imagecreatetruecolor($w, $h);
            imagealphablending($im, true);
            $draw($im, $w, $h);

            $out = imagecreatetruecolor(self::W, self::H);
            imagecopyresampled($out, $im, 0, 0, 0, 0, self::W, self::H, $w, $h);

            ob_start();
            imagepng($out, null, 6);
            $disk->put($path, ob_get_clean());
            imagedestroy($im);
            imagedestroy($out);
        }

        return $disk->path($path);
    }

    private static function color(GdImage $im, string $hex, float $opacity = 1.0): int
    {
        [$r, $g, $b] = Color::rgb($hex);

        return imagecolorallocatealpha($im, $r, $g, $b, 127 - (int) round(max(0, min(1, $opacity)) * 127));
    }

    /** @param float[] $fractions x,y pairs as fractions of width/height */
    private static function pts(array $fractions, int $w, int $h): array
    {
        $points = [];
        foreach ($fractions as $i => $f) {
            $points[] = (int) round($f * ($i % 2 === 0 ? $w : $h));
        }

        return $points;
    }

    private static function octagon(float $cx, float $cy, float $r): array
    {
        $points = [];
        for ($k = 0; $k < 8; $k++) {
            $a = deg2rad(22.5 + 45 * $k);
            $points[] = (int) round($cx + $r * cos($a));
            $points[] = (int) round($cy + $r * sin($a));
        }

        return $points;
    }
}

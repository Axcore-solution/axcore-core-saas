<?php

namespace Axcore\CoreSaas\Support;

use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QROutputInterface;
use chillerlan\QRCode\QRCode as Generator;
use chillerlan\QRCode\QROptions;

final class QrCode
{
    /** PNG data URI, high resolution so it prints sharply on cards and in PDFs. */
    public static function png(string $data, int $scale = 12): string
    {
        return (new Generator(new QROptions([
            'outputType' => QROutputInterface::GDIMAGE_PNG,
            'eccLevel' => EccLevel::M,
            'scale' => $scale,
            'quietzoneSize' => 1,
            'outputBase64' => true,
        ])))->render($data);
    }
}

<?php

namespace App\Services;

use App\Models\Setting;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

/**
 * Works out which QR image the deposit pages show for the USDT (BEP-20) wallet.
 *
 * An image the admin uploaded (under uploads/payment-qr/) wins. Otherwise the QR is
 * generated from the saved wallet address, so it always matches the address on the page.
 */
class PaymentQrService
{
    public const UPLOAD_DIR = 'uploads/payment-qr/';

    /** The image src (URL or data URI) to show for the USDT QR. */
    public function bep20QrSrc(?string $address = null, ?string $path = null): string
    {
        $address ??= (string) Setting::getValue('bep20_address', '0x0000000000000000000000000000000000000000');
        $path ??= (string) Setting::getValue('bep20_qr_path', '');

        if ($this->isUploadedFile($path)) {
            return asset($path);
        }

        return $this->svgDataUri($address);
    }

    /** Whether the saved path is an admin upload that still exists on disk. */
    public function isUploadedFile(?string $path): bool
    {
        return $path !== null
            && str_starts_with($path, self::UPLOAD_DIR)
            && ! str_contains($path, '..')
            && is_file(public_path($path));
    }

    /** A QR code for the given text, as an SVG data URI usable in an <img src>. */
    public function svgDataUri(string $text, int $size = 300): string
    {
        $writer = new Writer(new ImageRenderer(new RendererStyle($size, 2), new SvgImageBackEnd()));

        return 'data:image/svg+xml;base64,'.base64_encode($writer->writeString(trim($text)));
    }
}

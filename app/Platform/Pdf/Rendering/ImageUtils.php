<?php

namespace App\Platform\Pdf\Rendering;

use Illuminate\Support\Facades\File;

class ImageUtils
{
    /**
     * Convert local path to a data-URI safe for DomPDF and browser previews.
     */
    public static function toBase64Src(?string $path): ?string
    {
        if ($path === null || ! File::exists($path)) {
            return null;
        }

        $mime = File::mimeType($path);
        $content = File::get($path);

        if ($content === false || $content === '') {
            return null;
        }

        return sprintf('data:%s;base64,%s', $mime, base64_encode($content));
    }
}

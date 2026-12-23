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

    /**
     * Resolve a company logo for a PDF or preview.
     *
     * Local files are embedded as data URIs so both DomPDF and browser
     * previews work without a web request. Remote and data URLs pass through.
     */
    public static function logoSrc(?string $path): ?string
    {
        if ($path === null || $path === '') {
            return null;
        }

        if (str_starts_with($path, 'data:') || preg_match('#^(https?:)?//#i', $path) === 1) {
            return $path;
        }

        return self::toBase64Src($path);
    }
}

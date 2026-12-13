<?php

declare(strict_types=1);

namespace App\Services;

use Closure;
use finfo;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

final readonly class ImageUploadValidator implements ValidationRule
{
    public const int MAX_BYTES = 5 * 1024 * 1024;

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile || ! $value->isValid() || $value->getSize() < 12 || $value->getSize() > self::MAX_BYTES) {
            $fail('Please upload a valid image no larger than 5 MiB.');

            return;
        }

        $mime = match (strtolower($value->getClientOriginalExtension())) {
            'jpeg', 'jpg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
            default => null,
        };

        $path = $value->getPathname();
        if ($mime === null || (new finfo(FILEINFO_MIME_TYPE))->file($path) !== $mime || $value->getClientMimeType() !== $mime) {
            $fail('Upload a JPEG, PNG or WebP image with the matching file extension.');

            return;
        }

        $header = @getimagesize($path);
        if (! $header || $header['mime'] !== $mime || $header[0] < 1 || $header[1] < 1) {
            $fail('The image is damaged or unreadable.');
        }
    }
}

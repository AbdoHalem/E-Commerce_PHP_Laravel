<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Http\UploadedFile;

interface ImageStorageService
{
    public function upload(UploadedFile $file): string;

    public function delete(string $url): void;
}

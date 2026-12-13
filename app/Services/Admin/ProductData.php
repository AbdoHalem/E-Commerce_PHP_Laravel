<?php

declare(strict_types=1);

namespace App\Services\Admin;

use Illuminate\Http\UploadedFile;

final readonly class ProductData
{
    public function __construct(
        public array $attributes,
        public ?UploadedFile $image,
        public ?int $version,
    ) {}
}

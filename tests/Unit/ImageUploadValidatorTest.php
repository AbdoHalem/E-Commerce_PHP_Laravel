<?php

declare(strict_types=1);

use App\Services\ImageUploadValidator;
use Illuminate\Http\UploadedFile;

function validProductImage(UploadedFile $file): bool
{
    $valid = true;
    (new ImageUploadValidator)->validate('image', $file, function (string $message) use (&$valid): void {
        $valid = false;
    });

    return $valid;
}

it('accepts images with corresponding extension and content', function (string $extension): void {
    $file = UploadedFile::fake()->image('item.'.strtolower($extension));
    $upload = new UploadedFile($file->getPathname(), 'item.'.$extension, $file->getMimeType(), null, true);
    expect(validProductImage($upload))->toBeTrue();
})->with(['jpg', 'jpeg', 'JPG', 'png', 'webp']);

it('rejects invalid files', function (string $name, string $contents): void {
    expect(validProductImage(UploadedFile::fake()->createWithContent($name, $contents)))->toBeFalse();
})->with([
    ['empty.png', ''], ['short.jpg', 'a'], ['item.jpg', 'This is not a JPEG file.'],
    ['item.svg', '<svg height="1"/>'], ['item.pdf', '%PDF-1.4 123456789'], ['item', 'unknown file format'],
]);

it('rejects mismatched client MIME, wrong extension and GIF', function (): void {
    $png = UploadedFile::fake()->image('item.png');
    expect(validProductImage(new UploadedFile($png->getPathname(), 'test.png', 'image/jpeg', null, true)))->toBeFalse()
        ->and(validProductImage(new UploadedFile($png->getPathname(), 'test.jpg', 'image/jpeg', null, true)))->toBeFalse()
        ->and(validProductImage(UploadedFile::fake()->image('item.gif')))->toBeFalse();
});

it('allows exactly five MiB but rejects one more byte', function (): void {
    $bytes = str_pad(UploadedFile::fake()->image('item.png')->getContent(), 5 * 1024 * 1024, "\0");
    expect(validProductImage(UploadedFile::fake()->createWithContent('item.png', $bytes)))->toBeTrue()
        ->and(validProductImage(UploadedFile::fake()->createWithContent('item.png', $bytes.'x')))->toBeFalse();
});

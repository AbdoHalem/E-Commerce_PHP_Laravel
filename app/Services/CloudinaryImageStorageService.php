<?php

declare(strict_types=1);

namespace App\Services;

use Cloudinary\Cloudinary;
use Illuminate\Http\UploadedFile;
use RuntimeException;

final readonly class CloudinaryImageStorageService implements ImageStorageService
{
    public function upload(UploadedFile $file): string
    {
        $response = $this->client()->uploadApi()->upload($file->getPathname(), [
            'resource_type' => 'image',
            'public_id' => 'products/'.bin2hex(random_bytes(16)),
            'overwrite' => false,
            'allowed_formats' => ['jpg', 'jpeg', 'png', 'webp'],
        ]);

        return $response['secure_url'] ?? throw new RuntimeException('Cloudinary did not return an image URL.');
    }

    public function delete(string $url): void
    {
        if (! preg_match('~\Ahttps://res\.cloudinary\.com/([^/]+)/image/upload/(?:v\d+/)?(products/[a-f0-9]{32})\.(?:jpe?g|png|webp)\z~', $url, $matches)) {
            return;
        }

        $client = $this->client();
        if ($matches[1] !== $client->configuration->cloud->cloudName) {
            return;
        }

        $response = $client->uploadApi()->destroy($matches[2], ['invalidate' => true]);
        if (! in_array($response['result'] ?? null, ['ok', 'not found'], true)) {
            throw new RuntimeException('Unable to delete the Cloudinary product image.');
        }
    }

    private function client(): Cloudinary
    {
        $url = config('store.cloudinary_url');
        if (blank($url)) {
            throw new RuntimeException('Cloudinary is not configured.');
        }

        return new Cloudinary($url);
    }
}

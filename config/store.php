<?php

declare(strict_types=1);

return [
    'admin_name' => env('STORE_ADMIN_NAME', 'Administrator'),
    'admin_email' => env('STORE_ADMIN_EMAIL'),
    'admin_password' => env('STORE_ADMIN_PASSWORD'),
    'image_driver' => env('IMAGE_DRIVER', 'cloudinary'),
    'cloudinary_url' => env('CLOUDINARY_URL'),
];

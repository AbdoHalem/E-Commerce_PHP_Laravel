<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $this->seedAdministrator();
            $this->seedCatalog();
        });
        Cache::forget('catalog.categories');
    }

    private function seedAdministrator(): void
    {
        $email = strtolower(trim((string) config('store.admin_email')));
        $password = config('store.admin_password');
        if ($email === '' && blank($password)) {
            return;
        }

        Validator::make(compact('email', 'password'), [
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', Password::min(8)->letters()->mixedCase()->numbers()->symbols()],
        ])->validate();

        // Never elevate a customer who signed up before provisioning.
        $user = User::firstOrNew(['email' => $email]);
        if ($user->exists) {
            if (! $user->isAdmin()) {
                throw new RuntimeException('The configured administrator email belongs to a customer.');
            }

            return;
        }

        $user->name = config('store.admin_name');
        $user->password = $password;
        $user->role = 'Admin';
        $user->save();
    }

    private function seedCatalog(): void
    {
        $electronics = Category::firstOrCreate(['name' => 'Electronics']);
        $laptops = Category::firstOrCreate(['name' => 'Laptops'], ['parent_id' => $electronics->id]);
        $phones = Category::firstOrCreate(['name' => 'Smartphones'], ['parent_id' => $electronics->id]);
        $clothing = Category::firstOrCreate(['name' => 'Clothing']);
        $menswear = Category::firstOrCreate(['name' => "Men's Fashion"], ['parent_id' => $clothing->id]);

        Product::firstOrCreate(['sku' => 'MAC-PRO-16-2024'], [
            'category_id' => $laptops->id,
            'name' => 'MacBook Pro 16-inch',
            'price' => '125000.00',
            'description' => 'Apple MacBook Pro 16-inch with M3 Max chip, 32GB RAM, and 1TB SSD. Built for Apple Intelligence.',
            'stock_quantity' => 10,
            'created_at' => '2024-01-01',
            'image_url' => '/images/products/macbookPro_16-inch.webp',
        ]);

        Product::firstOrCreate(['sku' => 'DELL-XPS-15-OLED'], [
            'category_id' => $laptops->id,
            'name' => 'Dell XPS 15',
            'price' => '95000.00',
            'description' => 'Dell XPS 15 OLED with Intel Core i9, 32GB RAM, 1TB SSD, and NVIDIA RTX 4070. Perfect for creators.',
            'stock_quantity' => 15,
            'created_at' => '2024-01-05',
            'image_url' => '/images/products/Dell_XPS_15_OLED.jpg',
        ]);

        Product::firstOrCreate(['sku' => 'IPH-15-PM-256'], [
            'category_id' => $phones->id,
            'name' => 'iPhone 15 Pro Max',
            'price' => '60000.00',
            'description' => 'Apple iPhone 15 Pro Max 256GB, Natural Titanium. Features the A17 Pro chip and a 5x Telephoto camera.',
            'stock_quantity' => 25,
            'created_at' => '2024-02-10',
            'image_url' => '/images/products/iPhone15_ProMax.webp',
        ]);

        Product::firstOrCreate(['sku' => 'SAM-S24-ULT-512'], [
            'category_id' => $phones->id,
            'name' => 'Samsung Galaxy S24 Ultra',
            'price' => '55000.00',
            'description' => 'Samsung Galaxy S24 Ultra 512GB, Titanium Gray. Equipped with Galaxy AI and built-in S Pen.',
            'stock_quantity' => 20,
            'created_at' => '2024-02-15',
            'image_url' => '/images/products/samsung_galaxy_S24Ultra.jpg',
        ]);

        Product::firstOrCreate(['sku' => 'TSHIRT-MEN-BLK-M'], [
            'category_id' => $menswear->id,
            'name' => 'Classic Cotton T-Shirt',
            'price' => '750.00',
            'description' => '100% premium cotton classic black t-shirt for men. Comfortable, breathable, and perfect for everyday wear.',
            'stock_quantity' => 100,
            'created_at' => '2024-03-01',
            'image_url' => '/images/products/classic_cotton_T-Shirt.webp',
        ]);

        Product::firstOrCreate(['sku' => 'JEANS-MEN-BLU-32'], [
            'category_id' => $menswear->id,
            'name' => 'Denim Jeans Relaxed Fit',
            'price' => '1500.00',
            'description' => 'High-quality denim jeans, relaxed fit, classic blue wash. Durable material with standard 5-pocket styling.',
            'stock_quantity' => 50,
            'created_at' => '2024-03-05',
            'image_url' => '/images/products/denimJeans_relaxed.jpg',
        ]);
    }
}

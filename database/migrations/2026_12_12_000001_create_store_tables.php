<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->enum('role', ['Admin', 'Customer'])->default('Customer');
        });

        Schema::create('categories', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 100)->unique();
            $table->foreignId('parent_id')->nullable()->constrained('categories')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('products', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->string('name', 100);
            $table->string('sku', 50)->unique();
            $table->decimal('price', 12, 2);
            $table->unsignedInteger('stock_quantity')->default(0);
            $table->boolean('is_active')->default(true);
            $table->text('description')->nullable();
            $table->string('image_url', 2048)->default('/images/products/default.svg');
            $table->unsignedBigInteger('version')->default(1);
            $table->timestamps();
            $table->index(['is_active', 'category_id']);
        });

        Schema::create('addresses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('country', 50);
            $table->string('city', 50);
            $table->string('street', 100);
            $table->string('zip', 20);
            $table->boolean('is_default')->default(false);
            $table->timestamps();
            $table->index(['user_id', 'is_default']);

            // MySQL lacks partial unique indexes. Null values allow multiple non-default addresses.
            if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
                $table->unsignedBigInteger('default_owner')->nullable()->virtualAs('CASE WHEN is_default THEN user_id END')->unique();
            }
        });

        if (in_array(DB::getDriverName(), ['sqlite', 'pgsql'], true)) {
            DB::statement('CREATE UNIQUE INDEX addresses_default_owner_unique ON addresses (user_id) WHERE is_default');
        }

        Schema::create('orders', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('shipping_address_id')->constrained('addresses')->restrictOnDelete();
            $table->string('order_number', 10)->unique();
            $table->unsignedTinyInteger('status')->default(1);
            $table->dateTime('order_date')->useCurrent();
            $table->decimal('total_amount', 20, 2);
            $table->timestamps();
            $table->index(['user_id', 'order_date']);
            $table->index('order_date');
        });

        Schema::create('order_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->decimal('unit_price', 12, 2);
            $table->unsignedInteger('quantity');
            $table->decimal('line_total', 20, 2);
            $table->timestamps();
            $table->unique(['order_id', 'product_id']);
            $table->index('product_id');
        });
    }

    public function down(): void
    {
        // SQLite checks the self-reference while dropping a populated hierarchy.
        if (DB::getDriverName() === 'sqlite' && Schema::hasTable('categories')) {
            DB::table('categories')->update(['parent_id' => null]);
        }

        foreach (['order_items', 'orders', 'addresses', 'products', 'categories'] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('role');
        });
    }
};

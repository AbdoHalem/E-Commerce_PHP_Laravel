<?php

declare(strict_types=1);

use App\Enums\OrderStatus;
use App\Models\Address;
use App\Models\Order;
use App\Models\Product;
use App\Services\CartService;
use App\Services\OrderService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Process\InputStream;
use Symfony\Component\Process\Process;

require dirname(__DIR__, 2).'/vendor/autoload.php';

$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (! $app->environment('testing') || DB::getDriverName() !== 'mysql'
    || DB::getDatabaseName() !== 'halem_contention' || config('session.driver') !== 'array') {
    throw new RuntimeException('Use the disposable MySQL test database and array sessions.');
}

if (isset($argv[1])) {
    $address = Address::with('user')->findOrFail((int) $argv[2]);
    $product = Product::findOrFail((int) $argv[3]);
    $orders = app(OrderService::class);
    if ($argv[1] === 'checkout') {
        app(CartService::class)->add($product, 1);
    } else {
        $order = Order::findOrFail((int) $argv[4]);
    }
    echo "ready\n";
    if (trim((string) fgets(STDIN)) !== 'go') {
        exit(2);
    }
    try {
        if (isset($order)) {
            $orders->transition($order, OrderStatus::Cancelled);
        } else {
            $orders->checkout($address->user, $address->id);
        }
        exit(0);
    } catch (ValidationException $exception) {
        fwrite(STDERR, $exception->getMessage());
        exit(3);
    }
}

$product = Product::factory()->create(['is_active' => true, 'stock_quantity' => 1]);
$addresses = Address::factory()->count(2)->create();
foreach (['checkout', 'cancel'] as $action) {
    $workers = [];
    foreach ($addresses as $address) {
        $input = new InputStream;
        $process = new Process([PHP_BINARY, __FILE__, $action, (string) $address->id,
            (string) $product->id, (string) ($order->id ?? 0)]);
        $process->setTimeout(120)->setInput($input)->start();
        $workers[] = [$process, $input];
    }
    foreach ($workers as [$process]) {
        if (! $process->waitUntil(fn (string $type, string $data): bool => str_contains($data, 'ready'))) {
            throw new RuntimeException($process->getErrorOutput());
        }
    }
    foreach ($workers as [, $input]) {
        $input->write("go\n");
        $input->close();
    }
    foreach ($workers as [$process]) {
        $process->isRunning();
    }
    $codes = [];
    foreach ($workers as [$process]) {
        $codes[] = $process->wait();
        echo $process->getErrorOutput().PHP_EOL;
    }
    sort($codes);
    $order = Order::whereHas('items', fn (Builder $query): Builder => $query->where('product_id', $product->id))->sole();
    if ($codes !== [0, 3] || $product->refresh()->stock_quantity !== (int) ($action === 'cancel')
        || $order->status !== ($action === 'cancel' ? OrderStatus::Cancelled : OrderStatus::Pending)) {
        throw new RuntimeException("Unexpected $action result");
    }
    echo "$action passed, one winner, stock {$product->stock_quantity}".PHP_EOL;
}

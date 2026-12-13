<?php

declare(strict_types=1);

use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

it('registers customers, ignores role injection and protects password storage', function (): void {
    $this->post('/register', [
        'name' => 'Customer', 'email' => 'Buyer@Example.com', 'role' => 'Admin',
        'password' => 'Eight!42', 'password_confirmation' => 'Eight!42',
    ])->assertRedirect('/');
    $user = User::sole();
    $this->assertAuthenticatedAs($user);
    expect($user->role)->toBe('Customer')
        ->and($user->email)->toBe('buyer@example.com')
        ->and(Hash::check('Eight!42', $user->password))->toBeTrue();
});

it('rejects weak passwords', function (string $password): void {
    $this->post('/register', [
        'name' => 'Customer', 'email' => 'buyer@example.com',
        'password' => $password, 'password_confirmation' => $password,
    ])->assertSessionHasErrors('password');
    $this->assertGuest();
})->with(['Ab1!', 'lowercase!1', 'UPPERCASE!2', 'NoNumbers!', 'NoSymbols9']);

it('rejects duplicate email and mismatched confirmation', function (): void {
    $user = User::factory()->create();
    $this->post('/register', [
        'name' => 'Customer', 'email' => strtoupper($user->email),
        'password' => 'Eight!42', 'password_confirmation' => 'Eight!43',
    ])->assertSessionHasErrors(['email', 'password']);
});

it('locks after five failures across IPs and permits login five minutes later', function (): void {
    $user = User::factory()->create();
    for ($i = 1; $i <= 5; $i++) {
        $this->post('/login', ['email' => $user->email, 'password' => 'wrong'])->assertSessionHasErrors('email');
    }
    $credentials = ['email' => strtoupper($user->email), 'password' => 'password'];
    $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.10'])->post('/login', $credentials)->assertSessionHasErrors('email');
    $this->assertGuest();
    $this->travel(301)->seconds();
    $this->post('/login', $credentials)->assertRedirect('/');
    $this->assertAuthenticatedAs($user);
});

it('preserves the cart during login and clears it on logout while rotating the session', function (): void {
    $user = User::factory()->create();
    $this->get('/orders')->assertRedirect('/login');
    $id = session()->getId();
    $this->withSession(['cart' => [1 => ['quantity' => 1, 'price' => '1.00']]])
        ->post('/login', ['email' => $user->email, 'password' => 'password', 'remember' => 1])
        ->assertRedirect('/orders')->assertSessionHas('cart');
    expect(session()->getId())->not->toBe($id);
    $token = session()->token();
    $this->post('/logout')->assertRedirect('/')->assertSessionMissing('cart');
    $this->assertGuest();
    expect(session()->token())->not->toBe($token);
});

it('serves hardened public pages', function (string $url): void {
    $response = $this->get($url)->assertOk()
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
    expect($response->headers->get('Content-Security-Policy'))->toContain("script-src 'self';")->not->toContain('unsafe-inline');
    expect($response->getContent())->not->toMatch('/\son\w+\s*=|<script(?![^>]*\ssrc=)/i');
})->with(['/', '/privacy', '/cart', '/register', '/login', '/health']);

it('sets HSTS and hardened session cookies', function (): void {
    $response = $this->get('https://localhost/login')->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
    $cookie = $response->getCookie(config('session.cookie'), false);
    expect($cookie->isHttpOnly())->toBeTrue()->and($cookie->getSameSite())->toBe('lax');
});

it('rejects cart writes without CSRF outside the test bypass', function (): void {
    $product = Product::factory()->create();
    $this->app['env'] = 'local';
    $this->post("/cart/{$product->id}")->assertStatus(419)->assertSessionMissing('cart');
});

it('redirects guests to login', function (string $url): void {
    $this->get($url)->assertRedirect('/login');
})->with(['/checkout', '/addresses', '/orders', '/admin', '/admin/products', '/admin/orders', '/admin/categories']);

it('forbids customer access to administration', function (string $url): void {
    $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
})->with(['/admin', '/admin/products', '/admin/orders', '/admin/categories']);

it('forbids unauthorized administrative changes', function (): void {
    $product = Product::factory()->create();
    $this->actingAs(User::factory()->create())->delete("/admin/products/{$product->id}")->assertForbidden();
    $this->post('/admin/categories', ['name' => 'Private'])->assertForbidden();
    $this->assertModelExists($product);
});

it('responds to health checks without leaking connection failures', function (): void {
    $this->get('/health')->assertOk()->assertContent('Healthy');
    config(['database.default' => 'unconfigured']);
    try {
        $this->get('/health')->assertStatus(503)->assertContent('Unhealthy');
    } finally {
        config(['database.default' => 'sqlite']);
    }
});

it('applies the global IP limit', function (): void {
    for ($i = 0; $i < 120; $i++) {
        $this->get('/privacy')->assertOk();
    }
    $this->get('/privacy')->assertTooManyRequests()->assertHeader('Retry-After');
    $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.11'])->get('/privacy')->assertOk();
});

it('shares an IP limit across login and registration', function (): void {
    for ($i = 0; $i < 10; $i++) {
        $this->postJson('/login')->assertUnprocessable();
    }
    $this->postJson('/register')->assertTooManyRequests();
});

it('throttles cart writes separately from reads', function (): void {
    for ($i = 0; $i < 30; $i++) {
        $this->delete('/cart/1')->assertRedirect('/cart');
    }
    $this->delete('/cart/1')->assertTooManyRequests();
    $this->get('/cart')->assertOk();
});

it('throttles checkout by authenticated user', function (): void {
    $this->actingAs(User::factory()->create());
    for ($i = 0; $i < 5; $i++) {
        $this->post('/checkout')->assertRedirect('/');
    }
    $this->post('/checkout')->assertTooManyRequests();
    $this->actingAs(User::factory()->create())->post('/checkout')->assertRedirect('/');
});

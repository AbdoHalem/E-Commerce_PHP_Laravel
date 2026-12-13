<?php

declare(strict_types=1);

?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Product Catalog') - Halem Store</title>
    <link rel="icon" href="/images/logo1.JPG">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
          integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css"
          integrity="sha384-CK2SzKma4jA5H/MXDUU7i1TqZlCFaD4T01vtyDFvPlD97JQyS+IsSh1nI2EFbpyk" crossorigin="anonymous">
    <link rel="stylesheet" href="/css/site.css">
    <script src="/js/site.js" defer></script>
</head>
<body class="d-flex flex-column min-vh-100">
<a href="#main" class="visually-hidden-focusable">Skip to content</a>
<header class="border-bottom shadow-sm">
    <nav aria-label="Main navigation" class="navbar navbar-expand-md px-lg-2">
        <div class="container-fluid">
            <a class="navbar-brand py-0" href="{{ route('catalog.index') }}"><img src="/images/logo1.JPG" height="50" alt="Halem Store"></a>
            <button type="button" class="navbar-toggler" aria-controls="menu" aria-expanded="false" aria-label="Toggle navigation" data-menu>
                <span class="navbar-toggler-icon"></span>
            </button>
            <div id="menu" class="navbar-collapse collapse">
                <div class="navbar-nav align-items-md-center w-100 gap-md-1">
                    <a href="{{ route('catalog.index') }}" class="nav-link">Home</a>
                    @guest
                        <a href="{{ route('register') }}" class="nav-link">Register</a>
                        <a href="{{ route('login') }}" class="nav-link">Login</a>
                    @else
                        <a href="{{ route('orders.index') }}" class="nav-link">My Orders</a>
                        <a href="{{ route('addresses.index') }}" class="nav-link">Addresses</a>
                        @if (auth()->user()->isAdmin())
                            <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-danger">Admin Dashboard</a>
                        @endif
                    @endguest
                    <a href="{{ route('cart.index') }}" class="ms-md-auto nav-link">
                        <i class="bi bi-cart3"></i> Cart <span class="badge text-bg-primary">{{ array_sum(array_column(session('cart', []), 'quantity')) }}</span>
                    </a>
                    @auth
                        <form action="{{ route('logout') }}" method="post">
                            @csrf
                            <button class="nav-link">Logout</button>
                        </form>
                    @endauth
                </div>
            </div>
        </div>
    </nav>
</header>
<main id="main" class="container flex-grow-1 py-4">
    @foreach (['success' => 'success', 'error' => 'danger', 'warning' => 'warning'] as $key => $color)
        @if (session()->has($key))
            <div class="alert alert-{{ $color }}" role="alert">{{ session($key) }}</div>
        @endif
    @endforeach
    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif
    @if (request()->routeIs('admin.*') && ! request()->routeIs('admin.dashboard'))
        <a class="d-inline-block mb-3" href="{{ route('admin.dashboard') }}"><i class="bi bi-arrow-left"></i> Control Panel</a>
    @endif
    @yield('content')
</main>
<footer class="border-top text-body-secondary py-3">
    <div class="container">&copy; {{ now()->year }} Halem Store · <a href="{{ route('privacy') }}">Privacy</a></div>
</footer>
</body>
</html>

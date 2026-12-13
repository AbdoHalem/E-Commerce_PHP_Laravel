<?php

declare(strict_types=1);

?>
@extends('layouts.app')
@section('title', 'Admin Dashboard')
@section('content')
    <h1>Control Panel</h1>
    <div class="row g-4">
        @foreach (['categories' => ['tags', 'Categories', 'Manage Categories'], 'products' => ['box-seam', 'Products', 'Manage Products'], 'orders' => ['cart-check', 'Orders', 'Manage Orders']] as $resource => [$icon, $title, $action])
            <div class="col-md-4">
                <section class="card text-center p-4 shadow-sm">
                    <i class="bi bi-{{ $icon }} display-4 text-primary"></i>
                    <h2 class="my-3">{{ $title }}</h2>
                    <a href="{{ route('admin.'.$resource.'.index') }}" class="btn btn-primary stretched-link">{{ $action }}</a>
                </section>
            </div>
        @endforeach
    </div>
@endsection

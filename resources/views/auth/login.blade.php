<?php

declare(strict_types=1);

?>
@extends('layouts.app')
@section('title', 'Login')
@section('content')
    <form class="card auth-panel shadow-sm" action="{{ route('login.store') }}" method="post">
        @csrf
        <h1 class="h4 card-header text-bg-primary p-3">Welcome Back</h1>
        <div class="card-body p-4">
            <label class="form-label" for="email">Email</label>
            <input class="form-control mb-3" type="email" id="email" name="email" autocomplete="email" value="{{ old('email') }}" required>
            <label class="form-label" for="password">Password</label>
            <input class="form-control mb-3" type="password" id="password" name="password" autocomplete="current-password" required>
            <label class="mb-3"><input class="form-check-input" type="checkbox" name="remember" value="1" @checked(old('remember'))> Remember me</label>
            <button class="btn btn-primary w-100">Login</button>
            <p class="text-center mt-3 mb-0">New here? <a href="{{ route('register') }}">Create an account</a></p>
        </div>
    </form>
@endsection

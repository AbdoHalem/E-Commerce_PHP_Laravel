<?php

declare(strict_types=1);

?>
@extends('layouts.app')
@section('title', 'Register')
@section('content')
    <form class="card auth-panel shadow-sm" action="{{ route('register.store') }}" method="post">
        @csrf
        <h1 class="h4 card-header text-bg-primary p-3">Create a New Account</h1>
        <div class="card-body p-4">
            <label class="form-label" for="name">Full Name</label>
            <input class="form-control mb-3" id="name" name="name" autocomplete="name" maxlength="255" value="{{ old('name') }}" required>
            <label class="form-label" for="email">Email</label>
            <input class="form-control mb-3" type="email" id="email" name="email" autocomplete="email" value="{{ old('email') }}" required>
            <label class="form-label" for="password">Password</label>
            <input class="form-control" type="password" id="password" name="password" autocomplete="new-password" aria-describedby="rules" minlength="8" required>
            <p class="form-text" id="rules">Use at least 8 characters with uppercase and lowercase letters, a number and a symbol.</p>
            <label class="form-label" for="password_confirmation">Confirm Password</label>
            <input class="form-control mb-3" type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password" required>
            <button class="btn btn-primary w-100">Register</button>
            <p class="text-center mt-3 mb-0">Already registered? <a href="{{ route('login') }}">Login</a></p>
        </div>
    </form>
@endsection

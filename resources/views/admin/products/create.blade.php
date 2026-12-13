<?php

declare(strict_types=1);

?>
@extends('layouts.app')
@section('title', 'Create Product')
@section('content')
    @include('admin.products.form', ['product' => null])
@endsection

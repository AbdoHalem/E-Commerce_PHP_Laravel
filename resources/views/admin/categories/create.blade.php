<?php

declare(strict_types=1);

?>
@extends('layouts.app')
@section('title', 'Create Category')
@section('content')
    @include('admin.categories.form', ['category' => null])
@endsection

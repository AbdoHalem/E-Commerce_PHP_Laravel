<?php

declare(strict_types=1);

?>
@extends('layouts.app')
@section('title', 'Manage Customer Orders')
@section('content')
    @include('orders.list', ['admin' => true])
@endsection

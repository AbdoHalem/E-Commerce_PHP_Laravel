<?php

declare(strict_types=1);

?>
@extends('layouts.app')
@section('title', 'Order Details')
@section('content')
    @include('orders.details', ['admin' => false])
    @include('orders.cancel')
@endsection

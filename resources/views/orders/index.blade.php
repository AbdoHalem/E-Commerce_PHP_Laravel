<?php

declare(strict_types=1);

?>
@extends('layouts.app')
@section('title', 'Order History')
@section('content')
    @include('orders.list', ['admin' => false])
@endsection

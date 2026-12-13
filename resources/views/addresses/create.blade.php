<?php

declare(strict_types=1);

?>
@extends('layouts.app')
@section('title', 'Add Address')
@section('content')
    @include('addresses.form', ['address' => null])
@endsection

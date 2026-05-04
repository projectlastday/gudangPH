@extends('layouts.app')

@php
    $isManager = auth()->user()->isManager() || auth()->user()->isAdmin();
@endphp

@section('content')
    @include('pages.partials.penarikan-form', [
        'showCancelLink' => true,
    ])
@endsection

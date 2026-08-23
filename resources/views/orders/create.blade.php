@extends('layouts.app')

@section('title', 'Order Baru')

@section('content')
    <div class="px-4 sm:px-6 py-8 max-w-5xl">
        <div class="mb-6">
            <h1 class="text-lg font-semibold text-slate-800">Order Baru</h1>
            <p class="text-sm text-slate-500">Nomor order akan dibuat otomatis, status awal Draft.</p>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6">
            <form method="POST" action="{{ route('orders.store') }}">
                @include('orders._form')
            </form>
        </div>
    </div>
@endsection

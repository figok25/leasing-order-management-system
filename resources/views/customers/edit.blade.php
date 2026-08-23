@extends('layouts.app')

@section('title', 'Ubah Customer')

@section('content')
    <div class="px-4 sm:px-6 py-8 max-w-5xl">
        <div class="mb-6">
            <h1 class="text-lg font-semibold text-slate-800">Ubah Customer</h1>
            <p class="text-sm text-slate-500">{{ $customer->customer_number }}</p>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6">
            <form method="POST" action="{{ route('customers.update', $customer) }}">
                @method('PUT')
                @include('customers._form')
            </form>
        </div>
    </div>
@endsection

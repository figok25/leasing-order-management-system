@extends('layouts.app')

@section('title', 'Ubah Kendaraan')

@section('content')
    <div class="px-4 sm:px-6 py-8 max-w-4xl">
        <div class="mb-6">
            <h1 class="text-lg font-semibold text-slate-800">Ubah Kendaraan</h1>
            <p class="text-sm text-slate-500">{{ $vehicle->brand }} {{ $vehicle->model }}</p>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6">
            <form method="POST" action="{{ route('vehicles.update', $vehicle) }}">
                @method('PUT')
                @include('vehicles._form')
            </form>
        </div>
    </div>
@endsection

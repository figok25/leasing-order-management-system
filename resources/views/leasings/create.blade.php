@extends('layouts.app')

@section('title', 'Tambah Leasing')

@section('content')
    <div class="px-4 sm:px-6 py-8 max-w-4xl">
        <div class="mb-6">
            <h1 class="text-lg font-semibold text-slate-800">Tambah Leasing</h1>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6">
            <form method="POST" action="{{ route('leasings.store') }}">
                @include('leasings._form')
            </form>
        </div>
    </div>
@endsection

@extends('layouts.app')

@section('title', 'Tambah User')

@section('content')
    <div class="px-6 py-8 max-w-2xl">
        <div class="mb-6">
            <h1 class="text-lg font-semibold text-slate-800">Tambah User</h1>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6">
            <form method="POST" action="{{ route('users.store') }}">
                @include('users._form')
            </form>
        </div>
    </div>
@endsection

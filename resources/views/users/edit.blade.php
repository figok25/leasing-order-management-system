@extends('layouts.app')

@section('title', 'Ubah User')

@section('content')
    <div class="px-6 py-8 max-w-2xl">
        <div class="mb-6">
            <h1 class="text-lg font-semibold text-slate-800">Ubah User</h1>
            <p class="text-sm text-slate-500">{{ $user->name }}</p>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6">
            <form method="POST" action="{{ route('users.update', $user) }}">
                @method('PUT')
                @include('users._form')
            </form>
        </div>
    </div>
@endsection

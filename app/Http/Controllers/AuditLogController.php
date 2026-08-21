<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    private const TRACKED_MODELS = [
        'App\\Models\\Customer' => 'Customer',
        'App\\Models\\Vehicle' => 'Kendaraan',
        'App\\Models\\Leasing' => 'Leasing',
        'App\\Models\\Order' => 'Order',
        'App\\Models\\User' => 'User',
    ];

    public function index(Request $request): View
    {
        $logs = AuditLog::query()
            ->with('user')
            ->when($request->filled('model_type'), fn ($q) => $q->where('model_type', $request->string('model_type')))
            ->when($request->filled('action'), fn ($q) => $q->where('action', $request->string('action')))
            ->when($request->filled('user_id'), fn ($q) => $q->where('user_id', $request->integer('user_id')))
            ->when($request->filled('date_from'), fn ($q) => $q->whereDate('created_at', '>=', $request->date('date_from')))
            ->when($request->filled('date_to'), fn ($q) => $q->whereDate('created_at', '<=', $request->date('date_to')))
            ->latest('created_at')
            ->paginate(25)
            ->withQueryString();

        return view('audit-logs.index', [
            'logs' => $logs,
            'modelOptions' => self::TRACKED_MODELS,
            'users' => User::orderBy('name')->get(),
        ]);
    }
}

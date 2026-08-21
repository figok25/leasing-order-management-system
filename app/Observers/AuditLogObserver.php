<?php

namespace App\Observers;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;

class AuditLogObserver
{
    /**
     * Kolom yang tidak boleh ikut tercatat (data sensitif / noise).
     */
    private array $redacted = ['password', 'remember_token', 'updated_at'];

    public function created(Model $model): void
    {
        $this->log('created', $model, $this->clean($model->getAttributes()));
    }

    public function updated(Model $model): void
    {
        $changes = $this->clean($model->getChanges());

        if (empty($changes)) {
            return;
        }

        $this->log('updated', $model, $changes);
    }

    public function deleted(Model $model): void
    {
        $this->log('deleted', $model, null);
    }

    private function clean(array $attributes): array
    {
        return array_diff_key($attributes, array_flip($this->redacted));
    }

    private function log(string $action, Model $model, ?array $changes): void
    {
        // Hanya catat aktivitas yang dilakukan user login (skip seeder/console/system).
        if (! auth()->check()) {
            return;
        }

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => $action,
            'model_type' => get_class($model),
            'model_id' => $model->getKey(),
            'changes' => $changes,
            'ip_address' => request()->ip(),
            'created_at' => now(),
        ]);
    }
}

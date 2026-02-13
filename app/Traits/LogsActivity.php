<?php

namespace App\Traits;

use App\Models\AuditLog;

trait LogsActivity
{
    public function logActivity($action, $targetType, $targetId = null, $changes = null)
    {
        $user = auth()->user();

        AuditLog::create([
            'user_id' => $user ? $user->id : null,
            'action' => $action,
            'target_type' => $targetType,
            'target_id' => $targetId,
            'changes' => $changes ? json_encode($changes) : null,
        ]);
    }
}
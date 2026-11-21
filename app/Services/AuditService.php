<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;

class AuditService
{
    /**
     * Log an audit entry for an action performed by a user.
     */
    public static function log(
        User $user,
        string $action,
        string $entityType,
        int $entityId,
        array $old = [],
        array $new = []
    ): void {
        AuditLog::create([
            'user_id'     => $user->id,
            'action'      => $action,
            'entity_type' => $entityType,
            'entity_id'   => $entityId,
            'old_values'  => $old,
            'new_values'  => $new,
            'ip_address'  => request()?->ip(),
            'user_agent'  => request()?->userAgent(),
        ]);
    }
}

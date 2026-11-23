<?php

namespace App\Services;

use App\Models\AuditLog;

class AuditLogger
{
    public static function log(
        int $userId,
        string $action,
        string $entityType,
        ?int $entityId,
        string $summaryText
    ): AuditLog {
        return AuditLog::create([
            'user_id' => $userId,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'summary_text' => $summaryText,
        ]);
    }
}

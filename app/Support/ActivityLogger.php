<?php

namespace App\Support;

use App\Models\ActivityLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

/**
 * Records security-relevant application events without storing passwords,
 * authentication tokens, or other secrets.
 */
class ActivityLogger
{
    public static function record(
        string $activity,
        ?string $description = null,
        ?int $userId = null
    ): void {
        $actorId = $userId ?? Auth::id();
        $ipAddress = request()->ip();

        ActivityLog::create([
            'user_id' => $actorId,
            'activity' => $activity,
            'description' => $description,
            'ip_address' => $ipAddress,
            'user_agent' => substr((string) request()->userAgent(), 0, 500) ?: null,
        ]);

        Log::channel('security_audit')->info('security.audit', [
            'event' => $activity,
            'user_id' => $actorId,
            'ip_address' => $ipAddress,
        ]);
    }
}

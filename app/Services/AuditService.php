<?php

namespace App\Services;

use App\Models\Activity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;
use Illuminate\Support\Facades\Schema;

class AuditService
{
    public function log(string $action, array $context = []): Activity
    {
        $actorId = Auth::id();
        $subject = $context['subject'] ?? null;
        $activity = new Activity();

        $payload = [
            'created_by' => $actorId,
            'user_id' => $context['user_id'] ?? $actorId,
            'file_id' => $context['file_id'] ?? ($subject instanceof \App\Models\File ? $subject->id : null),
            'folder_id' => $context['folder_id'] ?? ($subject instanceof \App\Models\Folder ? $subject->id : null),
            'activity' => $action,
        ];

        $meta = [
            'event_type' => $context['event_type'] ?? null,
            'subject_type' => $subject instanceof Model ? $subject::class : ($context['subject_type'] ?? null),
            'subject_id' => $subject instanceof Model ? (string) $subject->getKey() : ($context['subject_id'] ?? null),
            'ip_address' => Request::ip(),
            'user_agent' => substr((string) Request::userAgent(), 0, 1000),
            'metadata' => isset($context['metadata']) ? json_encode($context['metadata']) : null,
        ];

        foreach ($payload as $k => $v) {
            $activity->setAttribute($k, $v);
        }
        foreach ($meta as $k => $v) {
            if ($activity->isFillable($k) || Schema::hasColumn($activity->getTable(), $k)) {
                $activity->setAttribute($k, $v);
            }
        }
        $activity->save();

        return $activity;
    }
}

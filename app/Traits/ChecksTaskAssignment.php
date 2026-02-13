<?php
namespace App\Traits;

use App\Models\Task;

trait ChecksTaskAssignment
{
    /**
     * Returns the Task model assigned to current user for given model (Shipment or ReleaseRequest).
     * If none -> returns null.
     */
    public function getAssignedTaskFor($userId, $taskableType, $taskableId)
    {
        // Ensure taskable_type stored in DB is a full class name (App\Models\Shipment)
        return Task::where('assigned_to', $userId)
            ->where('taskable_type', $taskableType)
            ->where('taskable_id', $taskableId)
            ->whereIn('status', ['assigned', 'in_progress']) // only active tasks
            ->first();
    }
}

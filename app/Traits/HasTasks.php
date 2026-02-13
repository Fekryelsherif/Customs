<?php

namespace App\Traits;

use App\Models\Task;

trait HasTasks
{
    public static function bootHasTasks()
    {
        static::updated(function ($model) {
            // لما الحالة تتغير
            if ($model->isDirty('status')) {
                $newStatus = $model->status;

                // هات المهام المتعلقة بالموديل ده
                $tasks = Task::where('taskable_type', get_class($model))
                             ->where('taskable_id', $model->id)
                             ->get();

                foreach ($tasks as $task) {
                    // لو الحالة قبلت = نكمل المهمة
                    if ($newStatus === 'accepted') {
                        $task->status = 'completed';
                    }

                    // لو اترفضت = نعتبر المهمة مرفوضة
                    elseif ($newStatus === 'refused') {
                        $task->status = 'cancelled';
                    }

                    // سجل في اللوج
                    if (method_exists($model, 'logActivity')) {
                        $model->logActivity('auto-updated', 'task', $task->id, [
                            'reason' => "Status changed in related model: {$newStatus}"
                        ]);
                    }

                    $task->save();

                    if ($task->assignee) {
                        $task->assignee->notify(new \App\Notifications\TaskUpdatedNotification($task));
                    }

                }
            }
        });
    }

    public function tasks()
    {
        return $this->morphMany(Task::class, 'taskable');
    }

    private function createTask($assignedTo, $taskableType, $taskableId, $notes = null, $status = 'assigned')
{
    return \App\Models\Task::create([
        'assigned_by'   => auth()->id(),
        'assigned_to'   => $assignedTo,
        'taskable_type' => $taskableType,
        'taskable_id'   => $taskableId,
        'notes'         => $notes,
        'status'        => $status, // الحالة ممكن تبعتها بنفسك
        'created_by'    => auth()->id(),
    ]);
}

}

<?php

namespace App\Notifications;

use App\Models\Task;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class TaskUpdatedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Task $task) {}

    public function via($notifiable)
    {
        return ['database'];
    }

    public function toArray($notifiable)
    {
        return [
            'title' => 'تم تحديث مهمة موجهة إليك',
            'message' => "تم تحديث حالة أو تفاصيل المهمة رقم {$this->task->id} المرتبطة بـ " .
                         class_basename($this->task->taskable_type) .
                         " رقم {$this->task->taskable_id}",
            'task_id' => $this->task->id,
            'status' => $this->task->status,
            'updated_by' => $this->task->assigner->name ?? 'Admin',
        ];
    }
}
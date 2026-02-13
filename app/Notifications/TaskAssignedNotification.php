<?php
namespace App\Notifications;

use App\Models\Task;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class TaskAssignedNotification extends Notification implements ShouldQueue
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
            'title' => 'تم تعيينك في مهمة جديدة',
            'message' => "تم تعيينك لمتابعة " . class_basename($this->task->taskable_type) . " رقم {$this->task->taskable_id}",
            'task_id' => $this->task->id,
            'assigned_by' => $this->task->assigner->name,
        ];
    }
}

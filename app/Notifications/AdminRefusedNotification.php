<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class AdminRefusedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    protected $model;
    protected $reason;

    public function __construct($model, $reason = null)
    {
        $this->model = $model;
        $this->reason = $reason;
    }

    public function via($notifiable)
    {
        return ['database'];
    }

    public function toDatabase($notifiable)
    {
        $type = class_basename($this->model);

        return [
            'title' => "{$type} تم رفضها",
            'message' => "تم رفض {$type} رقم {$this->model->id}" . ($this->reason ? " بسبب: {$this->reason}" : ''),
            'type' => strtolower($type),
            'model_id' => $this->model->id,
        ];
    }
}

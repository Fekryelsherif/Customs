<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\DatabaseMessage;

class AdminStartedReviewNotification extends Notification implements ShouldQueue
{
    use Queueable;

    protected $model;
    protected $adminName;

    public function __construct($model, $adminName)
    {
        $this->model = $model;
        $this->adminName = $adminName;
    }

    public function via($notifiable)
    {
        return ['database'];
    }

    public function toDatabase($notifiable)
    {
        $type = class_basename($this->model);

        return [
            'title' => "بدء مراجعة {$type}",
            'message' => "قام المدير {$this->adminName} ببدء مراجعة {$type} رقم {$this->model->id}.",
            'type' => strtolower($type),
            'model_id' => $this->model->id,
        ];
    }
}

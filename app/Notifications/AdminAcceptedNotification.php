<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class AdminAcceptedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    protected $model;

    public function __construct($model)
    {
        $this->model = $model;
    }

    public function via($notifiable)
    {
        return ['database'];
    }

    public function toDatabase($notifiable)
    {
        $type = class_basename($this->model);

        return [
            'title' => "{$type} تم قبولها",
            'message' => "تم قبول {$type} رقم {$this->model->id} من قبل الإدارة.",
            'type' => strtolower($type),
            'model_id' => $this->model->id,
        ];
    }
}
<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\DatabaseMessage;

class OfficerRefusedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    protected $model;
    protected $officerName;
    protected $reason;

    public function __construct($model, $officerName = null, $reason = null)
    {
        $this->model = $model;
        $this->officerName = $officerName;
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
            'title' => "رفض {$type}",
            'message' => "الموظف {$this->officerName} قام برفض {$type} رقم {$this->model->id}.",
            'reason' => $this->reason,
            'type' => strtolower($type),
            'model_id' => $this->model->id,
            'status' => 'refused',
        ];
    }
}
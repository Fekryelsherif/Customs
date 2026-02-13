<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\DatabaseMessage;

class OfficerAcceptedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    protected $model;
    protected $officerName;

    public function __construct($model, $officerName = null)
    {
        $this->model = $model;
        $this->officerName = $officerName;
    }

    public function via($notifiable)
    {
        return ['database'];
    }

    public function toDatabase($notifiable)
    {
        $type = class_basename($this->model); // Shipment أو ReleaseRequest

        return [
            'title' => "قبول {$type}",
            'message' => "الموظف {$this->officerName} قام بقبول {$type} رقم {$this->model->id}.",
            'type' => strtolower($type),
            'model_id' => $this->model->id,
            'status' => 'accepted',
        ];
    }
}
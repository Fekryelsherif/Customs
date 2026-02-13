<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\DatabaseMessage;

class OfficerRequestedUpdateNotification extends Notification implements ShouldQueue
{
    use Queueable;

    protected $model; // ممكن تكون Shipment أو ReleaseRequest
    protected $comment;
    protected $officerName;

    public function __construct($model, $comment = null, $officerName = null)
    {
        $this->model = $model;
        $this->comment = $comment;
        $this->officerName = $officerName;
    }

    public function via($notifiable)
    {
        return ['database']; // ممكن تضيف 'mail' أو 'broadcast' لو عايزها تظهر لحظيًا
    }

    public function toDatabase($notifiable)
    {
        $type = class_basename($this->model); // Shipment أو ReleaseRequest

        return [
            'title' => "طلب تحديث من الموظف {$this->officerName}",
            'message' => "الموظف {$this->officerName} طلب تحديث بيانات في {$type} رقم {$this->model->id}.",
            'comment' => $this->comment,
            'type' => strtolower($type),
            'model_id' => $this->model->id,
        ];
    }
}
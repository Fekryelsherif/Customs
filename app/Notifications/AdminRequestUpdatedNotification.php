<?php

namespace App\Notifications;

use App\Models\ReleaseRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class AdminRequestUpdatedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public $releaseRequest;
    public $adminName;
    public $notes;

    public function __construct(ReleaseRequest $releaseRequest, $adminName, $notes)
    {
        $this->releaseRequest = $releaseRequest;
        $this->adminName = $adminName;
        $this->notes = $notes;
    }

    public function via($notifiable)
    {
        return ['database'];
    }

    public function toArray($notifiable)
    {
        return [
            'title' => 'طلب تعديل من الإدارة',
            'message' => "قام المدير ($this->adminName) بطلب تعديل على طلب الإفراج الخاص بك.",
            'notes' => $this->notes,
            'release_request_id' => $this->releaseRequest->id,
            'shipment_id' => $this->releaseRequest->shipment_id,
        ];
    }
}

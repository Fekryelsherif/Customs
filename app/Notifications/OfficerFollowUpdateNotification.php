<?php

namespace App\Notifications;

use App\Models\ReleaseRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class OfficerFollowUpdateNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public $releaseRequest;
    public $adminName;

    public function __construct(ReleaseRequest $releaseRequest, $adminName)
    {
        $this->releaseRequest = $releaseRequest;
        $this->adminName = $adminName;
    }

    public function via($notifiable)
    {
        return ['database'];
    }

    public function toArray($notifiable)
    {
        return [
            'title' => 'مهمة متابعة تحديث',
            'message' => "المدير ($this->adminName) يطلب منك متابعة التحديث في طلب الإفراج.",
            'release_request_id' => $this->releaseRequest->id,
            'shipment_id' => $this->releaseRequest->shipment_id,
        ];
    }
}

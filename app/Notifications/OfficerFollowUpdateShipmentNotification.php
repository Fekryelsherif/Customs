<?php

namespace App\Notifications;

use App\Models\Shipment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class OfficerFollowUpdateShipmentNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public $shipment;
    public $adminName;

    public function __construct(Shipment $shipment, $adminName)
    {
        $this->shipment = $shipment;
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
            'message' => "المدير ($this->adminName) يطلب منك متابعة التحديث في الشحنة.",
            'shipment_id' => $this->shipment->id,
        ];
    }
}

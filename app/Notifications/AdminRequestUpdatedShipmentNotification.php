<?php

namespace App\Notifications;

use App\Models\Shipment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class AdminRequestUpdatedShipmentNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public $shipment;
    public $adminName;
    public $notes;

    public function __construct(Shipment $shipment, $adminName, $notes)
    {
        $this->shipment = $shipment;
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
            'message' => "قام المدير ($this->adminName) بطلب تعديل على الشحنة الخاصة بك.",
            'notes' => $this->notes,
            'shipment_id' => $this->shipment->id,
        ];
    }
}
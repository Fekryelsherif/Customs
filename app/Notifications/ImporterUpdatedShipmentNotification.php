<?php

namespace App\Notifications;

use App\Models\Shipment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class ImporterUpdatedShipmentNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public $shipment;
    public $importerName;

    public function __construct(Shipment $shipment, $importerName)
    {
        $this->shipment = $shipment;
        $this->importerName = $importerName;
    }

    public function via($notifiable)
    {
        return ['database'];
    }

    public function toArray($notifiable)
    {
        return [
            'title' => 'تم تحديث الشحنة',
            'message' => "قام المستورد ($this->importerName) بتحديث الشحنة.",
            'shipment_id' => $this->shipment->id,
        ];
    }
}

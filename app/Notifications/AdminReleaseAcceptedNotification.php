<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class AdminReleaseAcceptedNotification extends Notification implements ShouldQueue
{
    use Queueable;
    public $releaseRequest;

    public function __construct($releaseRequest)
    {
        $this->releaseRequest = $releaseRequest;
    }

    public function via($notifiable)
    {
        return ['database']; // تقدر تضيف mail
    }

    public function toDatabase($notifiable)
    {
        return [
            'title' => "تم قبول طلب الإفراج عن الشحنة",
            'releaseRequest_number' => $this->releaseRequest->shipment->shipment_number,
            'pickup_date' => $this->releaseRequest->pickup_date,
        ];
    }
}
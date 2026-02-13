<?php

namespace App\Notifications;

use App\Models\ReleaseRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class ImporterUpdatedReleaseRequestNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public $releaseRequest;
    public $importerName;

    public function __construct(ReleaseRequest $releaseRequest, $importerName)
    {
        $this->releaseRequest = $releaseRequest;
        $this->importerName = $importerName;
    }

    public function via($notifiable)
    {
        return ['database'];
    }

    public function toArray($notifiable)
    {
        return [
            'title' => 'تم تحديث طلب الإفراج',
            'message' => "قام المستورد ($this->importerName) بتحديث طلب الإفراج.",
            'release_request_id' => $this->releaseRequest->id,
            'shipment_id' => $this->releaseRequest->shipment_id,
        ];
    }
}
<?php


namespace App\Notifications;

use App\Models\SupportTicket;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class SupportTicketStatusNotification extends Notification implements ShouldQueue
{
use Queueable;

public function __construct(public SupportTicket $ticket) {}

public function via($notifiable)
{
return ['database'];
}

public function toDatabase($notifiable)
{
return [
    'ticket_id' => $this->ticket->id,
    'created_at' => $this->ticket->created_at,
    'shipment_number' => $this->ticket->shipment_number,
    'importer_name'=> $this->ticket->shipment->importer->name,
    'status' => $this->ticket->status,
    'subject' => $this->ticket->subject,
    'message' => "تم تحديث حالة الشكوى الخاصة بك إلى: {$this->ticket->status}",


];
}
}

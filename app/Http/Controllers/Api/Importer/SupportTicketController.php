<?php

namespace App\Http\Controllers\Api\Importer;

use App\Http\Controllers\Controller;
use App\Models\Shipment;
use App\Models\SupportTicket;
use App\Models\User;
use App\Notifications\NewSupportTicketNotification;
use App\Notifications\updatedSupportTicketNotification;
use Illuminate\Http\Request;


class SupportTicketController extends Controller
{
   public function store(Request $request)
{
    $request->validate([
        'subject' => 'required|string|max:255',
        'shipment_number' => 'nullable|string|exists:shipments,shipment_number',
        'message' => 'required|string',
    ]);

    if ($request->shipment_number) {
        $shipment = Shipment::where('shipment_number', $request->shipment_number)
            ->where('importer_id', $request->user()->id)
            ->first();

        if (!$shipment) {
            return response()->json([
                'message' => 'رقم الشحنة غير صحيح أو غير تابع لك ❌'
            ], 422);
        }
    }

    $ticket = SupportTicket::create([
        'importer_id' => $request->user()->id,
        'subject' => $request->subject,
        'shipment_number' => $request->shipment_number,
        'message' => $request->message,
    ]);

    // إرسال إشعار للإدمن
       $admin = User::where('type', 'admin')->first();

        $admin->notify(new NewSupportTicketNotification($ticket));


    return response()->json([
        'message' => '✅ تم إرسال الشكوى بنجاح',
        'data' => $ticket
    ]);
}

    public function index (Request $request)
    {
        $tickets = SupportTicket::where('importer_id', $request->user()->id)->get();
        return response()->json(['data' => $tickets]);
    }


    // show one ticket
    public function show(Request $request, $id)
    {

        $ticket = SupportTicket::findorfail($id)->where('importer_id', $request->user()->id)->first();
        return response()->json(['data' => $ticket]);
    }

    // update ticket
    public function update(Request $request, $id)
    {
        $ticket = SupportTicket::find($id);

        $validated = $request->validate([
            'message' => 'required|string',
            'subject' => 'required|string',
            'shipment_number' => 'nullable|string|exists:shipments,shipment_number',
        ]);


    if ($request->shipment_number) {
        $shipment = Shipment::where('shipment_number', $request->shipment_number)
            ->where('importer_id', $request->user()->id)
            ->first();

        if (!$shipment) {
            return response()->json([
                'message' => 'رقم الشحنة غير صحيح أو غير تابع لك ❌'
            ], 422);
        }
    }

        $ticket->update([
            'importer_id' => $request->user()->id,
            'subject' => $validated['subject'],
            'shipment_number' => $validated['shipment_number'],
            'message' => $validated['message'],
        ]);

        $admin = User::where('type', 'admin')->first();

        $admin->notify(new updatedSupportTicketNotification($ticket));


        return response()->json([
        'message' => '✅ تم تحديث الشكوى بنجاح',
        'data' => $ticket
    ]);
    }

    // destroy ticket

    public function destroy($id)
    {
        $ticket = SupportTicket::findorfail($id);
        $ticket->delete();
        return response()->json(['message' => 'تم حذف الشكوى بنجاح']);
    }
}
<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\SupportTicket;
use App\Notifications\SupportTicketStatusNotification;
use Illuminate\Http\Request;

class AdminSupportTicketController extends Controller
{
    public function index()
    {
        return response()->json([
            'message' => 'كل الشكاوى',
            'data' => SupportTicket::with('importer', 'shipment')->get()
        ]);
    }

    public function updateStatus(Request $request, $id)
    {
        $validated=$request->validate([
           'status' => 'required|in:pending,reviewd,resolved,closed'
        ]);

        $ticket = SupportTicket::findOrFail($id);
        $ticket->update(['status' => $validated['status']]);

        $ticket->importer->notify(new SupportTicketStatusNotification($ticket));

        return response()->json([
            'message' => 'تم تحديث حالة الشكوى ✅',
            'data' => $ticket
        ]);
    }

    // show one ticket

    public function show(Request $request, $id)
    {
        $ticket = SupportTicket::findorfail($id);
        return response()->json(['data' => $ticket]);
    }

    // destroy ticket

    public function destroy($id)
    {
        $ticket = SupportTicket::findorfail($id);
        $ticket->delete();
        return response()->json(['message' => 'تم حذف الشكوى بنجاح']);
    }
}
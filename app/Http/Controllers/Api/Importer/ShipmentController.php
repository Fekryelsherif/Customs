<?php

// app/Http/Controllers/Api/ShipmentController.php
namespace App\Http\Controllers\Api\Importer;

use App\Http\Controllers\Controller;
use App\Models\Port;
use App\Models\Shipment;
use App\Models\User;
use App\Notifications\ImporterUpdatedReleaseRequestNotification;
use App\Notifications\ImporterUpdatedShipmentNotification;
use App\Notifications\ShipmentNotification;
use App\Traits\LogsActivity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

class ShipmentController extends Controller
{
    use LogsActivity;
    public function index(Request $request)
    {
        $user = $request->user();

        $query = Shipment::with(['port', 'importer']);

        if ($user->type === 'importer') {
            $query->where('importer_id', $user->id);
        }

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        if ($request->has('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('shipment_number', 'like', "%{$request->search}%")
                  ->orWhere('description', 'like', "%{$request->search}%");
            });
        }

        return response()->json($query->latest()->paginate(10));
    }

    public function store(Request $request)
    {
        $request->validate([
            'company_name' => 'required|string|max:100',
            'shipment_number' => 'required|unique:shipments,shipment_number',
            'port_id' => 'required|exists:ports,id',
            'description' => 'required|string',
            'value_usd' => 'required|numeric|min:0',
            'invoice' => 'required|file|mimes:pdf,doc,docx,jpg,png|max:5120',
            'packing_list' => 'required|file|mimes:pdf,doc,docx,jpg,png|max:5120',
        ]);

        $shipment = Shipment::create([
            'company_name' => $request->company_name,
            'shipment_number' => $request->shipment_number,
            'importer_id' => $request->user()->id,
            'port_id' => $request->port_id,
            'description' => $request->description,
            'value_usd' => $request->value_usd,
        ]);

        // حفظ الملفات
        $invoicePath = $request->file('invoice')->storeAs(
            "shipments/{$shipment->id}",
            'invoice.' . $request->file('invoice')->extension(),
            'public'
        );

        $packingListPath = $request->file('packing_list')->storeAs(
            "shipments/{$shipment->id}",
            'packing_list.' . $request->file('packing_list')->extension(),
            'public'
        );

        $shipment->update([
            'invoice_path' => $invoicePath,
            'packing_list_path' => $packingListPath,
        ]);

        $this->logActivity('created', 'shipment', $shipment->id);
        $admins = User::where('type', 'admin')->get();
        Notification::send($admins, new ShipmentNotification("🆕 تم إنشاء شحنة جديدة برقم {$shipment->shipment_number} بواسطة {$request->user()->name}."));

        return response()->json([
            'message' => 'Shipment created successfully',
            'shipment' => $shipment->load('port'),
        ], 201);
    }

    public function show($id)
    {
        $shipment = Shipment::with(['port', 'importer'])->findOrFail($id);
        return response()->json($shipment);
    }

  public function update(Request $request, $id)
{
    $shipment = Shipment::findOrFail($id);

     if (
    $request->user()->type === 'importer' &&
    !in_array($shipment->status, ['pending', 'request_updated'])
) {
    return response()->json(['error' => 'لا يمكن تعديل الطلب بعد مراجعته'], 400);
}

    $request->validate([
        'company_name' => 'sometimes|string|max:100',
        'description' => 'sometimes|string',
        'value_usd' => 'sometimes|numeric|min:0',
        'port_id' => 'sometimes|exists:ports,id',
        'invoice' => 'sometimes|file|mimes:pdf,doc,docx,jpg,jpeg,png|max:5120',
        'packing_list' => 'sometimes|file|mimes:pdf,doc,docx,jpg,jpeg,png|max:5120',
    ]);

    $shipment->fill(
        $request->only(['company_name','description','value_usd','port_id'])
    );

    // ✅ Update invoice file
    if ($request->hasFile('invoice')) {
        if ($shipment->invoice_path && Storage::disk('public')->exists($shipment->invoice_path)) {
            Storage::disk('public')->delete($shipment->invoice_path);
        }

        $ext = $request->file('invoice')->extension();
        $path = $request->file('invoice')->storeAs(
            "shipments/{$shipment->id}",
            "invoice.$ext",
            'public'
        );
        $shipment->invoice_path = $path;
    }

    // ✅ Update packing list file
    if ($request->hasFile('packing_list')) {
        if ($shipment->packing_list_path && Storage::disk('public')->exists($shipment->packing_list_path)) {
            Storage::disk('public')->delete($shipment->packing_list_path);
        }

        $ext = $request->file('packing_list')->extension();
        $path = $request->file('packing_list')->storeAs(
            "shipments/{$shipment->id}",
            "packing_list.$ext",
            'public'
        );
        $shipment->packing_list_path = $path;
    }

    $shipment->save();
    $shipment->refresh(); // ✅ مهم جداً حتى يرجع الملف الجديد بعد التعديل

     $admin = User::where('type', 'admin')->first();

        $admin->notify(
            new ImporterUpdatedShipmentNotification(
                $shipment,
                $request->user()->name
            )
        );

    // Audit Log
    if (method_exists($this, 'logActivity')) {
        $this->logActivity('updated', 'shipment', $shipment->id, [
            'updated_fields' => $request->all()
        ]);
    }

    return response()->json([
        'message' => 'تم تحديث الشحنة بنجاح ✅',
        'shipment' => $shipment
    ]);
}



    public function destroy($id)
    {
        $shipment = Shipment::findOrFail($id);

        if ($shipment->status !== 'pending') {
            return response()->json(['message' => 'Cannot delete non-pending shipment.'], 403);
        }

        $shipment->delete();

        $this->logActivity('deleted', 'shipment', $shipment->id);

        $admins = User::where('type', 'admin')->get();
        Notification::send($admins, new ShipmentNotification("🗑️ تم حذف الشحنة رقم {$shipment->shipment_number}."));
        return response()->json(['message' => 'Shipment deleted successfully']);
    }
}
<?php

namespace App\Http\Controllers\Api\Importer;

use App\Http\Controllers\Controller;
use App\Models\ReleaseRequest;
use Illuminate\Http\Request;

class ImporterPickupController extends Controller
{
    // ✅ عرض كل مواعيد الاستلام
    public function index()
    {
        $importer = auth()->user();

      $appointments = ReleaseRequest::where('importer_id', $importer->id)
        ->whereNotNull('pickup_date')
        ->with('shipment:id,shipment_number') // 👈 دي السطر المهم
        ->select('id', 'shipment_id', 'pickup_date', 'status') // 👈 لازم نجيب shipment_id
        ->latest()
        ->get();

        return response()->json([
            'message' => 'مواعيد الاستلام الخاصة بك ✅',
            'data' => $appointments
        ]);
    }

    // ✅ عرض معاد واحد فقط
    public function show($id)
    {
        $importer = auth()->user();

        $appointment = ReleaseRequest::where('id', $id)
            ->where('importer_id', $importer->id)
            ->whereNotNull('pickup_date')
            ->with('shipment:id,shipment_number') // 👈 دي السطر المهم
            ->select('id', 'shipment_id', 'pickup_date', 'status')
            ->firstOrFail();

        return response()->json([
            'message' => 'تفاصيل الموعد ✅',
            'data' => $appointment
        ]);
    }

    // ✅ حذف الموعد (لو العميل عايز يغيره)
    public function destroy($id)
    {
        $importer = auth()->user();

        $appointment = ReleaseRequest::where('id', $id)
            ->where('importer_id', $importer->id)
            ->firstOrFail();

       $appointment->delete();
        return response()->json([
            'message' => 'تم حذف الموعد ',
        ]);
    }
}

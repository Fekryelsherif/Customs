<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Shipment;
use App\Models\Task;
use App\Models\User;
use App\Notifications\AdminAcceptedNotification;
use App\Notifications\AdminRefusedNotification;
use App\Notifications\AdminRequestUpdatedNotification;
use App\Notifications\AdminRequestUpdatedShipmentNotification;
use App\Notifications\AdminStartedReviewNotification;
use App\Notifications\OfficerFollowUpdateNotification;
use App\Notifications\OfficerFollowUpdateShipmentNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminShipmentReviewController extends Controller
{
    public function reviewShipment(Request $request, $id)
    {
        $request->validate([
            'action' => 'required|in:start,accepted,refused,request_updated,follow_updated',
            'notes' => 'nullable|string',
        ]);

        $shipment = Shipment::findOrFail($id);
        $admin = auth()->user();

        switch ($request->action) {
            case 'start':
                // تحقق إذا كان المدير بدأ المراجعة قبل كده
                $hasStartedBefore = DB::table('audit_logs')
                    ->where('action', 'admin_started_review')
                    ->where('target_type', 'shipment')
                    ->where('target_id', $shipment->id)
                    ->where('user_id', $admin->id)
                    ->exists();

                if (!$hasStartedBefore) {
                    DB::table('audit_logs')->insert([
                        'user_id' => $admin->id,
                        'action' => 'admin_started_review',
                        'target_type' => 'shipment',
                        'target_id' => $shipment->id,
                        'changes' => json_encode(['status' => $shipment->status]),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }

                // لو فيه موظف ماسك الشحنة دي، ابعته له إشعار
                $officerTask = Task::where('taskable_id', $shipment->id)
                    ->where('taskable_type', Shipment::class)
                    ->latest()
                    ->first();

                if ($officerTask) {
                    $officer = User::find($officerTask->assigned_to);
                    if ($officer) {
                        $officer->notify(new AdminStartedReviewNotification($shipment, $admin->name));

                    }
                }

                // تحديث حالة الشحنة إلى review
                $shipment->update(['status' => 'review']);

                // إشعار المستورد بأن الشحنة الآن قيد المراجعة
                $importer = $shipment->importer;
                $importer?->notify(new AdminStartedReviewNotification($shipment, $admin->name));

                break;

            case 'accepted':
                $shipment->update(['status' => 'accepted']);

                // إشعار المستورد بالقبول
                $shipment->importer?->notify(new AdminAcceptedNotification($shipment, $admin->name));

                break;

            case 'refused':
                $shipment->update(['status' => 'refused']);

                // إشعار المستورد بالرفض
                $shipment->importer?->notify(new AdminRefusedNotification($shipment, $admin->name));

                break;

            case 'request_updated':
            // الإدارة تطلب تعديل من المستورد ✅
                $importer = User::find($shipment->importer_id);
                $shipment->update(['status' => 'request_updated']);

                if ($importer) {
                    $importer->notify(new AdminRequestUpdatedShipmentNotification(
                        $shipment,
                        $admin->name,
                        $request->comment
                    ));
                }
                return response()->json(['message' => 'تم إرسال مهمة تحديث للمستورد ✅']);

                break;

            case 'follow_updated':
    // الإدارة تؤكد أن المستورد عدل → الموظف يتابع
                $previousTask = Task::where('taskable_id', $shipment->id)
                    ->where('taskable_type', shipment::class)
                    ->latest()
                    ->first();

                if ($previousTask) {
                    $officer = User::find($previousTask->assigned_to);

                    // إنشاء تاسك جديدة للموظف لمتابعة التحديث
                    Task::create([
                        'assigned_to' => $officer->id,
                        'assigned_by'=> $admin->id,

                        'taskable_type' => Shipment::class,
                        'taskable_id' => $shipment->id,
                        'status' => 'pending',
                        'title' => 'متابعة تحديثات المستورد'
                    ]);

                    // إشعار للموظف
                    $officer->notify(
                        new OfficerFollowUpdateShipmentNotification($shipment, $admin->name)
                    );
                }

                return response()->json(['message' => 'تم إرسال مهمة متابعة للموظف ✅']);


        }

        return response()->json([
            'message' => 'تم إرسال طلب تحديث  .',
            'shipment_status' => $shipment->status,
        ]);
    }
}

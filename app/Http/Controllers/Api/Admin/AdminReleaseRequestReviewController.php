<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\ReleaseRequest;
use App\Models\Task;
use App\Models\User;
use App\Notifications\AdminAcceptedNotification;
use App\Notifications\AdminRefusedNotification;
use App\Notifications\AdminReleaseAcceptedNotification;
use App\Notifications\AdminRequestUpdatedNotification;
use App\Notifications\AdminStartedReviewNotification;
use App\Notifications\OfficerFollowUpdateNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminReleaseRequestReviewController extends Controller
{
    public function reviewReleaseRequest(Request $request, $id)
    {
        $request->validate([
            'action' => 'required|in:start,accepted,refused,request_updated,follow_updated',
            'notes' => 'nullable|string',
            'pickup_date' => 'nullable|date',
        ]);

        $releaseRequest = ReleaseRequest::with('shipment', 'importer')->findOrFail($id);
        $admin = auth()->user();

        switch ($request->action) {
            case 'start':
                // تحقق من هل المدير بدأ المراجعة قبل كده
                $hasStartedBefore = DB::table('audit_logs')
                    ->where('action', 'admin_started_review')
                    ->where('target_type', 'release_request')
                    ->where('target_id', $releaseRequest->id)
                    ->where('user_id', $admin->id)
                    ->exists();

                if (!$hasStartedBefore) {
                    DB::table('audit_logs')->insert([
                        'user_id' => $admin->id,
                        'action' => 'admin_started_review',
                        'target_type' => 'release_request',
                        'target_id' => $releaseRequest->id,
                        'changes' => json_encode(['status' => $releaseRequest->status]),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }

                // لو فيه موظف كان ماسك الطلب، نبعتله إشعار
                $officerTask = Task::where('taskable_id', $releaseRequest->id)
                    ->where('taskable_type', ReleaseRequest::class)
                    ->latest()
                    ->first();

                if ($officerTask) {
                    $officer = User::find($officerTask->assigned_to);
                    if ($officer) {
                        $officer->notify(new AdminStartedReviewNotification($releaseRequest, $admin->name));
                    }
                }

                // تحديث حالة الطلب إلى review
                $releaseRequest->update(['status' => 'review']);
                $releaseRequest->shipment->update(['status' => 'review']);

                // إشعار المستورد أن الطلب قيد المراجعة
                $releaseRequest->importer?->notify(new AdminStartedReviewNotification($releaseRequest, $admin->name));

                break;

            case 'accepted':

                $request->validate([
                    'pickup_date' => 'required|date'
                ]);

                $releaseRequest->update(['status' => 'accepted' ,
                'pickup_date' => $request->pickup_date]);
                $releaseRequest->shipment->update(['status' => 'accepted']);

                $releaseRequest->importer?->notify(new AdminReleaseAcceptedNotification($releaseRequest, $admin->name));

                break;

            case 'refused':
                $releaseRequest->update(['status' => 'refused']);
                $releaseRequest->shipment->update(['status' => 'refused']);

                $releaseRequest->importer?->notify(new AdminRefusedNotification($releaseRequest, $admin->name));

                break;

            case 'request_updated':
            // الإدارة تطلب تعديل من المستورد ✅
                $importer = User::find($releaseRequest->importer_id);
                $releaseRequest->update(['status' => 'request_updated']);

                if ($importer) {
                    $importer->notify(new AdminRequestUpdatedNotification(
                        $releaseRequest,
                        $admin->name,
                        $request->comment
                    ));
                }
                return response()->json(['message' => 'تم إرسال مهمة تحديث للمستورد ✅']);

                break;

        case 'follow_updated':
    // الإدارة تؤكد أن المستورد عدل → الموظف يتابع
            $previousTask = Task::where('taskable_id', $releaseRequest->id)
                ->where('taskable_type', ReleaseRequest::class)
                ->latest()
                ->first();

            if ($previousTask) {
                $officer = User::find($previousTask->assigned_to);

                // إنشاء تاسك جديدة للموظف لمتابعة التحديث
                Task::create([
                    'assigned_to' => $officer->id,
                    'assigned_by'=> $admin->id,

                    'taskable_type' => ReleaseRequest::class,
                    'taskable_id' => $releaseRequest->id,
                    'status' => 'pending',
                    'title' => 'متابعة تحديثات المستورد'
                ]);

                // إشعار للموظف
                $officer->notify(
                    new OfficerFollowUpdateNotification($releaseRequest, $admin->name)
                );
            }

            return response()->json(['message' => 'تم إرسال مهمة متابعة للموظف ✅']);


            }

        return response()->json([
            'message' => 'تم إرسال طلب تحديث  .',
            'release_request_status' => $releaseRequest->status,
        ]);
    }
}
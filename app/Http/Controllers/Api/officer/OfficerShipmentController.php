<?php

namespace App\Http\Controllers\Api\officer;

use App\Http\Controllers\Controller;
use App\Models\Shipment;
use App\Models\Task;
use App\Models\User;
use App\Notifications\OfficerAcceptedNotification;
use App\Notifications\OfficerRefusedNotification;
use App\Notifications\OfficerRequestedUpdateNotification;
use App\Notifications\OfficerStartedReviewNotification;
use App\Notifications\ReleaseRequestUpdateRequestedNotification;
use App\Notifications\ShipmentAcceptedNotification;
use App\Notifications\ShipmentRefusedNotification;
use App\Notifications\ShipmentUpdatedByOfficerNotification;
use App\Traits\ChecksTaskAssignment;
use App\Traits\HasTasks;
use App\Traits\LogsActivity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;

class OfficerShipmentController extends Controller
{
    use LogsActivity, ChecksTaskAssignment, HasTasks;

    public function reviewShipment(Request $request, $id)
    {
        $shipment = Shipment::findOrFail($id);
        $user = $request->user();

        // تأكد أن في مهمة مرتبطة بالموظف والشحنة دي
        $task = Task::where('assigned_to', $user->id)
            ->where('taskable_type', 'App\\Models\\Shipment')
            ->where('taskable_id', $shipment->id)
            ->first();
        if (!$task) {
            return response()->json(['message' => 'لا توجد مهمة مخصصة لك لمراجعة هذه الشحنة'], 403);
        }

        $request->validate([
            'action' => 'required|in:start,request_update,accepted,refused',
            'comment' => 'nullable|string|max:800'
        ]);

        switch ($request->action) {
            case 'start':
                $task->update(['status' => 'in_progress']);
                $admins = User::where('type', 'admin')->first();
                Notification::send($admins, new OfficerStartedReviewNotification($shipment, $user->name));

                $this->logActivity('task_started', 'shipment', $shipment->id);
                return response()->json(['message' => 'تم بدء مراجعة الشحنة.']);

            case 'request_update':

                $admins = User::where('type', 'admin')->first();

                $this->createTask($admins->id, Shipment::class, $shipment->id, 'request_update');

                Notification::send($admins, new OfficerRequestedUpdateNotification(
                    $shipment,  // أو $releaseRequest
                    $request->comment,
                    $user->name
                ));

                $this->logActivity('update_requested', 'shipment', $shipment->id, [
                    'comment' => $request->comment,
                    'task_id' => $task->id
                ]);

                return response()->json(['message' => 'تم إرسال طلب التحديث إلى الإدارة.']);

                $this->logActivity('update_requested', 'shipment', $shipment->id, [
                    'comment' => $request->comment, 'task_id' => $task->id
                ]);
                return response()->json(['message' => 'تم إرسال طلب تحديث إلى الادارة.']);

            case 'accepted':

                $task->update(['status' => 'completed']);

                $admins = User::where('type', 'admin')->first();

                $this->createTask($admins->id, Shipment::class, $shipment->id, 'accepted');

                 Notification::send($admins, new OfficerAcceptedNotification($shipment, $user->name));

                $this->logActivity('accepted', 'shipment', $shipment->id, ['task_id' => $task->id]);
                return response()->json(['message' => 'تم طلب تحديث المستندات ✅']);

            case 'refused':
                $request->validate(['comment' => 'required|string|max:1000']);

                $task->update(['status' => 'cancelled']);

                $admins = User::where('type', 'admin')->first();


                $this->createTask($admins->id, Shipment::class, $shipment->id, 'refused');

                Notification::send($admins, new OfficerRefusedNotification($shipment, $user->name, $request->comment));

                $this->logActivity('refused', 'shipment', $shipment->id, [
                    'reason' => $request->comment,
                    'task_id' => $task->id
                ]);

                return response()->json(['message' => 'تم رفض الشحنة وإرسال تقرير للإدارة.']);
        }
    }
}

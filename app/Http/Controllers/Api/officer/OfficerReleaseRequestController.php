<?php

namespace App\Http\Controllers\Api\officer;

use App\Http\Controllers\Controller;
use App\Models\ReleaseRequest;
use App\Models\Task;
use App\Models\User;
use App\Notifications\OfficerAcceptedNotification;
use App\Notifications\OfficerRefusedNotification;
use App\Notifications\OfficerRequestedUpdateNotification;
use App\Notifications\OfficerStartedReviewNotification;
use App\Notifications\ReleaseRequestAcceptedNotification;
use App\Notifications\ReleaseRequestRefusedNotification;
use App\Notifications\ReleaseRequestUpdateRequestedNotification;
use App\Traits\ChecksTaskAssignment;
use App\Traits\HasTasks;
use App\Traits\LogsActivity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;

class OfficerReleaseRequestController extends Controller
{
    use LogsActivity, ChecksTaskAssignment, HasTasks;

    public function reviewReleaseRequest(Request $request, $id)
    {
        $releaseRequest = ReleaseRequest::with('shipment', 'importer')->findOrFail($id);
        $user = $request->user();

        // تحقق من وجود مهمة للموظف مرتبطة بطلب الإفراج
        $task = Task::where('assigned_to', $user->id)
            ->where('taskable_type', 'App\\Models\\ReleaseRequest')
            ->where('taskable_id', $releaseRequest->id)
            ->first();
        if (!$task) {
            return response()->json(['message' => 'لا توجد مهمة مخصصة لك لمراجعة هذا الطلب'], 403);
        }

        $request->validate([
            'action' => 'required|in:start,request_updated,accepted,refused',
            'comment' => 'nullable|string|max:800'
        ]);

        switch ($request->action) {
            case 'start':
                $task->update(['status' => 'in_progress']);
                $admins = User::where('type', 'admin')->first();
                Notification::send($admins, new OfficerStartedReviewNotification($releaseRequest, $user->name));

                $this->logActivity('task_started', 'release_request', $releaseRequest->id);
                return response()->json(['message' => 'تم بدء مراجعة طلب الإفراج.']);

            case 'request_updated':
                $admins = User::where('type', 'admin')->get();

            foreach ($admins as $admin) {
                $this->createTask($admin->id, ReleaseRequest::class, $releaseRequest->id, 'request_update');
            }

                Notification::send($admins, new OfficerRequestedUpdateNotification(
                    $releaseRequest,
                    $request->comment,
                    $user->name
                ));

                $this->logActivity('update_requested', 'release_request', $releaseRequest->id, [
                    'comment' => $request->comment,
                    'task_id' => $task->id
                ]);

                return response()->json(['message' => 'تم إرسال طلب التحديث إلى الإدارة.']);

            case 'accepted':
                // تأكد أن الشحنة مقبولة أولًا
                if ($releaseRequest->shipment->status !== 'accepted') {
                    return response()->json(['message' => 'لا يمكن قبول طلب الإفراج قبل قبول الشحنة أولاً.'], 422);
                }


                $task->update(['status' => 'completed']);

                $admins = User::where('type', 'admin')->first();

                $this->createTask($admins->id, ReleaseRequest::class, $releaseRequest->id, 'accepted');

                Notification::send($admins, new OfficerAcceptedNotification($releaseRequest, $user->name));

                $this->logActivity('accepted', 'release_request', $releaseRequest->id, ['task_id' => $task->id]);
                return response()->json(['message' => 'تم قبول طلب الإفراج وإصدار الشحنة.']);

            case 'refused':
                $request->validate(['comment' => 'required|string|max:1000']);
                $task->update(['status' => 'cancelled']);

                $admins = User::where('type', 'admin')->first();

                $this->createTask($admins->id, ReleaseRequest::class, $releaseRequest->id, 'refused');

                Notification::send($admins, new OfficerRefusedNotification($releaseRequest, $user->name, $request->comment));

                $this->logActivity('refused', 'release_request', $releaseRequest->id, [
                    'reason' => $request->comment,
                    'task_id' => $task->id
                ]);

                return response()->json(['message' => 'تم رفض طلب الإفراج وإرسال تقرير للإدارة.']);
        }
    }
}

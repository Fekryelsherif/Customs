<?php
namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\Request;

class TaskController extends Controller
{
    public function index()
    {
        // يشوف كل المهام
        return Task::with(['assigner', 'assignee', 'taskable'])->latest()->get();
    }

   public function store(Request $request)
{
    $validated = $request->validate([
        'assigned_to' => 'required|exists:users,id',
        'taskable_type' => 'required|string|in:shipment,release_request,general',
        'taskable_id' => 'required_if:taskable_type,!=,general|integer',
        'notes' => 'nullable|string'
    ]);

    //  🧠 هنا نترجم النوع المرسل من الفرونت إلى الكلاس الفعلي
    $typeMap = [
        'shipment' => \App\Models\Shipment::class,
        'release_request' => \App\Models\ReleaseRequest::class,
        'general' => null, // مهمة عامة
    ];

    $validated['taskable_type'] = $typeMap[$validated['taskable_type']] ?? null;

    $task = Task::create([
        'assigned_by' => auth()->id(),
        'assigned_to' => $validated['assigned_to'],
        'taskable_type' => $validated['taskable_type'],
        'taskable_id' => $validated['taskable_id'] ?? null,
        'notes' => $validated['notes'] ?? null,
        'status' => 'assigned',
        'created_by' => auth()->id()
    ]);

    // 🔔 إرسال إشعار
    $assignee = User::find($validated['assigned_to']);
    $assignee->notify(new \App\Notifications\TaskAssignedNotification($task));

    // 🧾 تسجيل log
    if (method_exists($this, 'logActivity')) {
        $this->logActivity('assigned', 'task', $task->id, [
            'assigned_to' => $assignee->name,
        ]);
    }

    return response()->json([
        'message' => 'تم تعيين المهمة بنجاح ✅',
        'task' => $task
    ]);
}

    public function update(Request $request, $id)
{
    $task = Task::findOrFail($id);

    // تحقق من أن المستخدم هو الأدمن
    if (auth()->user()->type !== 'admin') {
        return response()->json(['message' => 'غير مصرح لك بتعديل هذه المهمة'], 403);
    }

    // Validation
    $validated = $request->validate([
        'assigned_to' => 'sometimes|exists:users,id',
        'status' => 'sometimes|string|in:assigned,in_progress,completed',
        'notes' => 'nullable|string',
    ]);

    $oldData = $task->toArray(); // لتسجيل الـ Log قبل التحديث

    // تحديث القيم
    if (isset($validated['assigned_to'])) {
        $task->assigned_to = $validated['assigned_to'];
    }
    if (isset($validated['status'])) {
        $task->status = $validated['status'];
    }
    if (isset($validated['notes'])) {
        $task->notes = $validated['notes'];
    }

    $task->save();

    // تحميل العلاقات بعد التحديث
    $task->load(['assigner', 'assignee', 'taskable']);

    // إرسال إشعار لو الموظف اتغير
    if (isset($validated['assigned_to'])) {
        $newAssignee = $task->assignee;
        $newAssignee->notify(new \App\Notifications\TaskUpdatedNotification($task));
    }

    // تسجيل الـ Audit Log
    if (method_exists($this, 'logActivity')) {
        $changes = [
            'old' => $oldData,
            'new' => $task->only(['assigned_to', 'status', 'notes'])
        ];
        $this->logActivity('updated', 'task', $task->id, $changes);
    }

    return response()->json([
        'message' => 'تم تحديث المهمة بنجاح ✅',
        'task' => $task
    ]);
}


    public function show($id)
    {
        $task = Task::with(['assigner', 'assignee', 'taskable'])->findOrFail($id);
        return response()->json($task);
    }

    public function destroy($id)
    {
        $task = Task::findOrFail($id);
        $task->delete();

        return response()->json(['message' => 'تم حذف المهمة بنجاح ❌']);
    }
}

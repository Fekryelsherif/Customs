<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Task;
use Illuminate\Http\Request;

class TasksController extends Controller
{
    /**
     * 🧾 عرض جميع المهام المخصصة للمستخدم الحالي (سواء مدير أو موظف)
     */
    public function myTasks(Request $request)
    {
        $user = $request->user();

        $tasks = Task::with('taskable')
            ->where('assigned_to', $user->id)
            ->latest()
            ->get();

        return response()->json([
            'message' => 'تم جلب جميع المهام الخاصة بك بنجاح ✅',
            'tasks' => $tasks
        ]);
    }

    /**
     * 🎯 عرض مهمة واحدة بالتفاصيل
     */
    public function show(Request $request, $id)
{
    $user = $request->user();

    $task = Task::with('taskable')
        ->where(function ($q) use ($user) {
            $q->where('assigned_to', $user->id)
              ->orWhere('created_by', $user->id)
              ->orWhere('assigned_by', $user->id); // لو المرسل أو المنشئ
        })
        ->where('id', $id)
        ->first();

    if (!$task) {
        return response()->json([
            'message' => '❌ لا توجد مهمة بهذا الرقم تخصك أو تم حذفها.',
        ], 404);
    }

    $role = $task->assigned_to == $user->id ? '📩 مستلم' : '📤 مُرسِل';

    return response()->json([
        'message' => "تم جلب تفاصيل المهمة ($role) بنجاح ✅",
        'task' => $task
    ]);
}


    /**
     * 📨 عرض المهام اللي أنشأها المستخدم (هو اللي بعتها)
     */
   public function createdTasks(Request $request)
    {
        $user = $request->user();

        $tasks = Task::with(['taskable', 'assignee'])
            ->where('created_by', $user->id)
            ->latest()
            ->get();

        if ($tasks->isEmpty()) {
            return response()->json([
                'message' => '❌ لا توجد مهام أنشأتها حتى الآن.'
            ], 404);
        }

        return response()->json([
            'message' => '✅ تم جلب جميع المهام التي أنشأتها بنجاح.',
            'tasks' => $tasks
        ]);
    }

}

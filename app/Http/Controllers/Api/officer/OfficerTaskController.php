<?php

namespace App\Http\Controllers\Api\officer;

use App\Http\Controllers\Controller;
use App\Models\Task;
use Illuminate\Http\Request;

class OfficerTaskController extends Controller
{
    /**
     * 🔹 عرض كل المهام الخاصة بالموظف الحالي
     */
    public function index(Request $request)
    {
        $user = $request->user();

        $tasks = Task::where('assigned_to', $user->id)
            ->with('taskable')
            ->latest()
            ->get();

        return response()->json([
            'message' => 'تم جلب المهام الخاصة بك بنجاح ✅',
            'tasks' => $tasks
        ]);
    }

    /**
     * 🔹 عرض مهمة واحدة (تفاصيلها)
     */
    public function show($id, Request $request)
    {
        $user = $request->user();

        $task = Task::with('taskable')
            ->where('assigned_to', $user->id)
            ->findOrFail($id);

        return response()->json([
            'message' => 'تم جلب تفاصيل المهمة بنجاح ✅',
            'task' => $task
        ]);
    }
}
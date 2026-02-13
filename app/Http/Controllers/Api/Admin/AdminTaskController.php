<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Task;
use Illuminate\Http\Request;

class AdminTaskController extends Controller
{
    /**
     * 🔹 عرض جميع المهام الخاصة بالمدير
     */
    public function index(Request $request)
    {
        $admin = $request->user();

        // لو المدير العام، ممكن يشوف الكل
        if ($admin->type === 'admin') {
            $tasks = Task::with(['taskable'])->latest()->get();
        } else {
            // المدير العادي يشوف بس اللي موجهاله
            $tasks = Task::where('assigned_to', $admin->id)
                ->with(['taskable'])
                ->latest()
                ->get();
        }

        return response()->json([
            'tasks' => $tasks
        ]);
    }

    /**
     * 🔹 عرض تفاصيل مهمة معينة
     */
   public function show($id)
{
    $user = auth()->user();

    $task = Task::with('taskable')
        ->where('assigned_to', $user->id)
        ->findOrFail($id);

    return response()->json([
        'message' => 'تم جلب تفاصيل المهمة بنجاح ✅',
        'task' => $task
    ]);
}

}

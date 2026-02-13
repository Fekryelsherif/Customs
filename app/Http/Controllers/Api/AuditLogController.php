<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    // ✅ عرض كل السجلات
    public function index(Request $request)
    {
        $logs = AuditLog::with('user')
            ->when($request->target_type, fn($q) => $q->where('target_type', $request->target_type))
            ->when($request->from && $request->to, fn($q) => $q->whereBetween('created_at', [$request->from, $request->to]))
            ->latest()
            ->get();

        return response()->json(['data' => $logs]);
    }

    // ✅ عرض Log واحد فقط
    public function show($id)
    {
        $log = AuditLog::with('user')->findOrFail($id);

        return response()->json([
            'message' => 'تم جلب السجل بنجاح ✅',
            'data' => $log
        ]);
    }

    // ✅ حذف سجل
    public function destroy($id)
    {
        $log = AuditLog::findOrFail($id);
        $log->delete();

        return response()->json([
            'message' => 'تم حذف السجل بنجاح 🗑️'
        ]);
    }

    // ✅ البحث الشامل بما فيهم اسم المستخدم
    public function search(Request $request)
    {
        $request->validate([
            'created_at' => 'nullable|date',
            'updated_at' => 'nullable|date',
            'action' => 'nullable|string',
            'target_type' => 'nullable|string',
            'user_name' => 'nullable|string'
        ]);

        $logs = AuditLog::query();

        // البحث بتاريخ الإنشاء
        if ($request->created_at) {
            $logs->whereDate('created_at', $request->created_at);
        }

        // البحث بتاريخ آخر تعديل
        if ($request->updated_at) {
            $logs->whereDate('updated_at', $request->updated_at);
        }

        // البحث بالـ action + target_type
        if ($request->action && $request->target_type) {
            $logs->where('action', $request->action)
                 ->where('target_type', $request->target_type);
        }

        // ✅ البحث باسم المستخدم عبر relationship
        if ($request->user_name) {
            $logs->whereHas('user', function ($q) use ($request) {
                $q->where('user_name', 'LIKE', "%{$request->user_name}%");

            });
        }

        $results = $logs->with('user')->latest()->get();

        return response()->json([
            'message' => 'نتيجة البحث ✅',
            'data' => $results
        ]);
    }
}
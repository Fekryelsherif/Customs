<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    /**
     * 📊 عرض عدد كل الإشعارات + عدد الغير مقروءة
     */
    public function count(Request $request)
    {
        $user = $request->user();

        return response()->json([
            'total' => $user->notifications()->count(),
            'unread' => $user->unreadNotifications()->count(),
        ]);
    }

    /**
     * 📨 عرض جميع الإشعارات الغير مقروءة
     */
    public function unread(Request $request)
    {
        $user = $request->user();

        return response()->json([
            'message' => 'قائمة الإشعارات الغير مقروءة ✅',
            'notifications' => $user->unreadNotifications,
        ]);
    }

    /**
     * 📬 عرض كل الإشعارات (المقروءة + الغير مقروءة)
     */
    public function all(Request $request)
    {
        $user = $request->user();

        return response()->json([
            'message' => 'جميع الإشعارات الخاصة بك ✅',
            'notifications' => $user->notifications()->latest()->get(),
        ]);
    }

    /**
     * 👁️ عرض إشعار واحد بالتفصيل
     */
    public function show(Request $request, $id)
    {
        $user = $request->user();
        $notification = $user->notifications()->where('id', $id)->first();

        if (!$notification) {
            return response()->json(['message' => '❌ الإشعار غير موجود.'], 404);
        }

        return response()->json([
            'message' => 'تفاصيل الإشعار ✅',
            'notification' => $notification
        ]);
    }

    /**
     * ✅ تعليم إشعار واحد كمقروء
     */
    public function markAsRead(Request $request, $id)
    {
        $user = $request->user();
        $notification = $user->unreadNotifications()->where('id', $id)->first();

        if (!$notification) {
            return response()->json(['message' => '❌ الإشعار غير موجود أو تمت قراءته مسبقاً.'], 404);
        }

        $notification->markAsRead();

        return response()->json(['message' => 'تم تعليم الإشعار كمقروء ✅']);
    }

    /**
     * 📘 تعليم جميع الإشعارات كمقروءة
     */
    public function markAllAsRead(Request $request)
    {
        $user = $request->user();
        $user->unreadNotifications->markAsRead();

        return response()->json(['message' => 'تم تعليم كل الإشعارات كمقروءة ✅']);
    }
}

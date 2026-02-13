<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class ProfileController extends Controller
{
    /**
     * 👤 عرض ملف المستخدم الحالي (حسب التوكن)
     */
    public function show(Request $request)
    {
        $user = $request->user()
            ->makeHidden(['remember_token', 'created_at', 'updated_at']);

        return response()->json([
            'message' => 'تم جلب بيانات الملف الشخصي بنجاح ✅',
            'user' => $user
        ]);
    }

    /**
     * ✏️ تحديث بيانات المستخدم الحالي
     */
    public function update(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => 'sometimes|string|max:100',
            'user_name' => 'sometimes|string|max:100|unique:users,user_name,' . $user->id,
            'password' => 'nullable|min:6|confirmed',
        ]);

        $validated = collect($validated)->except('type')->toArray();

        if (!empty($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        } else {
            unset($validated['password']);
        }

        $user->update($validated);

        return response()->json([
            'message' => 'تم تحديث الملف الشخصي بنجاح ✅',
            'user' => $user->makeHidden(['remember_token', 'created_at', 'updated_at']),
        ]);
    }

    /**
     * 🗑️ حذف حساب المستخدم الحالي
     */
    public function destroy(Request $request)
    {
        $user = $request->user();

        $user->delete();

        return response()->json([
            'message' => 'تم حذف الحساب نهائيًا 🚫'
        ]);
    }
}
<?php

namespace App\Http\Controllers\Api\officer;

use App\Traits\LogsActivity;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class OfficerController extends Controller
{
    use LogsActivity;

    // ✅ عرض جميع الموظفين
    public function index()
    {
        $officers = User::where('type', 'officer')->get();
        return response()->json($officers);
    }

    // ✅ عرض موظف واحد
    public function show($id)
    {
        $officer = User::where('type', 'officer')->findOrFail($id);
        return response()->json($officer);
    }

    // ✅ إنشاء موظف جديد (Admin فقط)
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:50',
            'user_name' => 'required|string|unique:users,user_name',
            'password' => 'required|min:6|confirmed',
        ]);

        $officer = User::create([
            'name' => $request->name,
            'user_name' => $request->user_name,
            'password' => Hash::make($request->password),
            'type' => 'officer'
        ]);

        $this->logActivity('created', 'officer', $officer->id);

        return response()->json([
            'message' => '✅ تم إنشاء الموظف بنجاح',
            'officer' => $officer
        ], 201);
    }

    // ✅ تحديث بيانات موظف
    public function update(Request $request, $id)
    {
        $officer = User::where('type', 'officer')->findOrFail($id);

        $request->validate([
            'name' => 'sometimes|string|max:50',
            'user_name' => 'sometimes|string|unique:users,user_name,' . $officer->id,
            'password' => 'nullable|min:6|confirmed',
        ]);

        $officer->update([
            'name' => $request->name ?? $officer->name,
            'user_name' => $request->user_name ?? $officer->user_name,
            'password' => $request->password ? Hash::make($request->password) : $officer->password,
        ]);

        $this->logActivity('updated', 'officer', $officer->id, ['updated_fields' => $request->all()]);

        return response()->json(['message' => '✅ تم تحديث بيانات الموظف بنجاح', 'officer' => $officer]);
    }

    // ✅ حذف موظف
    public function destroy($id)
    {
        $officer = User::where('type', 'officer')->findOrFail($id);
        $this->logActivity('deleted', 'officer', $officer->id);
        $officer->delete();

        return response()->json(['message' => '🗑️ تم حذف الموظف بنجاح']);
    }
}

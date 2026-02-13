<?php

namespace App\Http\Controllers\Api\Importer;
use App\Traits\LogsActivity;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class ImporterController extends Controller
{
    use LogsActivity;
    // ✅ عرض جميع المستوردين
    public function index()
    {
        $importers = User::where('type', 'importer')->get();
        return response()->json($importers);
    }

    // ✅ عرض مستورد واحد
    public function show($id)
    {
        $importer = User::where('type', 'importer')->findOrFail($id);
        return response()->json($importer);
    }

    // ✅ إنشاء مستورد جديد
    public function store(Request $request)
    {
        $request->validate([

            'name' => 'required|string|max:50',
            'user_name' => 'required|string|unique:users,user_name',
            'password' => 'required|min:6|confirmed',
        ]);

        $importer = User::create([
            'name' => $request->name,
            'user_name' => $request->user_name,
            'password' => Hash::make($request->password),
            'type' => 'importer'
        ]);

        $this->logActivity('create', 'importer', $importer->id);

        return response()->json([
            'message' => '✅ تم إنشاء المستورد بنجاح',
            'importer' => $importer
        ], 201);
    }

    // ✅ تحديث مستورد
    public function update(Request $request, $id)
    {
        $importer = User::where('type', 'importer')->findOrFail($id);

        $request->validate([
            'name' => 'sometimes|string|max:50',
            'user_name' => 'sometimes|string|unique:users,user_name,' . $importer->id,
            'password' => 'nullable|min:6|confirmed',
        ]);

        $importer->update([
            'name' => $request->name ?? $importer->name,
            'user_name' => $request->user_name ?? $importer->user_name,
            'password' => $request->password ? Hash::make($request->password) : $importer->password,
        ]);

        $this->logActivity('update', 'importer', $importer->id,['update_files' => $request->all()]);
        return response()->json(['message' => '✅ تم تحديث بيانات المستورد بنجاح', 'importer' => $importer]);
    }

    // ✅ حذف مستورد
    public function destroy($id)
    {
        $importer = User::where('type', 'importer')->findOrFail($id);
        $this->logActivity('delete', 'importer', $importer->id);

        $importer->delete();

        $this->logActivity('delete', 'importer', $importer->id);

        return response()->json(['message' => '🗑️ تم حذف المستورد بنجاح']);
    }
}
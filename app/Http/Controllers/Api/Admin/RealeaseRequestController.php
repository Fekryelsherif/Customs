<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\ReleaseRequest;
use App\Models\Shipment;
use App\Models\User;
use App\Notifications\ImporterUpdatedReleaseRequestNotification;
use App\Notifications\ShipmentNotification;
use App\Traits\LogsActivity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

class RealeaseRequestController extends Controller
{
    use LogsActivity;

    // ✅ عرض جميع الطلبات
    public function index()
    {
        $user = auth()->user();

        $query = ReleaseRequest::with(['shipment', 'importer'])->latest();

        if ($user->type === 'importer') {
            $query->where('importer_id', $user->id);
        }

        $requests = $query->get();
        return response()->json($requests);
    }

    // ✅ عرض طلب واحد
    public function show($id)
    {
        $user = auth()->user();
        $release = ReleaseRequest::with(['shipment', 'importer'])->findOrFail($id);

        if ($user->type === 'importer' && $release->importer_id !== $user->id) {
            return response()->json(['error' => 'غير مصرح لك بعرض هذا الطلب'], 403);
        }

        return response()->json($release);
    }

    // ✅ إنشاء طلب إفراج (importer أو admin)
    public function store(Request $request)
    {
        $request->validate([
            'shipment_id' => 'required|exists:shipments,id',
            'description' => 'required|string',
            'document' => 'required|file|mimes:pdf,doc,docx,jpg,png|max:5120',
        ]);

        $user = $request->user();
        $shipment = Shipment::findOrFail($request->shipment_id);

        // importer لا يقدر يضيف لغير شحناته
        if ($user->type === 'importer' && $shipment->importer_id !== $user->id) {
            return response()->json(['error' => 'غير مصرح لك بإنشاء طلب لهذه الشحنة'], 403);
        }

        $path = $request->file('document')->store("release_requests/{$shipment->id}", 'public');

        $release = ReleaseRequest::create([
            'shipment_id' => $shipment->id,
            'importer_id' => $user->type === 'importer' ? $user->id : $shipment->importer_id,
            'description' => $request->description,
            'document_path' => $path,
        ]);

        $this->logActivity('created', 'release_request', $release->id);

        // إشعار للأدمن لو المستورد هو اللي أنشأ الطلب
        if ($user->type === 'importer') {
            $admins = User::where('type', 'admin')->get();
            Notification::send($admins, new ShipmentNotification("📦 طلب إفراج جديد من {$user->name} عن الشحنة رقم {$shipment->shipment_number}"));
        }

        return response()->json([
            'message' => 'تم إنشاء طلب الإفراج بنجاح',
            'release_request' => $release,
        ], 201);
    }

    // ✅ تعديل طلب الإفراج (importer قبل القبول فقط، أو admin في أي وقت)

public function update(Request $request, $id)
{
    $release = ReleaseRequest::findOrFail($id);
    $user = auth()->user();

    // تحقق من أن المستخدم هو صاحب الطلب لو كان مستورد
    if ($user->type === 'importer' && $release->importer_id !== $user->id) {
        return response()->json(['error' => 'غير مصرح لك بتعديل هذا الطلب'], 403);
    }

   if (
    $user->type === 'importer' &&
    !in_array($release->status, ['pending', 'request_updated'])
) {
    return response()->json(['error' => 'لا يمكن تعديل الطلب بعد مراجعته'], 400);
}

    // التحقق من البيانات
    $request->validate([
        'description' => 'sometimes|string|max:1000',
        'document' => 'sometimes|file|mimes:pdf,doc,docx,jpg,jpeg,png|max:5120',
        'status' => 'sometimes|in:pending,accepted,refused,request_update', // admin only
    ]);

    // ✅ تحديث الملف لو تم رفع جديد
    if ($request->hasFile('document')) {
        // احذف الملف القديم لو موجود
        if ($release->document_path && Storage::disk('public')->exists($release->document_path)) {
            Storage::disk('public')->delete($release->document_path);
        }

        // احفظ الملف الجديد بنفس اسم ثابت
        $ext = $request->file('document')->extension();
        $filename = "document.$ext";
        $path = $request->file('document')->storeAs(
            "release_requests/{$release->shipment_id}",
            $filename,
            'public'
        );

        // خزّن المسار الجديد في قاعدة البيانات
        $release->document_path = $path;
    }

    // ✅ تحديث الوصف
    if ($request->has('description')) {
        $release->description = $request->description;
    }

    // ✅ لو المستخدم admin يقدر يغير الحالة
    if ($user->type === 'admin' && $request->filled('status')) {
        $release->status = $request->status;
    }

    $release->save();
    $release->refresh(); // ضروري علشان يرجع آخر نسخة بعد التعديل

    // ✅ إشعار لكل الأدمنز
    $admin = User::where('type', 'admin')->first();

        $admin->notify(
            new ImporterUpdatedReleaseRequestNotification(
                $release,
                $user->name
            )
        );

    // ✅ سجل في الـ Audit Log لو الدالة موجودة
    if (method_exists($this, 'logActivity')) {
        $this->logActivity('updated', 'release_request', $release->id, [
            'updated_fields' => $request->all()
        ]);
    }

    return response()->json([
        'message' => 'تم تحديث طلب الإفراج بنجاح ✅',
        'release_request' => $release
    ]);
}

    // ✅ حذف طلب (importer فقط لو pending أو admin في أي وقت)
    public function destroy($id)
    {
        $release = ReleaseRequest::findOrFail($id);
        $user = auth()->user();

        if ($user->type === 'importer' && $release->importer_id !== $user->id) {
            return response()->json(['error' => 'غير مصرح لك بحذف هذا الطلب'], 403);
        }

        if ($user->type === 'importer' && $release->status !== 'pending') {
            return response()->json(['error' => 'لا يمكن حذف الطلب بعد مراجعته'], 400);
        }

        Storage::disk('public')->delete($release->document_path);
        $release->delete();

        $this->logActivity('deleted', 'release_request', $release->id);

        return response()->json(['message' => 'تم حذف الطلب بنجاح']);
    }

    // ✅ قبول أو رفض الطلب (admin فقط)
    public function changeStatus($id, $status)
    {
        $release = ReleaseRequest::findOrFail($id);
        $user = auth()->user();

        if ($user->type !== 'admin') {
            return response()->json(['error' => 'غير مصرح لك بتغيير الحالة'], 403);
        }

        if (!in_array($status, ['accepted', 'refused'])) {
            return response()->json(['error' => 'الحالة غير صحيحة'], 400);
        }

        $release->update(['status' => $status]);
        $release->shipment->update(['status' => $status]);

        $this->logActivity('status_changed', 'release_request', $release->id, ['status' => $status]);

        $importer = $release->importer;
        $statusText = $status === 'accepted' ? '✅ تم قبول' : '❌ تم رفض';
        Notification::send($importer, new ShipmentNotification("{$statusText} طلب الإفراج عن الشحنة رقم {$release->shipment->shipment_number}"));

        return response()->json(['message' => "تم {$statusText} الطلب"]);
    }
}

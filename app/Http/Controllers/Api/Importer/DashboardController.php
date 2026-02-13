<?php

namespace App\Http\Controllers\Api\Importer;

use App\Http\Controllers\Controller;
use App\Models\Shipment;
use App\Models\ReleaseRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;
use Barryvdh\DomPDF\Facade\Pdf;

class DashboardController extends Controller
{
    /**
     * 🔍 البحث في الشحنات
     */
    public function searchShipments(Request $request)
    {
        // ✅ اختبار 1: هل الـ Request جاي فعلاً ومعاه shipment_number ؟
    //dd($request->shipment_number);

    // ✅ اختبار 2: هل الداتا في الداتابيز محفوظة صح؟
    //dd(\App\Models\Shipment::first()->shipment_number);
        $user = $request->user();

        $query = Shipment::where('importer_id', $user->id);
        if ($request->filled('shipment_number')) {
            $query->whereRaw("LOWER(shipment_number) LIKE ?", ['%' . strtolower(trim($request->shipment_number)) . '%']);
        }

        if ($request->filled('description')) {
            $query->whereRaw("LOWER(description) LIKE ?", ['%' . strtolower(trim($request->description)) . '%']);
        }

        return response()->json([
            'message' => 'نتائج البحث عن الشحنات',
            'data' => $query->latest()->get()
        ]);
    }

    /**
     * 🔍 البحث في طلبات الإفراج
     */
    public function searchReleases(Request $request)
{
    $importer = auth()->user(); // المستورد الحالي

    $q = ReleaseRequest::with(['importer:id,name', 'shipment:id,shipment_number'])
        ->where('importer_id', $importer->id); // 🔒 أهم شرط

    // ✅ بحث بالوصف
    if ($request->filled('description')) {
        $val = trim($request->description);
        $q->whereRaw("LOWER(description) LIKE ?", ['%' . mb_strtolower($val) . '%']);
    }

    // ✅ بحث برقم الشحنة + التأكد إنها تخص نفس المستورد
    if ($request->filled('shipment_number')) {
        $val = trim($request->shipment_number);
        $q->whereHas('shipment', function ($qq) use ($val) {
            $qq->whereRaw("LOWER(shipment_number) LIKE ?", ['%' . mb_strtolower($val) . '%']);
        });
    }

    $results = $q->latest()->get();

    return response()->json([
        'message' => 'نتائج البحث عن طلبات الإفراج',
        'data' => $results->map(function ($r) {
            return [
                'id' => $r->id,
                'shipment_number' => $r->shipment->shipment_number ?? null,
                'description' => $r->description,
                'status' => $r->status,
                'pickup_date' => $r->pickup_date,
                'created_at' => $r->created_at,
            ];
        })
    ]);
}



    public function filterShipments(Request $request)
{
    $request->validate([
        'status' => 'nullable|in:pending,review,accepted,refused,start,request_update'
    ]);

    $query = Shipment::where('importer_id', $request->user()->id);

    // ✅ لو status موجود → فلتر
    if ($request->filled('status')) {
        $query->where('status', $request->status);
    }

    // ✅ كل الحالات لو مفيش status
    $shipments = $query->latest()->get();

    return response()->json([
        'message' => 'تم جلب الشحنات بنجاح ✅',
        'data' => $shipments
    ], 200);
}

//  public function filterShipments(Request $request)
//     {
//         $status = $request->status ?? null;
//         $q = Shipment::with('importer')->when($status, fn($q) => $q->where('status', $status));
//         $shipments = $q->latest()->get()->each(fn($s) => $this->attachShipmentUrls($s));
//         return response()->json(['message' => 'Filtered shipments', 'data' => $shipments]);
//     }


    /**
     * 🎯 فلترة الإفراجات حسب الحالة
     */
        public function filterReleases(Request $request)
{
    $request->validate([
        'status' => 'nullable|in:pending,review,accepted,refused,start,request_update'
    ]);

    $query = ReleaseRequest::where('importer_id', $request->user()->id);

    // ✅ لو status موجود → فلتر
    if ($request->filled('status')) {
        $query->where('status', $request->status);
    }

    // ✅ كل الحالات لو مفيش status
    $releases = $query->latest()->get();

    return response()->json([
        'message' => 'تم جلب الشحنات بنجاح ✅',
        'data' => $releases
    ], 200);
}
    /**
     * 📊 عداد الحالات
     */
    public function shipmentStats(Request $request)
    {
        $user = $request->user();

        $shipmentCounts = [
            'pending' => Shipment::where('importer_id', $user->id)->where('status', 'pending')->count(),
            'review' => Shipment::where('importer_id', $user->id)->where('status', 'review')->count(),
            'accepted' => Shipment::where('importer_id', $user->id)->where('status', 'accepted')->count(),
            'refused' => Shipment::where('importer_id', $user->id)->where('status', 'refused')->count(),
        ];

         return response()->json([
            'shipments' => $shipmentCounts
        ]);

    }

    public function releaseStats(Request $request)
    {
        $user = $request->user();


        $releaseCounts = [
            'pending' => ReleaseRequest::where('importer_id', $user->id)->where('status', 'pending')->count(),
            'review' => ReleaseRequest::where('importer_id', $user->id)->where('status', 'review')->count(),
            'accepted' => ReleaseRequest::where('importer_id', $user->id)->where('status', 'accepted')->count(),
            'refused' => ReleaseRequest::where('importer_id', $user->id)->where('status', 'refused')->count(),
        ];

        return response()->json([

            'releases' => $releaseCounts
        ]);
    }

    /**
     * 📤 تصدير الشحنات كـ CSV
     */
   public function exportShipmentsCsv(Request $request)
{
    $user = $request->user();

    $shipments = Shipment::where('importer_id', $user->id)
        ->when($request->status, function ($query) use ($request) {
            $query->where('status', $request->status);
        })
        ->get();

    if ($shipments->isEmpty()) {
        return response()->json(['message' => 'لا توجد شحنات للتصدير.'], 404);
    }

    $filename = 'shipments_' . ($request->status ?? 'all') . '.csv';
    $handle = fopen($filename, 'w+');

    $columns = array_keys($shipments->first()->getAttributes());
    fputcsv($handle, array_merge($columns, ['attachments']));

    foreach ($shipments as $shipment) {
        $row = $shipment->getAttributes();
        $row['attachments'] = is_array($shipment->attachments)
            ? implode(' | ', $shipment->attachments)
            : $shipment->attachments;

        fputcsv($handle, $row);
    }

    fclose($handle);

    return response()->download($filename)->deleteFileAfterSend(true);
}


    /**
     * 📤 تصدير الإفراجات كـ CSV
     */
   public function exportReleasesCsv(Request $request)
{
    $user = $request->user();

    $releases = ReleaseRequest::where('importer_id', $user->id)
        ->when($request->status, function ($query) use ($request) {
            $query->where('status', $request->status);
        })
        ->get();

    if ($releases->isEmpty()) {
        return response()->json(['message' => 'لا توجد طلبات إفراج للتصدير.'], 404);
    }

    $filename = 'releases_' . ($request->status ?? 'all') . '.csv';
    $handle = fopen($filename, 'w+');

    $columns = array_keys($releases->first()->getAttributes());
    fputcsv($handle, array_merge($columns, ['attachments']));

    foreach ($releases as $release) {
        $row = $release->getAttributes();
        $row['attachments'] = is_array($release->attachments)
            ? implode(' | ', $release->attachments)
            : $release->attachments;
        fputcsv($handle, $row);
    }

    fclose($handle);

    return response()->download($filename)->deleteFileAfterSend(true);
}



    /**
     * 🧾 تصدير الشحنات كـ PDF (Inline)
     */

/**
 * 🧾 تصدير الشحنات كـ PDF Inline بدون View
 */
public function exportShipmentsPdfInline(Request $request)
{
    $user = $request->user();

    $shipments = Shipment::where('importer_id', $user->id)
        ->when($request->status, function ($query) use ($request) {
            $query->where('status', $request->status);
        })
        ->get();

    if ($shipments->isEmpty()) {
        return response()->json(['message' => 'لا توجد شحنات.']);
    }

    $statusTitle = $request->status ? "الحالة: " . e($request->status) : "كل الحالات";

    $html = '
    <html lang="ar" dir="rtl">
    <head>
        <meta charset="UTF-8">
        <style>
            body { font-family: DejaVu Sans, sans-serif; direction: rtl; }
            table { width: 100%; border-collapse: collapse; margin-top: 20px; }
            th, td { border: 1px solid #333; padding: 6px; text-align: center; font-size: 12px; }
            th { background: #eee; }
        </style>
    </head>
    <body>
        <h3>تقرير الشحنات - ' . $statusTitle . '</h3>
        <table>
            <thead><tr>';

    foreach (array_keys($shipments->first()->getAttributes()) as $col) {
        $html .= '<th>' . e($col) . '</th>';
    }
    $html .= '<th>الملفات المرفقة</th></tr></thead><tbody>';

    foreach ($shipments as $shipment) {
        $html .= '<tr>';
        foreach ($shipment->getAttributes() as $val) {
            $html .= '<td>' . e($val) . '</td>';
        }

        $attachments = $shipment->attachments ?? '';
        if (is_array($attachments)) {
            $html .= '<td>';
            foreach ($attachments as $file) {
                $html .= '<a href="' . e($file) . '" target="_blank">' . e(basename($file)) . '</a><br>';
            }
            $html .= '</td>';
        } else {
            $html .= '<td>' . e($attachments) . '</td>';
        }

        $html .= '</tr>';
    }

    $html .= '</tbody></table></body></html>';

    $pdf = Pdf::loadHTML($html);
    return $pdf->stream('shipments_' . ($request->status ?? 'all') . '.pdf');
}


/**
 * 🧾 تصدير طلبات الإفراج كـ PDF Inline بدون View
 */
public function exportReleasesPdfInline(Request $request)
{
    $user = $request->user();

    $releases = ReleaseRequest::where('importer_id', $user->id)
        ->when($request->status, function ($query) use ($request) {
            $query->where('status', $request->status);
        })
        ->get();

    if ($releases->isEmpty()) {
        return response()->json(['message' => 'لا توجد طلبات إفراج.']);
    }

    $statusTitle = $request->status ? "الحالة: " . e($request->status) : "كل الحالات";

    $html = '
    <html lang="ar" dir="rtl">
    <head>
        <meta charset="UTF-8">
        <style>
            body { font-family: DejaVu Sans, sans-serif; direction: rtl; }
            table { width: 100%; border-collapse: collapse; margin-top: 20px; }
            th, td { border: 1px solid #333; padding: 6px; text-align: center; font-size: 12px; }
            th { background: #eee; }
        </style>
    </head>
    <body>
        <h3>تقرير طلبات الإفراج - ' . $statusTitle . '</h3>
        <table>
            <thead><tr>';

    foreach (array_keys($releases->first()->getAttributes()) as $col) {
        $html .= '<th>' . e($col) . '</th>';
    }
    $html .= '<th>الملفات المرفقة</th></tr></thead><tbody>';

    foreach ($releases as $release) {
        $html .= '<tr>';
        foreach ($release->getAttributes() as $val) {
            $html .= '<td>' . e($val) . '</td>';
        }

        $attachments = $release->attachments ?? '';
        if (is_array($attachments)) {
            $html .= '<td>';
            foreach ($attachments as $file) {
                $html .= '<a href="' . e($file) . '" target="_blank">' . e(basename($file)) . '</a><br>';
            }
            $html .= '</td>';
        } else {
            $html .= '<td>' . e($attachments) . '</td>';
        }

        $html .= '</tr>';
    }

    $html .= '</tbody></table></body></html>';

    $pdf = Pdf::loadHTML($html);
    return $pdf->stream('releases_' . ($request->status ?? 'all') . '.pdf');
}

}
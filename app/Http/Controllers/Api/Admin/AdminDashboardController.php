<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Shipment;
use App\Models\ReleaseRequest;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;
use Barryvdh\DomPDF\Facade\Pdf;

class AdminDashboardController extends Controller
{
    // -------------------------
    // SHIPMENTS
    // -------------------------

    // Search shipments by importer name / shipment_number / description
    public function searchShipments(Request $request)
    {
        $q = Shipment::with('importer');

        if ($request->filled('shipment_number')) {
            $val = trim($request->shipment_number);
            $q->whereRaw("LOWER(shipment_number) LIKE ?", ['%'.mb_strtolower($val).'%']);
        }

        if ($request->filled('description')) {
            $val = trim($request->description);
            $q->whereRaw("LOWER(description) LIKE ?", ['%'.mb_strtolower($val).'%']);
        }

        if ($request->filled('importer_name')) {
            $val = trim($request->importer_name);
            $q->whereHas('importer', fn($qq) => $qq->whereRaw("LOWER(name) LIKE ?", ['%'.mb_strtolower($val).'%']));
        }

        $shipments = $q->latest()->get()->each(fn($s) => $this->attachShipmentUrls($s));
        return response()->json(['message' => 'Shipments search', 'data' => $shipments]);
    }

    // Filter shipments by status (optional). If missing => all
    public function filterShipments(Request $request)
    {
        $status = $request->status ?? null;
        $q = Shipment::with('importer')->when($status, fn($q) => $q->where('status', $status));
        $shipments = $q->latest()->get()->each(fn($s) => $this->attachShipmentUrls($s));
        return response()->json(['message' => 'Filtered shipments', 'data' => $shipments]);
    }

    // Shipment stats grouped by status
    public function shipmentStats()
    {
        $counts = Shipment::selectRaw('status, count(*) as cnt')
            ->groupBy('status')->get()->pluck('cnt','status');
        return response()->json(['message'=>'Shipment stats', 'data'=>$counts]);
    }

    // Export shipments CSV (status optional)
    public function exportShipmentsCsv(Request $request)
    {
        $statusLabel = $request->status ?? 'all';
        $shipments = Shipment::with('importer')->when($request->filled('status'), fn($q) => $q->where('status',$request->status))->latest()->get();

        if ($shipments->isEmpty()){
          return response()->json(['message' => 'لا توجد شحنات للتصدير', 'data' => []], 200);
        }
        $filename = "admin_shipments_{$statusLabel}_" . now()->format('Ymd_His') . '.csv';
        $callback = function() use ($shipments) {
            $out = fopen('php://output','w');
            $first = $shipments->first();
            $cols = array_keys($first->getAttributes());
            $cols[] = 'importer_name';
            $cols[] = 'attachments';
            fputcsv($out, $cols);
            foreach ($shipments as $s) {
                $attrs = $s->getAttributes();
                $attrs['importer_name'] = $s->importer?->name;
                $attrs['attachments'] = $this->attachmentsString($s);
                fputcsv($out, $attrs);
            }
            fclose($out);
        };
        return Response::streamDownload($callback, $filename, ['Content-Type'=>'text/csv; charset=UTF-8']);
    }

    // Export shipments PDF inline (HTML built in controller)
    public function exportShipmentsPdfInline(Request $request)
    {
        $statusLabel = $request->status ?? 'all';
        $shipments = Shipment::with('importer')->when($request->filled('status'), fn($q) => $q->where('status',$request->status))->latest()->get();
        if ($shipments->isEmpty()) {
          return response()->json(['message' => 'لا توجد شحنات للتصدير', 'data' => []], 200);
        }
        $html = $this->buildShipmentsHtml($shipments, "Admin - {$statusLabel}");
        $pdf = Pdf::loadHTML($html);
        return $pdf->stream("admin_shipments_{$statusLabel}_" . now()->format('Ymd_His') . '.pdf');
    }

    // -------------------------
    // RELEASE REQUESTS
    // -------------------------

   public function searchReleases(Request $request)
{
    $q = ReleaseRequest::with(['importer', 'shipment']);

    // ✅ البحث في الوصف
    if ($request->filled('description')) {
        $val = trim($request->description);
        $q->whereRaw("LOWER(description) LIKE ?", ['%' . mb_strtolower($val) . '%']);
    }

    // ✅ البحث برقم الشحنة بشكل صحيح عبر العلاقة
    if ($request->filled('shipment_number')) {
        $val = trim($request->shipment_number);
        $q->whereHas('shipment', function($qq) use ($val) {
            $qq->where('shipment_number', 'LIKE', '%' . $val . '%');
        });
    }

    // ✅ البحث باسم المستورد
    if ($request->filled('importer_name')) {
        $val = trim($request->importer_name);
        $q->whereHas('importer', function($qq) use ($val) {
            $qq->whereRaw("LOWER(name) LIKE ?", ['%' . mb_strtolower($val) . '%']);
        });
    }

    $res = $q->latest()->get()->each(fn($r) => $this->attachReleaseUrls($r));

    return response()->json([
        'message' => 'Release search ✅',
        'data' => $res
    ]);
}
    public function filterReleases(Request $request)
    {
        $status = $request->status ?? null;
        $q = ReleaseRequest::with('importer','shipment')->when($status, fn($q)=> $q->where('status',$status));
        $res = $q->latest()->get()->each(fn($r)=> $this->attachReleaseUrls($r));
        return response()->json(['message'=>'Filtered releases','data'=>$res]);
    }

    public function releaseStats()
    {
        $counts = ReleaseRequest::selectRaw('status, count(*) as cnt')->groupBy('status')->get()->pluck('cnt','status');
        return response()->json(['message'=>'Release stats','data'=>$counts]);
    }

    public function exportReleasesCsv(Request $request)
    {
        $statusLabel = $request->status ?? 'all';
        $releases = ReleaseRequest::with('importer','shipment')->when($request->filled('status'), fn($q)=> $q->where('status',$request->status))->latest()->get();
        if ($releases->isEmpty())  return response()->json(['message' => 'لا توجد شحنات للتصدير', 'data' => []], 200);


        $filename = "admin_releases_{$statusLabel}_" . now()->format('Ymd_His') . '.csv';
        $callback = function() use ($releases) {
            $out = fopen('php://output','w');
            $first = $releases->first();
            $cols = array_keys($first->getAttributes());
            $cols[] = 'importer_name';
            $cols[] = 'shipment_number';
            $cols[] = 'attachments';
            fputcsv($out,$cols);
            foreach ($releases as $r) {
                $attrs = $r->getAttributes();
                $attrs['importer_name'] = $r->importer?->name;
                $attrs['shipment_number'] = $r->shipment?->shipment_number;
                $attrs['attachments'] = $this->attachmentsString($r);
                fputcsv($out,$attrs);
            }
            fclose($out);
        };
        return Response::streamDownload($callback, $filename, ['Content-Type'=>'text/csv; charset=UTF-8']);
    }

    public function exportReleasesPdfInline(Request $request)
    {
        $statusLabel = $request->status ?? 'all';
        $releases = ReleaseRequest::with('importer','shipment')->when($request->filled('status'), fn($q)=> $q->where('status',$request->status))->latest()->get();
        if ($releases->isEmpty())  return response()->json(['message' => 'لا توجد شحنات للتصدير', 'data' => []], 200);

        $html = $this->buildReleasesHtml($releases, "Admin - {$statusLabel}");
        $pdf = Pdf::loadHTML($html);
        return $pdf->stream("admin_releases_{$statusLabel}_" . now()->format('Ymd_His') . '.pdf');
    }

    // -------------------------
    // TASKS (assigned to admin / created by admin)
    // -------------------------

    // Filter tasks - mode: assigned|created|both ; optional status, taskable_type
    public function filterTasks(Request $request)
    {
        $mode = $request->mode ?? 'assigned';
        $q = Task::with(['assigner','assignee','taskable']);

        if ($mode === 'assigned') {
            $q->where('assigned_to', auth()->id());
        } elseif ($mode === 'created') {
            $q->where('created_by', auth()->id());
        } else {
            $q->where(function($qq){ $qq->where('assigned_to', auth()->id())->orWhere('created_by', auth()->id()); });
        }

        if ($request->filled('status')) $q->where('status',$request->status);

        if ($request->filled('taskable_type')) {
            $map = ['shipment'=>Shipment::class, 'release_request'=>ReleaseRequest::class, 'general'=>null];
            $type = $map[$request->taskable_type] ?? null;
            if ($type) $q->where('taskable_type',$type);
        }

        $tasks = $q->latest()->get()->each(fn($t)=> $this->attachTaskLabel($t));
        return response()->json(['message'=>'Filtered tasks','data'=>$tasks]);
    }

    // Stats for tasks (assigned to admin / created by admin)
    public function tasksStats()
    {
        $userId = auth()->id();
        $assigned = Task::where('assigned_to',$userId)->selectRaw('status, count(*) as cnt')->groupBy('status')->get()->pluck('cnt','status');
        $created = Task::where('created_by',$userId)->selectRaw('status, count(*) as cnt')->groupBy('status')->get()->pluck('cnt','status');
        return response()->json(['assigned'=>$assigned,'created'=>$created]);
    }

    // Export tasks CSV (mode param)
    public function exportTasksCsv(Request $request)
    {
        $mode = $request->mode ?? 'assigned';
        $q = Task::with(['assigner','assignee','taskable']);
        if ($mode==='assigned') $q->where('assigned_to',auth()->id());
        elseif ($mode==='created') $q->where('created_by',auth()->id());
        else $q->where(function($qq){ $qq->where('assigned_to',auth()->id())->orWhere('created_by',auth()->id()); });

        $tasks = $q->latest()->get()->each(fn($t)=> $this->attachTaskLabel($t));
        if ($tasks->isEmpty()) return response()->json(['message'=>'لا توجد مهام للتصدير'],404);

        $filename = "admin_tasks_{$mode}_" . now()->format('Ymd_His') . '.csv';
        $callback = function() use ($tasks) {
            $out = fopen('php://output','w');
            fputcsv($out, ['id','assigner','assignee','taskable','label','status','notes','created_at']);
            foreach ($tasks as $t) {
                fputcsv($out, [
                    $t->id,
                    $t->assigner?->name,
                    $t->assignee?->name,
                    class_basename($t->taskable_type),
                    $t->taskable_label ?? '',
                    $t->status,
                    $t->notes,
                    $t->created_at,
                ]);
            }
            fclose($out);
        };
        return Response::streamDownload($callback, $filename, ['Content-Type'=>'text/csv; charset=UTF-8']);
    }

    // Export tasks PDF inline
    public function exportTasksPdfInline(Request $request)
    {
        $mode = $request->mode ?? 'assigned';
        $q = Task::with(['assigner','assignee','taskable']);
        if ($mode==='assigned') $q->where('assigned_to',auth()->id());
        elseif ($mode==='created') $q->where('created_by',auth()->id());
        else $q->where(function($qq){ $qq->where('assigned_to',auth()->id())->orWhere('created_by',auth()->id()); });

        $tasks = $q->latest()->get()->each(fn($t)=> $this->attachTaskLabel($t));
        if ($tasks->isEmpty()) return response()->json(['message'=>'لا توجد مهام للتصدير'],404);

        $html = $this->buildTasksHtml($tasks, "Admin - {$mode}");
        $pdf = Pdf::loadHTML($html);
        return $pdf->stream("admin_tasks_{$mode}_" . now()->format('Ymd_His') . '.pdf');
    }

    // -------------------------
    // Helpers
    // -------------------------

    protected function attachShipmentUrls($s)
    {
        if (isset($s->invoice_path) && $s->invoice_path) $s->invoice_url = asset('storage/' . ltrim($s->invoice_path,'/'));
        if (isset($s->packing_list_path) && $s->packing_list_path) $s->packing_list_url = asset('storage/' . ltrim($s->packing_list_path,'/'));
        return $s;
    }

    protected function attachReleaseUrls($r)
    {
        if (isset($r->document_path) && $r->document_path) $r->document_url = asset('storage/' . ltrim($r->document_path,'/'));
        return $r;
    }

    protected function attachmentsString($m)
    {
        $arr = [];
        foreach (['invoice_path','packing_list_path','document_path'] as $c) {
            if (isset($m->{$c}) && $m->{$c}) $arr[] = asset('storage/' . ltrim($m->{$c},'/'));
        }
        return implode(' | ', $arr);
    }

    protected function attachTaskLabel($t)
    {
        $label = '';
        if ($t->taskable) {
            if ($t->taskable instanceof Shipment) $label = $t->taskable->shipment_number ?? '#'.$t->taskable_id;
            elseif ($t->taskable instanceof ReleaseRequest) $label = $t->taskable->shipment?->shipment_number ?? $t->taskable->description ?? '#'.$t->taskable_id;
        }
        $t->taskable_label = $label;
        return $t;
    }

    // HTML builders for PDF
    protected function buildShipmentsHtml($shipments, $title)
    {
        $html = '<html lang="ar" dir="rtl"><head><meta charset="utf-8"><style>body{font-family:DejaVu Sans, sans-serif;direction:rtl}table{width:100%;border-collapse:collapse}th,td{border:1px solid #333;padding:6px;text-align:center}th{background:#eee}</style></head><body>';
        $html .= "<h3>" . e($title) . "</h3><table><thead><tr>";
        $first = $shipments->first();
        foreach (array_keys($first->getAttributes()) as $col) $html .= '<th>' . e($col) . '</th>';
        $html .= '<th>importer</th><th>attachments</th></tr></thead><tbody>';
        foreach ($shipments as $s) {
            $html .= '<tr>';
            foreach ($s->getAttributes() as $val) $html .= '<td>' . e($val) . '</td>';
            $html .= '<td>' . e($s->importer?->name) . '</td>';
            $html .= '<td>' . e($this->attachmentsString($s)) . '</td>';
            $html .= '</tr>';
        }
        $html .= '</tbody></table></body></html>';
        return $html;
    }

    protected function buildReleasesHtml($releases, $title)
    {
        $html = '<html lang="ar" dir="rtl"><head><meta charset="utf-8"><style>body{font-family:DejaVu Sans, sans-serif;direction:rtl}table{width:100%;border-collapse:collapse}th,td{border:1px solid #333;padding:6px;text-align:center}th{background:#eee}</style></head><body>';
        $html .= "<h3>" . e($title) . "</h3><table><thead><tr>";
        $first = $releases->first();
        foreach (array_keys($first->getAttributes()) as $col) $html .= '<th>' . e($col) . '</th>';
        $html .= '<th>importer</th><th>shipment_number</th><th>attachments</th></tr></thead><tbody>';
        foreach ($releases as $r) {
            $html .= '<tr>';
            foreach ($r->getAttributes() as $val) $html .= '<td>' . e($val) . '</td>';
            $html .= '<td>' . e($r->importer?->name) . '</td>';
            $html .= '<td>' . e($r->shipment?->shipment_number) . '</td>';
            $html .= '<td>' . e($this->attachmentsString($r)) . '</td>';
            $html .= '</tr>';
        }
        $html .= '</tbody></table></body></html>';
        return $html;
    }

    protected function buildTasksHtml($tasks, $mode)
    {
        $html = '<html lang="ar" dir="rtl"><head><meta charset="utf-8"><style>body{font-family:DejaVu Sans, sans-serif;direction:rtl}table{width:100%;border-collapse:collapse}th,td{border:1px solid #333;padding:6px;text-align:center}th{background:#eee}</style></head><body>';
        $html .= "<h3>تقرير المهام - " . e($mode) . "</h3><table><thead><tr><th>ID</th><th>ASSIGNER</th><th>ASSIGNEE</th><th>TASKABLE</th><th>LABEL</th><th>STATUS</th><th>NOTES</th><th>CREATED_AT</th></tr></thead><tbody>";
        foreach ($tasks as $t) {
            $html .= '<tr>';
            $html .= '<td>' . e($t->id) . '</td>';
            $html .= '<td>' . e($t->assigner?->name) . '</td>';
            $html .= '<td>' . e($t->assignee?->name) . '</td>';
            $html .= '<td>' . e(class_basename($t->taskable_type)) . '</td>';
            $html .= '<td>' . e($t->taskable_label) . '</td>';
            $html .= '<td>' . e($t->status) . '</td>';
            $html .= '<td>' . e($t->notes) . '</td>';
            $html .= '<td>' . e($t->created_at) . '</td>';
            $html .= '</tr>';
        }
        $html .= '</tbody></table></body></html>';
        return $html;
    }
}
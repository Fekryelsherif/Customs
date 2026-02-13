<?php

namespace App\Http\Controllers\Api\officer;

use App\Http\Controllers\Controller;
use App\Models\Shipment;
use App\Models\ReleaseRequest;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Response;

class OfficerDashboardController extends Controller
{
    // ------------------------------
    // --- SHIPMENTS: search, filter, stats, export CSV/PDF (inline)
    // ------------------------------

    // Search shipments by importer name OR shipment_number OR description
    public function searchShipments(Request $request)
    {
        $user = $request->user();

        $q = Shipment::query()->with('importer')
            // only shipments the officer is allowed to see - if you restrict by port/assignment add conditions here
            ;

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
            $q->whereHas('importer', function($qq) use ($val){
                $qq->whereRaw("LOWER(name) LIKE ?", ['%'.mb_strtolower($val).'%']);
            });
        }

        $results = $q->latest()->get();

        // add attachment full urls if present
        $results->transform(fn($s) => $this->attachUrlsToShipment($s));

        return response()->json(['message' => 'Shipments search results', 'data' => $results]);
    }

    // Filter shipments by status (optional). If no status -> return all.
    public function filterShipments(Request $request)
    {
        $request->validate(['status' => 'nullable|string']); // we allow any string; front-en forces allowed states

        $q = Shipment::with('importer')
            ->when($request->filled('status'), fn($q) => $q->where('status', $request->status));

        $shipments = $q->latest()->get()->transform(fn($s) => $this->attachUrlsToShipment($s));

        return response()->json(['message' => 'Filtered shipments', 'data' => $shipments]);
    }

    // Shipment stats counts per status
    public function shipmentStats(Request $request)
    {
        $counts = Shipment::selectRaw("status, count(*) as cnt")
            ->groupBy('status')
            ->get()
            ->pluck('cnt', 'status');

        return response()->json(['message' => 'Shipment stats', 'data' => $counts]);
    }

   public function taskStats(Request $request)
{
    $employee = auth()->user();

    $sentTasks = Task::where('created_by', $employee->id)->count();
    $receivedTasks = Task::where('assigned_to', $employee->id)->count();

    $receivedStatusStats = Task::where('assigned_to', $employee->id)
        ->selectRaw('status, COUNT(*) as count')
        ->groupBy('status')
        ->pluck('count', 'status');

    $sentStatusStats = Task::where('created_by', $employee->id)
        ->selectRaw('status, COUNT(*) as count')
        ->groupBy('status')
        ->pluck('count', 'status');

    return response()->json([
        'message' => 'Employee Task Statistics ✅',
        'data' => [
            'sent_tasks' => $sentTasks,
            'received_tasks' => $receivedTasks,
            'sent_status_stats' => $sentStatusStats,
            'received_status_stats' => $receivedStatusStats,
        ],
    ]);
}



    // Export shipments CSV (if status param missing => export all)
    public function exportShipmentsCsv(Request $request)
    {
        $status = $request->status ?? 'all';

        $shipments = Shipment::with('importer')
            ->when($request->filled('status'), fn($q) => $q->where('status', $request->status))
            ->latest()
            ->get();

        if ($shipments->isEmpty()) {
          return response()->json(['message' => 'لا توجد شحنات للتصدير', 'data' => []], 200);
        }

        $filename = 'shipments_' . $status . '_' . now()->format('Ymd_His') . '.csv';

        $callback = function() use ($shipments) {
            $out = fopen('php://output', 'w');
            // columns: use attributes keys plus importer_name and attachments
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

        return Response::streamDownload($callback, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"$filename\"",
        ]);
    }

    // Export shipments PDF inline (HTML generated inside controller)
    public function exportShipmentsPdfInline(Request $request)
    {
        $status = $request->status ?? 'all';

        $shipments = Shipment::with('importer')
            ->when($request->filled('status'), fn($q) => $q->where('status', $request->status))
            ->latest()
            ->get();

        if ($shipments->isEmpty()) {
          return response()->json(['message' => 'لا توجد شحنات للتصدير', 'data' => []], 200);
        }

        $html = $this->buildShipmentsHtml($shipments, $status);
        $pdf = Pdf::loadHTML($html);
        return $pdf->stream("shipments_{$status}_" . now()->format('Ymd_His') . '.pdf');
    }

    // ------------------------------
    // --- RELEASE REQUESTS (search, filter, stats, export)
    // ------------------------------

    // Search release requests by importer name OR shipment_number OR description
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
        $q = ReleaseRequest::with('importer','shipment')
            ->when($status, fn($q) => $q->where('status', $status));

        $res = $q->latest()->get()->each(fn($r) => $this->attachUrlsToRelease($r));

        return response()->json(['message' => 'Filtered release requests', 'data' => $res]);
    }

    public function releaseStats(Request $request)
    {
        $counts = ReleaseRequest::selectRaw("status, count(*) as cnt")
            ->groupBy('status')
            ->get()
            ->pluck('cnt', 'status');

        return response()->json(['message' => 'Release requests stats', 'data' => $counts]);
    }

    public function exportReleasesCsv(Request $request)
    {
        $status = $request->status ?? 'all';

        $releases = ReleaseRequest::with('importer','shipment')
            ->when($request->filled('status'), fn($q) => $q->where('status', $request->status))
            ->latest()
            ->get();

        if ($releases->isEmpty()) {
          return response()->json(['message' => 'لا توجد شحنات للتصدير', 'data' => []], 200);
        }

        $filename = 'releases_' . $status . '_' . now()->format('Ymd_His') . '.csv';
        $callback = function() use ($releases) {
            $out = fopen('php://output', 'w');
            $first = $releases->first();
            $cols = array_keys($first->getAttributes());
            $cols[] = 'importer_name';
            $cols[] = 'shipment_number';
            $cols[] = 'attachments';
            fputcsv($out, $cols);

            foreach ($releases as $r) {
                $attrs = $r->getAttributes();
                $attrs['importer_name'] = $r->importer?->name;
                $attrs['shipment_number'] = $r->shipment?->shipment_number;
                $attrs['attachments'] = $this->attachmentsString($r);
                fputcsv($out, $attrs);
            }
            fclose($out);
        };

        return Response::streamDownload($callback, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8'
        ]);
    }

    public function exportReleasesPdfInline(Request $request)
    {
        $status = $request->status ?? 'all';

        $releases = ReleaseRequest::with('importer','shipment')
            ->when($request->filled('status'), fn($q) => $q->where('status', $request->status))
            ->latest()
            ->get();

        if ($releases->isEmpty()) {
          return response()->json(['message' => 'لا توجد شحنات للتصدير', 'data' => []], 200);
        }

        $html = $this->buildReleasesHtml($releases, $status);
        $pdf = Pdf::loadHTML($html);
        return $pdf->stream("releases_{$status}_" . now()->format('Ymd_His') . '.pdf');
    }

    // ------------------------------
    // --- TASKS: assigned to officer and created by officer
    // ------------------------------

    // Filter tasks (assigned to me OR created by me) with optional status and taskable type
    public function filterTasks(Request $request)
    {
        $user = $request->user();

        $q = Task::with(['assigner','assignee','taskable'])
            ->where(function($qq) use ($user) {
                $qq->where('assigned_to', $user->id)
                   ->orWhere('created_by', $user->id)
                   ->orWhere('assigned_by', $user->id);
            });

        if ($request->filled('status')) {
            $q->where('status', $request->status);
        }

        if ($request->filled('taskable_type')) {
            // allow 'shipment' or 'release_request' or 'general'
            $map = [
                'shipment' => Shipment::class,
                'release_request' => ReleaseRequest::class,
                'general' => null
            ];
            $type = $map[$request->taskable_type] ?? null;
            if ($type) $q->where('taskable_type', $type);
        }

        $tasks = $q->latest()->get();

        // attach taskable readable info
        $tasks->transform(fn($t) => $this->attachTaskableInfo($t));

        return response()->json(['message' => 'Filtered tasks', 'data' => $tasks]);
    }

    // Stats for tasks: counts assigned_to me / created by me grouped by status
    public function tasksStats(Request $request)
    {
        $user = $request->user();

        $assigned = Task::where('assigned_to', $user->id)
            ->selectRaw("status, count(*) as cnt")
            ->groupBy('status')->get()->pluck('cnt','status');

        $created = Task::where('created_by', $user->id)
            ->selectRaw("status, count(*) as cnt")
            ->groupBy('status')->get()->pluck('cnt','status');

        return response()->json(['assigned' => $assigned, 'created' => $created]);
    }

    // Export tasks CSV (assigned or created depending on `mode` param: assigned|created|both)
    public function exportTasksCsv(Request $request)
    {
        $mode = $request->mode ?? 'assigned'; // assigned|created|both
        $user = $request->user();

        $q = Task::with(['assigner','assignee','taskable']);

        if ($mode === 'assigned') {
            $q->where('assigned_to', $user->id);
        } elseif ($mode === 'created') {
            $q->where('created_by', $user->id);
        } else {
            $q->where(function($qq) use ($user) {
                $qq->where('assigned_to', $user->id)->orWhere('created_by', $user->id);
            });
        }

        $tasks = $q->latest()->get()->each(fn($t) => $this->attachTaskableInfo($t));

        if ($tasks->isEmpty()) {
            return response()->json(['message' => 'لا توجد مهام للتصدير'], 404);
        }

        $filename = "tasks_{$mode}_" . now()->format('Ymd_His') . '.csv';

        $callback = function() use ($tasks) {
            $out = fopen('php://output','w');
            $cols = ['id','assigned_by','assigned_to','taskable_type','taskable_id','taskable_label','status','notes','created_at'];
            fputcsv($out,$cols);

            foreach ($tasks as $t) {
                fputcsv($out, [
                    $t->id,
                    $t->assigned_by,
                    $t->assigned_to,
                    class_basename($t->taskable_type),
                    $t->taskable_id,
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
        $user = $request->user();

        $q = Task::with(['assigner','assignee','taskable']);

        if ($mode === 'assigned') {
            $q->where('assigned_to', $user->id);
        } elseif ($mode === 'created') {
            $q->where('created_by', $user->id);
        } else {
            $q->where(function($qq) use ($user) {
                $qq->where('assigned_to', $user->id)->orWhere('created_by', $user->id);
            });
        }

        $tasks = $q->latest()->get()->each(fn($t) => $this->attachTaskableInfo($t));

        if ($tasks->isEmpty()) {
            return response()->json(['message'=>'لا توجد مهام للتصدير'],404);
        }

        $html = $this->buildTasksHtml($tasks, $mode);
        $pdf = Pdf::loadHTML($html);
        return $pdf->stream("tasks_{$mode}_" . now()->format('Ymd_His') . ".pdf");
    }

    // ------------------------------
    // --- Helpers
    // ------------------------------

    protected function attachUrlsToShipment($s)
    {
        // transform attachment fields if exist (example invoice_path, packing_list_path)
        if (isset($s->invoice_path) && $s->invoice_path) {
            $s->invoice_url = asset('storage/' . ltrim($s->invoice_path, '/'));
        }
        if (isset($s->packing_list_path) && $s->packing_list_path) {
            $s->packing_list_url = asset('storage/' . ltrim($s->packing_list_path, '/'));
        }
        return $s;
    }

    protected function attachUrlsToRelease($r)
    {
        if (isset($r->document_path) && $r->document_path) {
            $r->document_url = asset('storage/' . ltrim($r->document_path, '/'));
        }
        return $r;
    }

    protected function attachmentsString($model)
    {
        // try common attachments columns; adjust to your schema
        $arr = [];
        foreach (['invoice_path','packing_list_path','document_path'] as $col) {
            if (isset($model->{$col}) && $model->{$col}) $arr[] = asset('storage/' . ltrim($model->{$col}, '/'));
        }
        return implode(' | ', $arr);
    }

    private function attachReleaseUrls($release)
{
    if ($release->document_path) {
        $release->document_url = asset('storage/' . $release->document_path);
    }

    if ($release->shipment) {
        $release->shipment_number = $release->shipment->shipment_number;
    }

    return $release;
}


    protected function attachTaskableInfo($t)
    {
        $label = '';
        if ($t->taskable) {
            if ($t->taskable instanceof Shipment) {
                $label = $t->taskable->shipment_number ?? ('#'.$t->taskable_id);
            } elseif ($t->taskable instanceof ReleaseRequest) {
                $label = $t->taskable->shipment?->shipment_number
                    ?? $t->taskable->description
                    ?? ('#'.$t->taskable_id);
            }
        }
        $t->taskable_label = $label;
        return $t;
    }

    protected function buildShipmentsHtml($shipments, $statusLabel)
    {
        $html = '<html lang="ar" dir="rtl"><head><meta charset="utf-8"><style>
            body{font-family: DejaVu Sans, sans-serif;direction:rtl} table{width:100%;border-collapse:collapse} th,td{border:1px solid #333;padding:6px;text-align:center}
            th{background:#eee}
            </style></head><body>';
        $html .= "<h3>تقرير الشحنات - " . e($statusLabel) . "</h3>";
        $html .= '<table><thead><tr>';
        // Header - use first item attributes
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

    protected function buildReleasesHtml($releases, $statusLabel)
    {
        $html = '<html lang="ar" dir="rtl"><head><meta charset="utf-8"><style>
            body{font-family: DejaVu Sans, sans-serif;direction:rtl} table{width:100%;border-collapse:collapse} th,td{border:1px solid #333;padding:6px;text-align:center}
            th{background:#eee}
            </style></head><body>';
        $html .= "<h3>تقرير طلبات الإفراج - " . e($statusLabel) . "</h3>";
        $html .= '<table><thead><tr>';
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
        $html = '<html lang="ar" dir="rtl"><head><meta charset="utf-8"><style>
            body{font-family: DejaVu Sans, sans-serif;direction:rtl} table{width:100%;border-collapse:collapse} th,td{border:1px solid #333;padding:6px;text-align:center}
            th{background:#eee}
            </style></head><body>';
        $html .= "<h3>تقرير المهام - " . e($mode) . "</h3>";
        $html .= '<table><thead><tr><th>ID</th><th>ASSIGNER</th><th>ASSIGNEE</th><th>TASKABLE</th><th>LABEL</th><th>STATUS</th><th>NOTES</th><th>CREATED_AT</th></tr></thead><tbody>';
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

<?php
namespace App\Models;

use App\Traits\ChecksTaskAssignment;
use App\Traits\HasTasks;
use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Task extends Model
{
    use LogsActivity , HasTasks , HasFactory,ChecksTaskAssignment;

    const STATUS_ASSIGNED = 'assigned';
    const STATUS_IN_PROGRESS = 'in_progress';
    const STATUS_COMPLETED = 'completed';
    const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'assigned_by',
        'assigned_to',
        'taskable_type',
        'taskable_id',
        'status',
        'notes',
        'created_by',
    ];

    public function taskable(): MorphTo
    {
        return $this->morphTo();
    }

    public function assigner()
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    public function assignee()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function creator()
{
    return $this->belongsTo(User::class, 'created_by');
}
}

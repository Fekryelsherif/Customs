<?php

namespace App\Models;

use App\Traits\ChecksTaskAssignment;
use App\Traits\HasTasks;
use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ReleaseRequest extends Model
{
   use LogsActivity , HasTasks , HasFactory,ChecksTaskAssignment ;

   protected $fillable = [
        'shipment_id',
        'importer_id',
        'description',
        'document_path',
        'status',
        'pickup_date',
    ];

    protected $casts = [
        'pickup_date' => 'date:Y-m-d',
    ];



    public function shipment()
    {
        return $this->belongsTo(Shipment::class);
    }

    public function importer()
    {
        return $this->belongsTo(User::class, 'importer_id');
    }


  

    protected static function booted()
{
    static::updating(function ($releaseRequest) {
        // لو هيتقبل، تأكد إن الشحنة مقبولة
        if ($releaseRequest->status === 'accepted') {
            if ($releaseRequest->shipment->status !== 'accepted') {
                throw new \Exception('لا يمكن قبول طلب الإفراج قبل قبول الشحنة.');
            }
        }
    });
}

}
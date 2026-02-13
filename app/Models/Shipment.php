<?php

namespace App\Models;

use App\Traits\ChecksTaskAssignment;
use App\Traits\HasTasks;
use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Shipment extends Model
{
     use LogsActivity , HasTasks , HasFactory, ChecksTaskAssignment;



    protected $fillable = [
        'company_name',
        'shipment_number',
        'importer_id',
        'port_id',
        'description',
        'value_usd',
        'status',
        'invoice_path',
        'packing_list_path',
    ];

    public function importer()
    {
        return $this->belongsTo(User::class, 'importer_id');
    }

    public function port()
    {
        return $this->belongsTo(Port::class);
    }
}
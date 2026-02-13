<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Shipment;
class SupportTicket extends Model
{
    use HasFactory;

    protected $fillable = [
    'importer_id',
    'subject',
    'shipment_number',
    'message',
    'status',
];

public function shipment()
{
    return $this->belongsTo(Shipment::class, 'shipment_number', 'shipment_number');
}

public function importer(){
    return $this->belongsTo(User::class, 'importer_id', 'id');
}

}
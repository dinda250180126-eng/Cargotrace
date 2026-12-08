<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Shipment extends Model
{
    use HasFactory;

    protected $guarded = [];

    public function carrier()
    {
        return $this->belongsTo(Carrier::class, 'carrier_id');
    }

    public function origin()
    {
        return $this->belongsTo(Location::class, 'origin_id');
    }

    public function destination()
    {
        return $this->belongsTo(Location::class, 'destination_id');
    }

    public function customer()
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function trackingEvents()
    {
        return $this->hasMany(TrackingEvent::class, 'shipment_id')
            ->orderBy('created_at')
            ->orderBy('id');
    }

    public function exceptions()
    {
        return $this->hasMany(ShipmentException::class, 'shipment_id')
            ->latest('id');
    }
}

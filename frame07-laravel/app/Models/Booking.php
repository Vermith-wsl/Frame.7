<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Booking extends Model
{
    protected $fillable = [
        'booking_code', 'studio_id', 'customer_name', 'customer_phone',
        'package_label', 'package_price', 'session_date', 'session_slot',
        'total_price', 'is_ldr_gift', 'recipient_name', 'surprise_message',
        'payment_proof', 'photo_gallery_url', 'status',
    ];

    protected $casts = [
        'session_date' => 'date',
        'is_ldr_gift' => 'boolean',
    ];

    public function studio(): BelongsTo
    {
        return $this->belongsTo(Studio::class);
    }

    public function addons(): BelongsToMany
    {
        return $this->belongsToMany(Addon::class, 'booking_addons')
            ->withPivot(['qty', 'unit_price'])
            ->withTimestamps();
    }
}
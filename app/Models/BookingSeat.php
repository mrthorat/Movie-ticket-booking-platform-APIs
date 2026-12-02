<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;

class BookingSeat extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_CONFIRMED = 'confirmed';
    public const STATUS_CANCELLED = 'cancelled';

    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_CONFIRMED,
        self::STATUS_CANCELLED,
    ];

    protected $fillable = [
        'booking_id',
        'show_seat_id',
        'price_paid',
        'status',
    ];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function showSeat(): BelongsTo
    {
        return $this->belongsTo(ShowSeat::class, 'show_seat_id');
    }

    public function physicalSeat(): HasOneThrough
    {
        return $this->hasOneThrough(
            Seat::class,      // final model
            ShowSeat::class,  // intermediate
            'id',             // show_seats.id   ← matched against booking_seats.show_seat_id
            'id',             // seats.id        ← matched against show_seats.seat_id
            'show_seat_id',   // booking_seats.show_seat_id
            'seat_id'         // show_seats.seat_id
        )->withTrashed();
    }
}

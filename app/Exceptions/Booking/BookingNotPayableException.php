<?php

namespace App\Exceptions\Booking;

use RuntimeException;

class BookingNotPayableException extends RuntimeException
{
    public function __construct(string $bookingCode)
    {
        parent::__construct("Booking {$bookingCode} is not in payable state", 422);
    }
}

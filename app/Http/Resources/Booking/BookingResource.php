<?php

namespace App\Http\Resources\Booking;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BookingResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'status' => $this->status,
            'total_amount' => (float) $this->total_amount,
            'booked_at' => $this->booked_at?->toIso8601String(),
            'confirmed_at' => $this->confirmed_at?->toIso8601String(),
            'seats' => $this->bookingSeats->map(fn ($bookingSeat) => [
                'id' => $bookingSeat->id,
                'price_paid' => (float) $bookingSeat->price_paid,
                'row' => $bookingSeat->physicalSeat?->row,
                'number' => $bookingSeat->physicalSeat?->number,
                'type' => $bookingSeat->physicalSeat?->type,
            ]),
            'show'  => [
                'id' => $this->show?->id,
                'movie_id' => $this->show?->movie_id,
                'screen_id' => $this->show?->screen_id,
                'scheduled_at' => $this->show?->scheduled_at?->toIso8601String(),
                'movie' => [
                    'id' => $this->movie?->id,
                    'title' => $this->movie?->title,
                ],
                'screen' => [
                    'id' => $this->show?->screen?->id,
                    'theater_id' => $this->show?->screen?->theater_id,
                    'name' => $this->show?->screen?->name,
                    'type' => $this->show?->screen?->type,
                    'theater' => [
                        'id' => $this->show?->screen?->theater?->id,
                        'name' => $this->show?->screen?->theater?->name,
                        'address' => $this->show?->screen?->theater?->address,
                    ],
                ],
            ],
        ];
    }
}

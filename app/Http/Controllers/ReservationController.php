<?php

namespace App\Http\Controllers;

use App\Models\Car;
use App\Models\Reservation;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ReservationController extends Controller
{
    public function store(Request $request)
    {
        $query = $request->validate([
            'car_id' => 'required|exists:cars,id',
            'start_date' => 'required|date|after_or_equal:today',
            'end_date' => 'required|date|after:start_date',
        ]);

        $car = Car::findOrFail($query['car_id']);

        $overlap = Reservation::where('car_id', $car->id)
            ->where('status', '!=', 'cancelled')
            ->where('start_date', '<', $query['end_date'])
            ->where('end_date', '>', $query['start_date'])
            ->exists();

        if ($overlap) {
            return response()->json(['message' => 'Voiture déjà réservée pour ces dates'], 422);
        }

        $days = (int) Carbon::parse($query['start_date'])
            ->diffInDays(Carbon::parse($query   ['end_date']));

        $reservation = Reservation::create([
            'user_id' => $request->user()->id,
            'car_id' => $car->id,
            'start_date' => $query['start_date'],
            'end_date' => $query['end_date'],
            'total_price' => $days * $car->price_per_day,
        ]);

        return response()->json($reservation, 201);
    }

    public function mine(Request $request)
    {
        return Reservation::with('car')
            ->where('user_id', $request->user()->id)
            ->latest()
            ->get();
    }

    public function cancel(Request $request, Reservation $reservation)
    {
        abort_if($reservation->user_id !== $request->user()->id, 403);

        $reservation->update(['status' => 'cancelled']);
        return $reservation;
    }
}
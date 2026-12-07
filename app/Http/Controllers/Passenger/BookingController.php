<?php

namespace App\Http\Controllers\Passenger;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\BookingSeat;
use App\Models\TripSeat;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class BookingController extends Controller
{
    public function index(Request $request): Response
    {
        $status = trim((string) $request->query('status', ''));

        $bookings = Booking::query()
            ->with([
                'trip:id,operator_id,route_id,bus_id,departure_at,arrival_at',
                'trip.operator:id,name',
                'trip.bus:id,name,bus_type',
                'trip.route:id,origin_location_id,destination_location_id',
                'trip.route.origin:id,name',
                'trip.route.destination:id,name',
                'seats:id,booking_id,seat_number',
            ])
            ->where('user_id', $request->user()->id)
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->latest()
            ->paginate(15, ['id', 'pnr', 'trip_id', 'total_amount', 'status', 'expires_at', 'created_at'])
            ->withQueryString();

        return Inertia::render('passenger/Bookings/Index', [
            'bookings' => $bookings,
            'filters' => [
                'status' => $status,
            ],
        ]);
    }

    public function cancel(Booking $booking): RedirectResponse
    {
        Gate::authorize('cancel', $booking);

        if (! in_array($booking->status, ['pending', 'confirmed'], true)) {
            return back()->withErrors([
                'booking' => 'Only pending or confirmed bookings can be cancelled.',
            ]);
        }

        $booking->load('trip:id,departure_at');

        if ($booking->status === 'confirmed' && $booking->trip?->departure_at?->copy()->subHours(2)->isPast()) {
            return back()->withErrors([
                'booking' => 'Tickets cannot be cancelled within 2 hours of departure.',
            ]);
        }

        DB::transaction(function () use ($booking) {
            $lockedBooking = Booking::where('id', $booking->id)->lockForUpdate()->first();
            if (! $lockedBooking || ! in_array($lockedBooking->status, ['pending', 'confirmed'], true)) {
                return;
            }

            $lockedBooking->update([
                'status' => 'cancelled',
                'expires_at' => null,
            ]);

            BookingSeat::where('booking_id', $lockedBooking->id)->update([
                'status' => 'cancelled',
            ]);

            TripSeat::where('booking_id', $lockedBooking->id)->update([
                'status' => 'available',
                'booking_id' => null,
                'locked_by_user_id' => null,
                'locked_until' => null,
            ]);
        });

        return back()->with('status', 'Booking cancelled and seats released.');
    }
}

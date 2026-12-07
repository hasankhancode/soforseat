<?php

namespace App\Mail;

use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TicketConfirmedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public readonly Booking $booking) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "SoforSeat Ticket Confirmed — {$this->booking->pnr}",
        );
    }

    public function content(): Content
    {
        $this->booking->loadMissing([
            'trip.operator:id,name,phone',
            'trip.bus:id,name',
            'trip.route.origin:id,name',
            'trip.route.destination:id,name',
            'boardingStop.counter:id,name,address',
            'seats:id,booking_id,seat_number',
        ]);

        return new Content(
            view: 'emails.ticket-confirmed',
        );
    }
}

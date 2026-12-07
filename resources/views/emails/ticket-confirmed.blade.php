<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>SoforSeat Ticket Confirmed</title>
</head>
<body style="font-family: Arial, sans-serif; color: #0F172A; background: #F8FAFC; padding: 24px;">
    <div style="max-width: 560px; margin: 0 auto; background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 10px; padding: 24px;">
        <h2 style="margin: 0 0 8px; color: #0F172A;">Sofor<span style="color: #BE123C;">Seat</span> · Ticket Confirmed</h2>
        <p style="margin: 0 0 18px; color: #475569; font-size: 14px;">
            Your bus ticket booking is confirmed. Please arrive at the boarding counter 30 minutes before departure.
        </p>

        <table style="width: 100%; border-collapse: collapse; font-size: 14px;">
            <tr>
                <td style="padding: 6px 0; color: #64748B;">PNR</td>
                <td style="padding: 6px 0; font-weight: 700; text-align: right;">{{ $booking->pnr }}</td>
            </tr>
            <tr>
                <td style="padding: 6px 0; color: #64748B;">Operator</td>
                <td style="padding: 6px 0; font-weight: 600; text-align: right;">{{ $booking->trip?->operator?->name }}</td>
            </tr>
            <tr>
                <td style="padding: 6px 0; color: #64748B;">Route</td>
                <td style="padding: 6px 0; font-weight: 600; text-align: right;">
                    {{ $booking->trip?->route?->origin?->name }} → {{ $booking->trip?->route?->destination?->name }}
                </td>
            </tr>
            <tr>
                <td style="padding: 6px 0; color: #64748B;">Departure</td>
                <td style="padding: 6px 0; text-align: right;">{{ $booking->trip?->departure_at?->format('d M Y, h:i A') }}</td>
            </tr>
            <tr>
                <td style="padding: 6px 0; color: #64748B;">Boarding Counter</td>
                <td style="padding: 6px 0; text-align: right;">{{ $booking->boardingStop?->counter?->name ?? 'Main Terminal' }}</td>
            </tr>
            <tr>
                <td style="padding: 6px 0; color: #64748B;">Seats</td>
                <td style="padding: 6px 0; font-weight: 700; color: #BE123C; text-align: right;">
                    {{ $booking->seats->pluck('seat_number')->implode(', ') }}
                </td>
            </tr>
            <tr>
                <td style="padding: 8px 0 0; border-top: 1px solid #E2E8F0; font-weight: 700;">Total Paid</td>
                <td style="padding: 8px 0 0; border-top: 1px solid #E2E8F0; font-weight: 700; text-align: right;">
                    BDT {{ number_format($booking->total_amount) }}
                </td>
            </tr>
        </table>

        <p style="margin: 20px 0 0; font-size: 13px;">
            <a href="{{ route('bookings.ticket', $booking) }}" style="color: #BE123C; font-weight: 600;">
                View &amp; Download PDF Ticket
            </a>
        </p>
    </div>
</body>
</html>

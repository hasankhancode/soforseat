<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>SoforSeat Ticket - {{ $booking->pnr }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #0F172A; font-size: 13px; margin: 0; padding: 24px; }
        .card { border: 1px solid #CBD5E1; border-radius: 10px; padding: 24px; }
        .header { display: table; width: 100%; border-bottom: 1px solid #E2E8F0; padding-bottom: 16px; margin-bottom: 16px; }
        .header-left { display: table-cell; vertical-align: middle; }
        .header-right { display: table-cell; text-align: right; vertical-align: middle; }
        .brand { font-size: 22px; font-weight: 700; color: #0F172A; }
        .brand span { color: #BE123C; }
        .pnr-label { font-size: 11px; color: #64748B; margin: 0; }
        .pnr { font-size: 18px; font-weight: 700; margin: 2px 0 0; }
        .notice { background: #FFFBEB; border: 1px solid #FDE68A; color: #78350F; padding: 10px 12px; border-radius: 6px; font-size: 12px; margin-bottom: 18px; }
        .grid { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        .grid td { width: 50%; padding: 8px 6px 8px 0; vertical-align: top; }
        .label { font-size: 11px; color: #64748B; margin-bottom: 3px; }
        .value { font-size: 14px; font-weight: 600; color: #0F172A; }
        .sub { font-size: 12px; color: #475569; margin-top: 2px; }
        .seats { color: #BE123C; font-weight: 700; font-size: 15px; }
        .stop-box { background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 6px; padding: 10px 12px; }
        .footer { border-top: 1px solid #E2E8F0; padding-top: 14px; margin-top: 12px; display: table; width: 100%; }
        .footer-left { display: table-cell; vertical-align: middle; }
        .footer-right { display: table-cell; text-align: right; vertical-align: middle; font-size: 15px; font-weight: 700; }
        .badge { display: inline-block; padding: 3px 8px; border-radius: 4px; font-size: 11px; font-weight: 600; background: #ECFDF5; color: #065F46; border: 1px solid #A7F3D0; text-transform: uppercase; }
    </style>
</head>
<body>
    @php
        $boardingTime = $booking->boardingStop?->stop_time ?? $booking->trip?->departure_at;
        $reportingTime = $boardingTime?->copy()->subMinutes(30);
        $droppingTime = $booking->droppingStop?->stop_time ?? $booking->trip?->arrival_at;
    @endphp

    <div class="card">
        <div class="header">
            <div class="header-left">
                <div class="brand">Sofor<span>Seat</span></div>
                <div class="sub">Bangladesh Intercity Bus E-Ticket</div>
            </div>
            <div class="header-right">
                <p class="pnr-label">PNR NUMBER</p>
                <p class="pnr">{{ $booking->pnr }}</p>
            </div>
        </div>

        <div class="notice">
            <strong>Counter Reporting Time:</strong>
            Arrive at the boarding counter by <strong>{{ $reportingTime?->format('d M Y, h:i A') }}</strong>
            (30 minutes before departure).
        </div>

        <table class="grid">
            <tr>
                <td>
                    <div class="label">Passenger</div>
                    <div class="value">{{ $booking->passenger_name }}</div>
                    <div class="sub">{{ $booking->passenger_phone }}</div>
                </td>
                <td>
                    <div class="label">Operator &amp; Coach</div>
                    <div class="value">{{ $booking->trip?->operator?->name }}</div>
                    <div class="sub">{{ $booking->trip?->bus?->name }} ({{ strtoupper($booking->trip?->bus?->bus_type ?? '') }})</div>
                    @if($booking->trip?->operator?->phone)
                        <div class="sub">Helpline: {{ $booking->trip->operator->phone }}</div>
                    @endif
                </td>
            </tr>
            <tr>
                <td>
                    <div class="label">Route &amp; Schedule</div>
                    <div class="value">{{ $booking->trip?->route?->origin?->name }} to {{ $booking->trip?->route?->destination?->name }}</div>
                    <div class="sub">Departs: {{ $booking->trip?->departure_at?->format('d M Y, h:i A') }}</div>
                    <div class="sub">Est. Arrival: {{ $booking->trip?->arrival_at?->format('d M Y, h:i A') }}</div>
                </td>
                <td>
                    <div class="label">Seats</div>
                    <div class="seats">{{ $booking->seats->pluck('seat_number')->implode(', ') }}</div>
                </td>
            </tr>
            <tr>
                <td style="padding-right: 8px;">
                    <div class="stop-box">
                        <div class="label">BOARDING POINT</div>
                        <div class="value">{{ $booking->boardingStop?->counter?->name ?? ($booking->trip?->route?->origin?->name.' Counter') }}</div>
                        @if($booking->boardingStop?->counter?->address)
                            <div class="sub">{{ $booking->boardingStop->counter->address }}</div>
                        @endif
                        <div class="sub">Bus Time: {{ $boardingTime?->format('h:i A') }}</div>
                    </div>
                </td>
                <td style="padding-left: 8px;">
                    <div class="stop-box">
                        <div class="label">DROPPING POINT</div>
                        <div class="value">{{ $booking->droppingStop?->counter?->name ?? ($booking->trip?->route?->destination?->name.' Counter') }}</div>
                        @if($booking->droppingStop?->counter?->address)
                            <div class="sub">{{ $booking->droppingStop->counter->address }}</div>
                        @endif
                        <div class="sub">Est. Drop: {{ $droppingTime?->format('h:i A') }}</div>
                    </div>
                </td>
            </tr>
        </table>

        <div class="footer">
            <div class="footer-left">
                <span class="badge">{{ $booking->status }}</span>
                @if($booking->payments->first()?->card_type)
                    <span class="sub" style="margin-left: 8px;">Paid via {{ $booking->payments->first()->card_type }}</span>
                @endif
            </div>
            <div class="footer-right">
                Total Paid: BDT {{ number_format($booking->total_amount) }}
            </div>
        </div>
    </div>
</body>
</html>

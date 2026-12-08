@php $b = $booking; $salon = \App\Models\Setting::get('salon_name'); @endphp
<!DOCTYPE html>
<html>
<body style="margin:0;background:#f4f4f5;font-family:Arial,Helvetica,sans-serif;color:#18181b">
<table width="100%" cellpadding="0" cellspacing="0" style="padding:32px 12px">
<tr><td align="center">
<table width="560" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border-radius:12px;overflow:hidden">
    <tr><td style="background:#c54234;padding:24px 32px;color:#fff;font-size:20px;font-weight:bold">{{ $salon }}</td></tr>
    <tr><td style="padding:32px">
        <p style="margin:0 0 8px;font-size:18px;font-weight:bold">
            @switch($type)
                @case('confirmation') You're booked, {{ Str::before($b->customer->name, ' ') }}! @break
                @case('reminder') See you tomorrow, {{ Str::before($b->customer->name, ' ') }} @break
                @case('rescheduled') Your appointment has a new time @break
                @case('cancelled') Your appointment was cancelled @break
            @endswitch
        </p>
        <p style="margin:0 0 24px;color:#52525b">Booking code <strong>{{ $b->booking_code }}</strong></p>
        <table width="100%" cellpadding="0" cellspacing="0" style="background:#fafafa;border-radius:8px;padding:16px;font-size:14px">
            <tr><td style="padding:4px 0;color:#71717a">When</td><td style="padding:4px 0;text-align:right;font-weight:bold">{{ $b->start_at->format('l, F j, Y \a\t g:i A') }}</td></tr>
            <tr><td style="padding:4px 0;color:#71717a">Stylist</td><td style="padding:4px 0;text-align:right">{{ $b->staff->name }}</td></tr>
            @foreach ($b->items as $item)
                <tr><td style="padding:4px 0;color:#71717a">{{ $item->service_name }}</td><td style="padding:4px 0;text-align:right">{{ money($item->price) }}</td></tr>
            @endforeach
            <tr><td style="padding:8px 0 0;border-top:1px solid #e4e4e7;font-weight:bold">Total</td><td style="padding:8px 0 0;border-top:1px solid #e4e4e7;text-align:right;font-weight:bold">{{ money($b->total()) }}</td></tr>
        </table>
        @if ($type !== 'cancelled')
            <p style="margin:24px 0"><a href="{{ $manageUrl }}" style="background:#c54234;color:#fff;text-decoration:none;padding:12px 20px;border-radius:8px;font-weight:bold;display:inline-block">Reschedule or cancel</a></p>
            <p style="margin:0;color:#71717a;font-size:13px">Free changes up to {{ \App\Models\Setting::get('cancel_limit_hours') }} hours before your appointment.</p>
        @endif
        <p style="margin:24px 0 0;color:#71717a;font-size:13px">{{ \App\Models\Setting::get('address') }} · {{ \App\Models\Setting::get('phone') }}</p>
    </td></tr>
</table>
</td></tr>
</table>
</body>
</html>

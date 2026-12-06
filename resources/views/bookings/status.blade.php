@if ($asBadge ?? false)
    <span class="admin-badge admin-badge-{{ $booking->status['tone'] }}">{{ $booking->status['label'] }}</span>
@else
    {{ $booking->status['label'] }}
@endif

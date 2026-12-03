@props(['order'])

@php
    $steps = [
        ['key' => 'pending', 'title' => 'Pesanan Dibuat', 'sub' => 'Order Created'],
        ['key' => 'confirmed', 'title' => 'Dikonfirmasi', 'sub' => 'Confirmed'],
        ['key' => 'preparing', 'title' => 'Persiapan Kirim', 'sub' => 'Preparing'],
        ['key' => 'on_delivery', 'title' => 'Dalam Perjalanan', 'sub' => 'On Delivery'],
        ['key' => 'delivered', 'title' => 'Barang Diterima', 'sub' => 'Delivered'],
    ];

    $rankMap = [
        'pending' => 0,
        'confirmed' => 1,
        'preparing' => 2,
        'on_delivery' => 3,
        'delivered' => 4,
    ];

    $currentRank = $rankMap[$order->status] ?? -1;
@endphp

@if($order->status === 'cancelled')
    <div class="alert alert-danger">
        <strong>Pesanan Dibatalkan</strong> — Pesanan {{ $order->order_code }} tidak dilanjutkan ke pengiriman.
    </div>
@else
    <div class="stepper">
        @foreach($steps as $idx => $step)
            @php
                $stateClass = '';
                if ($idx < $currentRank) {
                    $stateClass = 'done';
                } elseif ($idx === $currentRank) {
                    $stateClass = $order->status === 'delivered' ? 'done' : 'current';
                }
            @endphp
            <div class="step-item {{ $stateClass }}">
                <div class="step-dot">
                    @if($idx < $currentRank || ($idx === 4 && $order->status === 'delivered'))
                        ✓
                    @else
                        {{ $idx + 1 }}
                    @endif
                </div>
                <div class="step-title">{{ $step['title'] }}</div>
                <div class="step-sub">{{ $step['sub'] }}</div>
            </div>
        @endforeach
    </div>
@endif

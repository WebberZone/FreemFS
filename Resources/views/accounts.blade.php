@foreach($accounts as $account)
    <div style="overflow-wrap:anywhere">
        <a href="https://dashboard.freemius.com/#!/live/plugins/{{ $productId }}/users/{{ $account['id'] }}/" target="_blank" rel="noopener noreferrer">{{ $account['email'] }} ↗</a>
        @forelse($account['items'] as $item)
            <p><strong>{{ $item['plan'] }}</strong><br>
            @if(isset($item['status']))
                Licence · {{ $item['status'] }}<br>
                Expiry · {{ $item['expiry'] }}<br>
                Sites · {{ $item['sites'] }} production, {{ $item['local'] }} local/staging<br>
            @else
                No matching licence<br>
            @endif
            @forelse($item['subscriptions'] as $subscription)
                {{ $subscription }}<br>
            @empty
                No subscription
            @endforelse
            </p>
        @empty
            <p>No licences or subscriptions</p>
        @endforelse
    </div>
@endforeach

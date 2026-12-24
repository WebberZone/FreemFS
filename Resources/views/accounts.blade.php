@foreach($accounts as $account)
    <div class="ffs-account">
        <a href="https://dashboard.freemius.com/#!/live/plugins/{{ $productId }}/users/{{ $account['id'] }}/" target="_blank" rel="noopener noreferrer">{{ $account['email'] }} ↗</a>
        @forelse($account['items'] as $item)
            <dl>
                <dt>Plan</dt><dd>{{ $item['plan'] }}</dd>
                @if(isset($item['status']))
                    <dt>Licence</dt><dd class="ffs-status {{ $item['status'] === 'Active' ? 'ffs-active' : 'ffs-inactive' }}">{{ $item['status'] }}</dd>
                    <dt>Expiry</dt><dd>{{ $item['expiry'] }}</dd>
                    <dt>Production sites</dt><dd>{{ $item['sites'] }}</dd>
                    <dt>Local or staging</dt><dd>{{ $item['local'] }}</dd>
                @else
                    <dt>Licence</dt><dd>No matching licence</dd>
                @endif
                <dt>Billing</dt>
                <dd>
                    @forelse($item['subscriptions'] as $subscription)
                        <div>{{ $subscription }}</div>
                    @empty
                        No subscription
                    @endforelse
                </dd>
            </dl>
        @empty
            <div>No licences or subscriptions</div>
        @endforelse
    </div>
@endforeach

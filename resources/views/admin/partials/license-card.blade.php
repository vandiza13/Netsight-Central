<article class="card">
    <div class="card-top">
        <div>
            <div class="name">{{ $license->customer_name }}</div>
            <div class="meta">{{ $license->product_name }} · {{ $license->trialRequest?->email ?: ($license->target_domain ?: '-') }}</div>
        </div>
        <span class="badge {{ $license->is_problem ? 'red' : ($license->trial_state === 'active' ? 'green' : ($license->trial_state === 'expired' ? 'amber' : 'blue')) }}">{{ $license->status_label }}</span>
    </div>
    <div class="facts">
        <div class="fact"><span>Berakhir</span><strong>{{ $license->expires_at?->format('d M Y') ?: ($license->plan === 'trial' ? 'Belum aktif' : 'Lifetime') }}</strong></div>
        <div class="fact"><span>Key</span><strong>{{ $license->masked_license_key }}</strong></div>
        <div class="fact"><span>Aktivasi</span><strong>{{ $license->installation_id ? 'Terikat' : 'Belum terikat' }} · {{ $license->activations_count }}</strong></div>
        <div class="fact"><span>Terakhir cek</span><strong>{{ $license->last_ping_at?->locale('id')->diffForHumans() ?: 'Belum pernah' }}</strong></div>
    </div>
    @include('admin.partials.license-actions', ['license' => $license])
</article>

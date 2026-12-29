<a class="card" href="{{ route('admin.licenses.show', $license->id) }}">
<div class="card-top"><div><div class="name">{{ $license->customer_name }}</div><div class="meta">{{ $license->product_name }} · {{ ucfirst($license->plan) }}</div>@if($license->contact)<div class="meta">{{ $license->contact }}</div>@endif<div class="key">{{ $license->masked_license_key }}</div></div><span class="badge {{ $license->status_tone }}">{{ $license->status_label }}</span></div>
<div class="facts">
<div class="fact"><span>Berakhir</span><strong>{{ $license->expiry_label }}</strong></div>
<div class="fact"><span>Aktivasi</span><strong>{{ $license->activation_used }} dari {{ $license->activation_limit }} instalasi</strong></div>
<div class="fact"><span>Terakhir cek</span><strong>{{ $license->last_check_at?->locale('id')->diffForHumans() ?: 'Belum pernah' }}</strong></div>
<div class="fact"><span>Instalasi</span><strong>{{ $license->installation_id ?: 'Belum terikat' }}</strong></div>
</div>
</a>

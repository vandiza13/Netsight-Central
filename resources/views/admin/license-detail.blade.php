@extends('admin.layout')
@section('title', $license->customer_name.' · Central Vandiza')
@section('content')
<a class="back" href="{{ route('admin.licenses.index') }}">← Lisensi</a>
<div class="head"><div><h1>{{ $license->customer_name }}</h1><div class="sub">{{ $license->product_name }} · {{ $license->masked_license_key }}</div></div><span class="badge {{ $license->status_tone }}">{{ $license->status_label }}</span></div>
@if(!empty($createdLicenseKey))
<section class="detail-panel" style="margin-bottom:14px;border-color:#b8e6d2;background:var(--green-soft)">
<h2>Simpan key ini</h2>
<div class="key" style="font-size:15px;color:var(--text);overflow-wrap:anywhere">{{ $createdLicenseKey }}</div>
<div class="sub">Key utuh hanya tampil sekali.</div>
</section>
@endif

<div class="detail-layout">
<aside class="detail-panel">
<h2>Ringkasan</h2>
<div class="kv">
<div><span>Pelanggan</span><strong>{{ $license->customer_name }}</strong></div>
@if($license->trialRequest?->email)<div><span>Email</span><strong>{{ $license->trialRequest->email }}</strong></div>@endif
@if($license->trialRequest?->whatsapp)<div><span>WhatsApp</span><strong>{{ $license->trialRequest->whatsapp }}</strong></div>@endif
<div><span>Produk</span><strong>{{ $license->product_name }} · {{ $license->product?->integration_label }}</strong></div>
<div><span>Plan</span><strong>{{ ucfirst($license->plan) }}</strong></div>
<div><span>Status</span><strong>{{ $license->status_label }}</strong></div>
<div><span>Berakhir</span><strong>{{ $license->expiry_label }}</strong></div>
<div><span>Key</span><strong>{{ $license->masked_license_key }}</strong></div>
@if($license->target_domain)<div><span>Domain</span><strong>{{ $license->target_domain }}</strong></div>@endif
@if($license->target_ip)<div><span>IP target</span><strong>{{ $license->target_ip }}</strong></div>@endif
<div><span>Terakhir cek</span><strong>{{ $license->last_check_at?->format('d M Y H:i') ?: 'Belum pernah' }}</strong></div>
</div>
<div style="margin-top:14px">@include('admin.partials.license-actions', ['license'=>$license,'hideDetail'=>true])</div>
</aside>

<div class="grid-list">
<section class="detail-panel">
<h2>Timeline</h2>
<div class="timeline">
<div class="timeline-item"><i class="dot"></i><div><strong>Dibuat</strong><span>{{ $license->created_at->format('d M Y H:i') }}</span></div></div>
<div class="timeline-item {{ $license->first_activated_at ? '' : 'muted' }}"><i class="dot"></i><div><strong>Diaktifkan</strong><span>{{ $license->first_activated_at?->format('d M Y H:i') ?: 'Belum' }}</span></div></div>
<div class="timeline-item {{ $license->expires_at ? '' : 'muted' }}"><i class="dot"></i><div><strong>Berakhir</strong><span>{{ $license->expiry_label }}</span></div></div>
<div class="timeline-item {{ $license->converted_at ? '' : 'muted' }}"><i class="dot"></i><div><strong>Jadi paid</strong><span>{{ $license->converted_at?->format('d M Y H:i') ?: 'Belum' }}</span></div></div>
</div>
</section>

<section class="detail-panel">
<h2>Aktivasi</h2>
<div class="sub" style="margin:-6px 0 10px">{{ $license->activation_used }} dari {{ $license->activation_limit }} instalasi aktif</div>
@if($license->activations->isEmpty())<div class="meta">Belum ada aktivasi.</div>@else
<div class="timeline">@foreach($license->activations as $activation)<div class="timeline-item"><i class="dot"></i><div><strong>{{ $activation->installation_id }}</strong><span>{{ ucfirst($activation->status) }}@if($activation->domain) · {{ $activation->domain }} @endif @if($activation->ip_address) · {{ $activation->ip_address }} @endif</span><span>Terakhir cek {{ $activation->last_seen_at?->format('d M Y H:i') ?: 'belum' }}</span></div></div>@endforeach</div>
@endif
</section>

<section class="detail-panel">
<h2>Hak akses</h2>
<div class="kv">
<div><span>Instalasi</span><strong>{{ $license->activation_limit }}</strong></div>
@if($license->product_code === 'netsight')<div><span>Batas router</span><strong>{{ $license->max_routers }}</strong></div>@endif
@foreach($license->effective_entitlements as $key=>$value)
@if(!in_array($key, ['max_installations','max_routers'], true))<div><span>{{ str_replace('_',' ',ucfirst($key)) }}</span><strong>{{ is_bool($value) ? ($value ? 'Ya' : 'Tidak') : (is_array($value) ? json_encode($value) : $value) }}</strong></div>@endif
@endforeach
</div>
</section>

<section class="detail-panel">
<h2>Riwayat</h2>
@if($license->auditLogs->isEmpty())<div class="meta">Belum ada riwayat.</div>@else
<div class="timeline">@foreach($license->auditLogs as $log)<div class="timeline-item"><i class="dot"></i><div><strong>{{ str_replace(['license.','_'],['',' '],$log->action) }}</strong><span>{{ $log->actor }} · {{ $log->created_at->format('d M Y H:i') }}</span></div></div>@endforeach</div>
@endif
</section>
</div>
</div>

<div class="sticky-actions">
@if($license->plan === 'trial' && $license->status !== 'revoked')
<form method="POST" action="{{ route('admin.licenses.convert-to-paid', $license->id) }}" onsubmit="return confirm('Ubah trial {{ addslashes($license->customer_name) }} untuk {{ addslashes($license->product_name) }} jadi paid? Key tetap sama.')">@csrf<button class="btn primary" type="submit">Jadikan paid</button></form>
@elseif($license->expires_soon || $license->is_expired)
<form method="POST" action="{{ route('admin.licenses.extend-validity', $license->id) }}" onsubmit="return confirm('Perpanjang lisensi {{ addslashes($license->customer_name) }} 30 hari?')">@csrf<button class="btn primary" type="submit">Perpanjang</button></form>
@else
<button class="btn primary" type="button" data-open="edit-modal">Edit lisensi</button>
@endif
@include('admin.partials.license-actions', ['license'=>$license,'hideDetail'=>true])
</div>

<div class="modal" id="edit-modal" aria-hidden="true"><div class="backdrop" data-close></div><section class="sheet" role="dialog" aria-modal="true" aria-labelledby="edit-title">
<div class="sheet-head"><h2 id="edit-title">Edit lisensi</h2><button class="close" type="button" data-close aria-label="Tutup">×</button></div>
<form class="form" method="POST" action="{{ route('admin.licenses.update', $license->id) }}">@csrf @method('PUT')
<div class="field"><label for="edit_customer_name">Usaha</label><input id="edit_customer_name" name="customer_name" required value="{{ old('customer_name',$license->customer_name) }}"></div>
<div class="form-grid"><div class="field"><label for="edit_target_domain">Domain</label><input id="edit_target_domain" name="target_domain" value="{{ old('target_domain',$license->target_domain) }}"></div><div class="field"><label for="edit_target_ip">IP</label><input id="edit_target_ip" name="target_ip" value="{{ old('target_ip',$license->target_ip) }}"></div></div>
<div class="form-grid"><div class="field"><label for="edit_max_routers">Batas router</label><input id="edit_max_routers" type="number" name="max_routers" min="1" required value="{{ old('max_routers',$license->max_routers) }}"></div><div class="field"><label for="edit_expires_at">Berakhir</label><input id="edit_expires_at" type="date" name="expires_at" value="{{ old('expires_at',$license->expires_at?->format('Y-m-d')) }}"></div></div>
<div class="field"><label for="edit_status">Status</label><select id="edit_status" name="status" required>@foreach(['active'=>'Aktif','suspended'=>'Suspend','expired'=>'Habis','revoked'=>'Dicabut'] as $value=>$label)<option value="{{ $value }}" @selected(old('status',$license->status)===$value)>{{ $label }}</option>@endforeach</select></div>
<div class="form-actions"><button class="btn" type="button" data-close>Batal</button><button class="btn primary" type="submit">Simpan</button></div>
</form></section></div>
@endsection
@push('scripts')<script>if(new URLSearchParams(location.search).get('edit')==='1')openModal('edit-modal')</script>@endpush

@extends('admin.layout')
@section('title','Pelanggan · Central Vandiza')
@section('content')
<div class="head"><div><h1>Pelanggan</h1><div class="sub">Semua lisensi lintas produk</div></div><button class="btn primary" type="button" data-open="create-modal">+ Lisensi baru</button></div>
<div class="toolbar"><form class="search" method="GET" action="{{ route('admin.customers.index') }}"><input type="search" name="q" value="{{ $search }}" placeholder="Cari usaha, kontak, produk, key" aria-label="Cari pelanggan"><button class="btn primary" type="submit">Cari</button></form></div>
@if($customers->isEmpty())<div class="empty"><strong>Tidak ditemukan</strong>Coba kata lain.</div>@else
<div class="grid-list">
@foreach($customers as $customer)
<section class="detail-panel">
<div class="card-top"><div><div class="name">{{ $customer['name'] }}</div>@if($customer['contact'])<div class="meta">{{ $customer['contact'] }}</div>@endif<div class="meta">{{ $customer['products']->implode(' · ') }}</div></div>@if($customer['attention'])<span class="badge amber">{{ $customer['attention'] }} perlu perhatian</span>@endif</div>
<div class="timeline" style="margin-top:8px">
@foreach($customer['licenses'] as $license)
<a class="timeline-item" href="{{ route('admin.licenses.show',$license->id) }}"><i class="dot"></i><div><strong>{{ $license->product_name }} · {{ $license->status_label }}</strong><span>{{ $license->masked_license_key }} · {{ $license->expiry_label }}</span></div></a>
@endforeach
</div>
</section>
@endforeach
</div>
@endif
@endsection

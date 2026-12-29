@extends('admin.layout')
@section('title','Produk · Central Vandiza')
@section('content')
<div class="head"><div><h1>Produk</h1><div class="sub">Katalog lisensi Vandiza Tech</div></div><button class="btn primary" type="button" data-open="create-modal">+ Lisensi baru</button></div>
<div class="grid-list">
@foreach($products as $item)
<section class="detail-panel">
<div class="card-top"><div><div class="name">{{ $item->name }}</div><div class="meta">{{ $item->description }}</div></div><span class="badge {{ $item->integration_status === 'integrated' ? 'green' : 'blue' }}">{{ $item->integration_status === 'integrated' ? 'Terintegrasi' : 'Belum terintegrasi' }}</span></div>
<div class="facts">
<div class="fact"><span>Lisensi</span><strong>{{ $item->licenses->count() }}</strong></div>
<div class="fact"><span>Trial</span><strong>{{ $item->trial_enabled ? 'Aktif' : 'Tidak' }}</strong></div>
<div class="fact"><span>Plan</span><strong>{{ $item->plans->pluck('name')->implode(' · ') ?: 'Belum ada' }}</strong></div>
<div class="fact"><span>Perlu perhatian</span><strong>{{ $item->licenses->where('needs_attention',true)->count() }}</strong></div>
</div>
<div style="margin-top:14px"><a class="btn small" href="{{ route('admin.licenses.index',['product'=>$item->code]) }}">Lihat lisensi</a></div>
</section>
@endforeach
</div>
@endsection

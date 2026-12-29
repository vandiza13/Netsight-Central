@extends('admin.layout')
@section('title','Aktivitas · Central Vandiza')
@section('content')
<div class="head"><div><h1>Aktivitas</h1><div class="sub">Riwayat lisensi dan aktivasi</div></div></div>
<form class="filter-grid" method="GET" action="{{ route('admin.activity.index') }}">
<input type="search" name="q" value="{{ $search }}" placeholder="Cari pelanggan atau kontak" aria-label="Cari aktivitas">
<select name="product" aria-label="Produk"><option value="all">Semua produk</option>@foreach($products as $item)<option value="{{ $item->code }}" @selected($product===$item->code)>{{ $item->name }}</option>@endforeach</select>
<select name="action" aria-label="Jenis kejadian"><option value="all">Semua kejadian</option>@foreach($actions as $item)<option value="{{ $item }}" @selected($action===$item)>{{ str_replace(['license.','_'],['',' '],$item) }}</option>@endforeach</select>
<button class="btn primary" type="submit">Filter</button>
</form>
@if($logs->isEmpty())<div class="empty"><strong>Tidak ditemukan</strong>Coba filter lain.</div>@else
<section class="panel">
@foreach($logs as $log)
<div class="activity-row">
@if($log->license)<a href="{{ route('admin.licenses.show',$log->license->id) }}"><strong>{{ $log->license->customer_name }}</strong> · {{ str_replace(['license.','_'],['',' '],$log->action) }}</a>@elseif(!empty($log->metadata['customer_name']))<strong>{{ $log->metadata['customer_name'] }} · {{ str_replace(['license.','_'],['',' '],$log->action) }}</strong>@else<strong>{{ str_replace(['license.','_'],['',' '],$log->action) }}</strong>@endif
<span>{{ $log->product?->name ?: 'Central' }} · {{ $log->actor }} · {{ $log->created_at->format('d M Y H:i') }}</span>
</div>
@endforeach
</section>
@endif
@endsection

@extends('admin.layout')
@section('title', 'Lisensi · Central Vandiza')
@section('content')
<div class="head">
<div><h1>Lisensi</h1><div class="sub">{{ $product === 'all' ? 'Semua produk Vandiza' : $products->firstWhere('code', $product)?->name }}</div></div>
<button class="btn primary" type="button" data-open="create-modal">+ Lisensi baru</button>
</div>

<section class="queue" aria-label="Antrean kerja">
<a class="warn {{ $filter === 'attention' ? 'active' : '' }}" href="{{ route('admin.licenses.index', array_filter(['product'=>$product,'filter'=>'attention','q'=>$search])) }}"><span>Perlu perhatian</span><strong>{{ $stats['attention'] }}</strong></a>
<a class="warn {{ $filter === 'expiring_soon' ? 'active' : '' }}" href="{{ route('admin.licenses.index', array_filter(['product'=>$product,'filter'=>'expiring_soon','q'=>$search])) }}"><span>Berakhir 7 hari</span><strong>{{ $stats['expiring_soon'] }}</strong></a>
<a class="{{ $filter === 'trial_not_activated' ? 'active' : '' }}" href="{{ route('admin.licenses.index', array_filter(['product'=>$product,'filter'=>'trial_not_activated','q'=>$search])) }}"><span>Trial belum aktif</span><strong>{{ $stats['trial_not_activated'] }}</strong></a>
<a class="warn {{ $filter === 'last_check_problem' ? 'active' : '' }}" href="{{ route('admin.licenses.index', array_filter(['product'=>$product,'filter'=>'last_check_problem','q'=>$search])) }}"><span>Terakhir cek bermasalah</span><strong>{{ $stats['last_check_problem'] }}</strong></a>
</section>

<div class="toolbar">
<form class="search" method="GET" action="{{ route('admin.licenses.index') }}">
<input type="search" name="q" value="{{ $search }}" placeholder="Cari usaha, email, WhatsApp, domain, key, instalasi" aria-label="Cari lisensi">
<input type="hidden" name="product" value="{{ $product }}"><input type="hidden" name="filter" value="{{ $filter }}">
<button class="btn primary" type="submit">Cari</button>
</form>
</div>

<nav class="views" aria-label="Tampilan lisensi">
@foreach(['all'=>'Semua','attention'=>'Perlu perhatian','trial'=>'Trial','paid'=>'Paid','expired'=>'Berakhir','revoked'=>'Dicabut'] as $value=>$label)
<a class="chip {{ $filter === $value ? 'active' : '' }}" href="{{ route('admin.licenses.index', array_filter(['product'=>$product,'filter'=>$value,'q'=>$search])) }}">{{ $label }}</a>
@endforeach
</nav>

<form class="product-picker" method="GET" action="{{ route('admin.licenses.index') }}">
<input type="hidden" name="q" value="{{ $search }}"><input type="hidden" name="filter" value="{{ $filter }}">
<label class="meta" for="product-picker">Produk</label>
<select id="product-picker" name="product" onchange="this.form.submit()">
<option value="all" @selected($product === 'all')>Semua produk · {{ $stats['all_total'] }}</option>
@foreach($products->where('integration_status','integrated') as $item)
<option value="{{ $item->code }}" @selected($product === $item->code)>{{ $item->name }} · {{ $productStats[$item->code]['total'] ?? 0 }}</option>
@endforeach
</select>
<a class="btn small" href="{{ route('admin.products.index') }}">Katalog produk</a>
</form>

@if($licenses->isEmpty())
<div class="empty"><strong>{{ $search !== '' || $filter !== 'all' ? 'Tidak ditemukan' : 'Belum ada lisensi' }}</strong>{{ $search !== '' || $filter !== 'all' ? 'Coba kata lain atau reset filter.' : 'Buat lisensi pertama untuk mulai.' }}<br>@if($search !== '' || $filter !== 'all')<a class="btn" href="{{ route('admin.licenses.index', ['product'=>$product]) }}">Reset filter</a>@else<button class="btn primary" type="button" data-open="create-modal">Lisensi baru</button>@endif</div>
@else
<div class="cards">@foreach($licenses as $license)@include('admin.partials.license-card', ['license'=>$license])@endforeach</div>
<section class="panel table-wrap">
<table>
<thead><tr><th>Pelanggan</th><th>Produk</th><th>Status</th><th>Berakhir</th><th>Aktivasi</th><th>Terakhir cek</th><th></th></tr></thead>
<tbody>
@foreach($licenses as $license)
<tr data-href="{{ route('admin.licenses.show', $license->id) }}">
<td><a class="name" href="{{ route('admin.licenses.show', $license->id) }}">{{ $license->customer_name }}</a>@if($license->contact)<div class="meta">{{ $license->contact }}</div>@endif<div class="key">{{ $license->masked_license_key }}</div></td>
<td>{{ $license->product_name }}<div class="meta">{{ ucfirst($license->plan) }}@if($license->product_code === 'netsight') · {{ $license->max_routers }} router @endif</div></td>
<td><span class="badge {{ $license->status_tone }}">{{ $license->status_label }}</span>@if($license->attention_label && $license->attention_label !== $license->status_label)<div class="meta">{{ $license->attention_label }}</div>@endif</td>
<td>{{ $license->expiry_label }}</td>
<td>{{ $license->activation_used }} dari {{ $license->activation_limit }} instalasi<div class="meta">{{ $license->installation_id ?: 'Belum terikat' }}</div></td>
<td>{{ $license->last_check_at?->locale('id')->diffForHumans() ?: 'Belum pernah' }}@if($license->last_check_at)<div class="meta">{{ $license->last_check_at->format('d M Y H:i') }}</div>@endif</td>
<td>@include('admin.partials.license-actions', ['license'=>$license])</td>
</tr>
@endforeach
</tbody></table>
</section>
@endif
@endsection

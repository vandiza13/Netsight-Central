<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $product === 'all' ? 'Lisensi' : 'Lisensi '.$products->firstWhere('code', $product)?->name }} · Central Vandiza</title>
    <meta name="theme-color" content="#060a13">
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' rx='14' fill='%232563eb'/%3E%3Cpath d='M18 16l14 34 14-34h-9l-5 15-5-15z' fill='white'/%3E%3C/svg%3E">
    <style>
        :root{color-scheme:dark;--bg:#060a13;--panel:#0c1424;--panel2:#111c31;--panel3:#0a1120;--line:#21304d;--line2:#2b3d5f;--text:#f5f8fc;--muted:#94a6bf;--faint:#6f819d;--blue:#4f8cff;--blue2:#2563eb;--green:#34d399;--amber:#fbbf24;--red:#fb7185;--shadow:0 18px 50px rgba(0,0,0,.28)}
        *{box-sizing:border-box}body{margin:0;background:radial-gradient(900px 420px at 50% -180px,rgba(37,99,235,.18),transparent 65%),var(--bg);color:var(--text);font-family:ui-sans-serif,system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;-webkit-font-smoothing:antialiased}
        a{color:inherit;text-decoration:none}button,input,select{font:inherit}button{cursor:pointer}
        .top{position:sticky;top:0;z-index:20;background:rgba(7,11,20,.92);backdrop-filter:blur(12px);border-bottom:1px solid var(--line)}
        .top-in,.wrap{width:min(1280px,100%);margin:auto;padding-left:18px;padding-right:18px}
        .top-in{min-height:62px;display:flex;align-items:center;justify-content:space-between;gap:14px}
        .brand{display:flex;align-items:center;gap:11px;min-width:0}.mark{width:36px;height:36px;border-radius:10px;background:linear-gradient(145deg,#2563eb,#0ea5e9);display:grid;place-items:center;font-weight:900;flex:0 0 auto}
        .brand strong{display:block;font-size:17px;letter-spacing:-.02em}.brand span{display:block;color:var(--muted);font-size:12px;margin-top:1px}
        .online{color:var(--green);font-size:13px;white-space:nowrap}.online i{display:inline-block;width:8px;height:8px;border-radius:50%;background:var(--green);margin-right:7px}
        .wrap{padding-top:20px;padding-bottom:48px}.head{display:flex;justify-content:space-between;align-items:flex-end;gap:16px;margin-bottom:16px}
        h1{font-size:28px;line-height:1.05;margin:0;letter-spacing:-.035em}.sub{color:var(--muted);font-size:13px;margin-top:7px}.eyebrow{color:#7db0ff;font-size:11px;font-weight:850;letter-spacing:.12em;text-transform:uppercase;margin-bottom:7px}
        .btn{border:1px solid var(--line);background:var(--panel2);color:var(--text);border-radius:11px;padding:9px 14px;font-size:13px;font-weight:750;display:inline-flex;align-items:center;justify-content:center;gap:7px;min-height:42px;transition:border-color .15s,background .15s,transform .15s}.btn:active{transform:translateY(1px)}button:focus-visible,a:focus-visible,input:focus-visible,select:focus-visible{outline:2px solid var(--blue);outline-offset:2px}
        .btn:hover{border-color:#38527d}.btn.primary{background:var(--blue2);border-color:var(--blue2)}.btn.good{color:var(--green)}.btn.danger{color:var(--red)}.btn.warn{color:var(--amber)}.btn.small{min-height:34px;padding:6px 10px;font-size:12px}
        .alert{border-radius:12px;padding:12px 14px;margin-bottom:14px;font-size:14px;border:1px solid}.alert.ok{background:rgba(52,211,153,.1);border-color:rgba(52,211,153,.35);color:#a7f3d0}.alert.err{background:rgba(251,113,133,.1);border-color:rgba(251,113,133,.35);color:#fecdd3}
        .product-tabs{display:flex;gap:8px;overflow-x:auto;padding-bottom:4px;margin-bottom:12px;scrollbar-width:none}.product-tabs::-webkit-scrollbar{display:none}.product-tab{white-space:nowrap;border:1px solid var(--line);background:var(--panel);border-radius:999px;padding:9px 13px;color:var(--muted);font-size:13px;font-weight:750}.product-tab b{color:var(--text);margin-left:6px}.product-tab.active{background:#173766;color:#dbeafe;border-color:#2d5da3}.metrics{display:grid;grid-template-columns:repeat(2,1fr);border:1px solid var(--line);border-radius:16px;overflow:hidden;background:var(--panel);margin-bottom:12px}.metric{padding:14px;border-right:1px solid var(--line);border-bottom:1px solid var(--line)}.metric:nth-child(2n){border-right:0}.metric:nth-child(n+3){border-bottom:0}.metric span{color:var(--muted);font-size:12px;font-weight:750}.metric strong{display:block;font-size:24px;margin-top:3px}.metric.attention strong{color:var(--amber)}.menu{position:relative}.menu summary{list-style:none;width:38px;height:38px;display:grid;place-items:center;border:1px solid var(--line);border-radius:10px;background:var(--panel2);cursor:pointer;font-weight:900}.menu summary::-webkit-details-marker{display:none}.menu-list{position:absolute;right:0;top:44px;z-index:5;min-width:170px;padding:6px;background:#101b2e;border:1px solid var(--line2);border-radius:12px;box-shadow:var(--shadow)}.menu-list button{width:100%;justify-content:flex-start;border:0;background:transparent}.row-actions{display:flex;align-items:center;gap:8px}.detail-section{margin-top:18px}.detail-section h3{font-size:13px;margin:0 0 9px;color:var(--muted);text-transform:uppercase;letter-spacing:.06em}.timeline{display:grid;gap:0}.timeline-item{display:grid;grid-template-columns:10px 1fr;gap:10px;padding:9px 0;border-bottom:1px solid var(--line);font-size:13px}.timeline-item:last-child{border-bottom:0}.dot{width:8px;height:8px;border-radius:50%;background:var(--blue);margin-top:5px}.timeline-item span{color:var(--muted);display:block;margin-top:2px}.products{display:none;gap:10px;overflow-x:auto;padding:2px 2px 8px;margin:0 -2px 16px;scrollbar-width:none;scroll-snap-type:x proximity}.products::-webkit-scrollbar{display:none}.product{flex:0 0 150px;scroll-snap-align:start;background:linear-gradient(180deg,rgba(255,255,255,.025),transparent),var(--panel);border:1px solid var(--line);border-radius:16px;padding:15px;min-height:98px;display:flex;flex-direction:column;transition:border-color .15s,background .15s}.product:hover{border-color:var(--line2)}.product.active{border-color:var(--blue);box-shadow:inset 0 0 0 1px var(--blue),0 10px 30px rgba(37,99,235,.12)}.product strong{display:block;font-size:15px;letter-spacing:-.01em}.product span{display:block;color:var(--muted);font-size:12px;margin-top:5px}.product b{display:block;font-size:23px;line-height:1;margin-top:auto;padding-top:12px;letter-spacing:-.03em}.section-head{display:flex;align-items:center;justify-content:space-between;gap:12px;margin:0 0 10px}.section-title{font-size:12px;color:var(--muted);font-weight:850;text-transform:uppercase;letter-spacing:.09em;margin:0}.section-note{color:var(--faint);font-size:12px}.stats{display:grid;grid-template-columns:repeat(2,1fr);gap:10px;margin-bottom:14px}
        .stat{background:var(--panel);border:1px solid var(--line);border-radius:14px;padding:13px;min-height:76px;transition:border-color .15s}.stat:hover{border-color:var(--line2)}.stat.active{border-color:var(--blue);box-shadow:inset 0 0 0 1px var(--blue)}
        .stat span{color:var(--muted);font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:.06em}.stat strong{display:block;font-size:28px;margin-top:5px}.stat small{color:var(--muted)}
        .toolbar{display:grid;gap:10px;margin:14px 0 12px}.search{display:flex;gap:8px}.search input{flex:1;min-width:0}
        input::placeholder{color:#7f91ab}input,select{font-variant-numeric:tabular-nums;width:100%;background:#08101f;border:1px solid var(--line);color:var(--text);border-radius:10px;padding:11px 12px;outline:none}input:focus,select:focus{border-color:var(--blue)}
        .filters{display:flex;gap:8px;overflow-x:auto;padding-bottom:2px;scrollbar-width:none}.filters::-webkit-scrollbar{display:none}
        .chip{white-space:nowrap;border:1px solid var(--line);background:var(--panel);border-radius:999px;padding:8px 12px;font-size:13px;color:var(--muted);font-weight:700}.chip.active{background:#173766;color:#dbeafe;border-color:#2d5da3}
        .panel{background:var(--panel);border:1px solid var(--line);border-radius:18px;overflow:hidden;box-shadow:var(--shadow)}.panel-head{display:flex;justify-content:space-between;gap:12px;align-items:center;padding:14px 16px;border-bottom:1px solid var(--line)}
        .panel-head strong{font-size:15px}.panel-head span{color:var(--muted);font-size:13px}
        .cards{display:grid;gap:10px;padding:12px}.card{border:1px solid var(--line);border-radius:16px;padding:16px;background:var(--panel3)}
        .card-top{display:flex;justify-content:space-between;gap:12px;align-items:flex-start}.name{font-weight:800;font-size:16px;overflow-wrap:anywhere}.meta{color:var(--muted);font-size:13px;margin-top:3px;overflow-wrap:anywhere}
        .badge{display:inline-flex;align-items:center;border-radius:999px;padding:5px 9px;font-size:12px;font-weight:800;white-space:nowrap;border:1px solid var(--line);color:var(--muted)}
        .badge.green{color:var(--green);border-color:rgba(52,211,153,.4);background:rgba(52,211,153,.08)}.badge.amber{color:var(--amber);border-color:rgba(251,191,36,.4);background:rgba(251,191,36,.08)}.badge.red{color:var(--red);border-color:rgba(251,113,133,.4);background:rgba(251,113,133,.08)}.badge.blue{color:#93c5fd;border-color:rgba(59,130,246,.45);background:rgba(59,130,246,.1)}
        .facts{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin:13px 0}.fact span{display:block;color:var(--muted);font-size:11px;text-transform:uppercase;letter-spacing:.05em;font-weight:700}.fact strong{display:block;font-size:13px;margin-top:3px;overflow-wrap:anywhere}
        .actions{display:flex;flex-wrap:wrap;gap:8px}.actions form{margin:0}
        .table-wrap{display:none;overflow-x:auto}table{width:100%;border-collapse:collapse;min-width:980px}th,td{text-align:left;padding:14px 16px;border-bottom:1px solid var(--line);vertical-align:middle}th{color:var(--faint);font-size:11px;text-transform:uppercase;letter-spacing:.07em;background:#0a1220;position:sticky;top:0;z-index:1}tbody tr:last-child td{border-bottom:0}td{font-size:14px}tbody tr:hover{background:rgba(59,130,246,.04)}
        .empty{padding:54px 18px;text-align:center;color:var(--muted)}.empty-mark{width:44px;height:44px;margin:0 auto 12px;border:1px solid var(--line);border-radius:14px;display:grid;place-items:center;color:var(--blue);font-weight:900;background:var(--panel2)}.empty strong{display:block;color:var(--text);margin-bottom:5px}
        .modal{position:fixed;inset:0;z-index:50;display:none}.modal.open{display:block}.backdrop{position:absolute;inset:0;background:rgba(0,0,0,.68)}
        .sheet{position:absolute;left:0;right:0;bottom:0;max-height:92vh;overflow:auto;background:var(--panel);border-top:1px solid var(--line);border-radius:22px 22px 0 0;padding:22px;box-shadow:var(--shadow)}
        .sheet-head{display:flex;justify-content:space-between;align-items:flex-start;gap:14px;margin-bottom:16px}.sheet h2{font-size:20px;margin:0}.close{width:38px;height:38px;border-radius:10px;border:1px solid var(--line);background:var(--panel2);color:var(--text);font-size:20px}
        .form{display:grid;gap:12px}.field label{display:block;color:var(--muted);font-size:12px;font-weight:700;margin-bottom:6px}.form-actions{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-top:4px}
        .detail-grid{display:grid;gap:0;border:1px solid var(--line);border-radius:12px;overflow:hidden}.detail-row{display:grid;grid-template-columns:130px 1fr;gap:12px;padding:11px 12px;border-bottom:1px solid var(--line);font-size:13px}.detail-row:last-child{border-bottom:0}.detail-row span{color:var(--muted)}.detail-row strong{overflow-wrap:anywhere}
        .detail-actions{display:flex;flex-wrap:wrap;gap:8px;margin-top:14px}.detail-actions form{margin:0}
        @media(min-width:760px){.metrics{grid-template-columns:repeat(4,1fr)}.metric{border-bottom:0}.metric:nth-child(2n){border-right:1px solid var(--line)}.metric:last-child{border-right:0}.products{display:grid;grid-template-columns:repeat(auto-fit,minmax(128px,1fr));overflow:visible}.product{flex:none}.stats{grid-template-columns:repeat(4,1fr)}.toolbar{grid-template-columns:minmax(300px,460px) 1fr;align-items:center}.filters{justify-content:flex-start}}@media(min-width:1024px){.cards{display:none}.table-wrap{display:block}.sheet{left:auto;top:0;bottom:0;width:min(480px,100%);max-height:none;border-radius:0;border-top:0;border-left:1px solid var(--line)}.form-grid{display:grid;grid-template-columns:1fr 1fr;gap:12px}}
    </style>
</head>
<body>
<header class="top">
    <div class="top-in">
        <div class="brand"><div class="mark">V</div><div><strong>Central Vandiza</strong><span>Pusat lisensi</span></div></div>
        <div class="online">Admin</div>
    </div>
</header>

<main class="wrap">
    <div class="head">
        <div><h1>Lisensi</h1><div class="sub">{{ $product !== 'all' ? $products->firstWhere('code',$product)?->name : 'Semua produk Vandiza' }}</div></div>
        <button class="btn primary" type="button" data-open="create-modal">+ Lisensi</button>
    </div>

    @if(session('success'))<div class="alert ok">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert err">{{ $errors->first() }}</div>@endif

    <nav class="product-tabs" aria-label="Produk Vandiza">
        <a class="product-tab {{ $product === 'all' ? 'active' : '' }}" href="{{ route('admin.licenses.index', array_filter(['product' => 'all', 'filter' => $filter, 'q' => $search])) }}">Semua <b>{{ $stats['all_total'] }}</b></a>
        @foreach($products as $item)
            <a class="product-tab {{ $product === $item->code ? 'active' : '' }}" href="{{ route('admin.licenses.index', array_filter(['product' => $item->code, 'filter' => $filter, 'q' => $search])) }}">{{ $item->name }} <b>{{ $productStats[$item->code]['total'] ?? 0 }}</b></a>
        @endforeach
    </nav>

    <section class="metrics" aria-label="Ringkasan lisensi">
        <a class="metric attention" href="{{ route('admin.licenses.index', array_filter(['product' => $product, 'filter' => 'attention', 'q' => $search])) }}"><span>Perlu perhatian</span><strong>{{ $stats['attention'] }}</strong></a>
        <a class="metric" href="{{ route('admin.licenses.index', array_filter(['product' => $product, 'filter' => 'expiring_soon', 'q' => $search])) }}"><span>Berakhir ≤7 hari</span><strong>{{ $stats['expiring_soon'] }}</strong></a>
        <a class="metric" href="{{ route('admin.licenses.index', array_filter(['product' => $product, 'filter' => 'trial_active', 'q' => $search])) }}"><span>Trial aktif</span><strong>{{ $stats['trial_active'] }}</strong></a>
        <a class="metric" href="{{ route('admin.licenses.index', array_filter(['product' => $product, 'filter' => 'paid', 'q' => $search])) }}"><span>Paid</span><strong>{{ $stats['paid'] }}</strong></a>
    </section>

    <div class="toolbar">
        <form class="search" method="GET" action="{{ route('admin.licenses.index') }}">
            <input type="search" name="q" value="{{ $search }}" placeholder="Cari usaha, email, domain, key, instalasi" aria-label="Cari lisensi">
            <input type="hidden" name="product" value="{{ $product }}">
            <input type="hidden" name="filter" value="{{ $filter }}">
            <button class="btn" type="submit">Cari</button>
        </form>
        <nav class="filters" aria-label="Filter lisensi">
            @foreach(['all' => 'Semua', 'attention' => 'Perlu perhatian', 'expiring_soon' => 'Berakhir ≤7 hari', 'trial_active' => 'Trial aktif', 'trial_not_activated' => 'Belum aktif', 'trial_expired' => 'Trial habis', 'paid' => 'Paid', 'problem' => 'Bermasalah'] as $value => $label)
                <a class="chip {{ $filter === $value ? 'active' : '' }}" href="{{ route('admin.licenses.index', array_filter(['product' => $product, 'filter' => $value, 'q' => $search])) }}">{{ $label }}</a>
            @endforeach
        </nav>
    </div>

    <section class="panel">
        <div class="panel-head"><strong>{{ $licenses->count() }} lisensi</strong><span>{{ $search !== '' ? 'Hasil: '.$search : '' }}</span></div>

        @if($licenses->isEmpty())
            <div class="empty"><div class="empty-mark">V</div><strong>{{ $search !== '' || $filter !== 'all' ? 'Tidak ditemukan' : 'Belum ada lisensi' }}</strong>{{ $search !== '' || $filter !== 'all' ? 'Coba kata lain atau reset filter.' : 'Buat lisensi pertama untuk mulai.' }}<div style="margin-top:16px">@if($search !== '' || $filter !== 'all')<a class="btn" href="{{ route('admin.licenses.index', ['product' => $product]) }}">Reset filter</a>@else<button class="btn primary" type="button" data-open-create>Buat lisensi</button>@endif</div></div>
        @else
            <div class="cards">
                @foreach($licenses as $license)
                    @include('admin.partials.license-card', ['license' => $license])
                @endforeach
            </div>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Pelanggan</th><th>Produk</th><th>Status</th><th>Berakhir</th><th>Aktivasi</th><th></th></tr></thead>
                    <tbody>
                    @foreach($licenses as $license)
                        <tr>
                            <td><button class="name" type="button" onclick="showDetail({{ $license->id }})" style="border:0;background:none;color:inherit;padding:0;text-align:left;cursor:pointer">{{ $license->customer_name }}</button><div class="meta">{{ $license->trialRequest?->email ?: ($license->target_domain ?: '-') }}</div><div class="meta">{{ $license->masked_license_key }}</div></td>
                            <td>{{ $license->product_name }}<div class="meta">{{ ucfirst($license->plan) }}@if($license->product_code === 'netsight') · {{ $license->max_routers }} router @endif</div></td>
                            <td><span class="badge {{ $license->is_problem ? 'red' : ($license->trial_state === 'active' ? 'green' : ($license->trial_state === 'expired' || $license->expires_soon ? 'amber' : 'blue')) }}">{{ $license->status_label }}</span>@if($license->attention_label && $license->attention_label !== $license->status_label)<div class="meta">{{ $license->attention_label }}</div>@endif</td>
                            <td>{{ $license->expires_at?->format('d M Y') ?: ($license->plan === 'trial' ? 'Belum aktif' : 'Lifetime') }}<div class="meta">{{ $license->expires_at?->locale('id')->diffForHumans() }}</div></td>
                            <td>{{ $license->installation_id ? 'Terikat' : 'Belum terikat' }}<div class="meta">{{ $license->activations_count }} aktivasi · {{ $license->last_ping_at?->locale('id')->diffForHumans() ?: 'belum cek' }}</div></td>
                            <td>@include('admin.partials.license-actions', ['license' => $license])</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</main>

<div class="modal" id="create-modal" aria-hidden="true">
    <div class="backdrop" data-close></div>
    <section class="sheet" role="dialog" aria-modal="true" aria-labelledby="create-title">
        <div class="sheet-head"><h2 id="create-title">Lisensi baru</h2><button class="close" type="button" data-close aria-label="Tutup">×</button></div>
        <form class="form" method="POST" action="{{ route('admin.licenses.store') }}">
            @csrf
            <div class="form-grid">
                <div class="field"><label for="product_code">Produk</label><select id="product_code" name="product_code" required>
                    @foreach($products as $item)<option value="{{ $item->code }}" @selected(old('product_code', $product === 'all' ? 'netsight' : $product) === $item->code)>{{ $item->name }} · {{ $item->integration_status === 'integrated' ? 'Terintegrasi' : 'Belum terintegrasi' }}</option>@endforeach
                </select></div>
                <div class="field"><label for="plan_code">Plan</label><select id="plan_code" name="plan_code" required><option value="paid" @selected(old('plan_code','paid') === 'paid')>Paid</option><option value="trial" @selected(old('plan_code') === 'trial')>Trial</option></select></div>
            </div>
            <div class="field"><label for="customer_name">Usaha</label><input id="customer_name" name="customer_name" required value="{{ old('customer_name') }}"></div>
            <div class="form-grid">
                <div class="field"><label for="target_domain">Domain</label><input id="target_domain" name="target_domain" placeholder="opsional" value="{{ old('target_domain') }}"></div>
                <div class="field"><label for="target_ip">IP</label><input id="target_ip" name="target_ip" placeholder="opsional" value="{{ old('target_ip') }}"></div>
            </div>
            <div class="form-grid">
                <div class="field"><label for="max_routers">Batas router</label><input id="max_routers" type="number" name="max_routers" min="1" value="{{ old('max_routers', 5) }}" required></div>
                <div class="field"><label for="expires_at">Berakhir</label><input id="expires_at" type="date" name="expires_at" value="{{ old('expires_at') }}"></div>
            </div>
            <div class="sub">Produk katalog bisa dibuatkan lisensi. Integrasi validasi menyusul per produk.</div>
            <div class="form-actions"><button class="btn" type="button" data-close>Batal</button><button class="btn primary" type="submit">Buat</button></div>
        </form>
    </section>
</div>

<div class="modal" id="detail-modal" aria-hidden="true">
    <div class="backdrop" data-close></div>
    <section class="sheet" role="dialog" aria-modal="true" aria-labelledby="detail-title">
        <div class="sheet-head"><div><h2 id="detail-title">Detail</h2><div class="sub" id="detail-status"></div></div><button class="close" type="button" data-close aria-label="Tutup">×</button></div>
        <div class="detail-grid" id="detail-grid"></div><section class="detail-section"><h3>Aktivasi</h3><div id="detail-activations"></div></section><section class="detail-section"><h3>Riwayat</h3><div class="timeline" id="detail-history"></div></section>
        <div class="detail-actions" id="detail-actions"></div>
    </section>
</div>

<div class="modal" id="edit-modal" aria-hidden="true">
    <div class="backdrop" data-close></div>
    <section class="sheet" role="dialog" aria-modal="true" aria-labelledby="edit-title">
        <div class="sheet-head"><h2 id="edit-title">Edit lisensi</h2><button class="close" type="button" data-close aria-label="Tutup">×</button></div>
        <form class="form" id="edit-form" method="POST">
            @csrf @method('PUT')
            <div class="field"><label for="edit_customer_name">Usaha</label><input id="edit_customer_name" name="customer_name" required></div>
            <div class="form-grid">
                <div class="field"><label for="edit_target_domain">Domain</label><input id="edit_target_domain" name="target_domain"></div>
                <div class="field"><label for="edit_target_ip">IP</label><input id="edit_target_ip" name="target_ip"></div>
            </div>
            <div class="form-grid">
                <div class="field"><label for="edit_max_routers">Batas router</label><input id="edit_max_routers" type="number" name="max_routers" min="1" required></div>
                <div class="field"><label for="edit_expires_at">Berakhir</label><input id="edit_expires_at" type="date" name="expires_at"></div>
            </div>
            <div class="field"><label for="edit_status">Status</label><select id="edit_status" name="status" required><option value="active">Aktif</option><option value="suspended">Suspend</option><option value="expired">Habis</option><option value="revoked">Dicabut</option></select></div>
            <div class="form-actions"><button class="btn" type="button" data-close>Batal</button><button class="btn primary" type="submit">Simpan</button></div>
        </form>
    </section>
</div>

@php
    $detailData = $licenses->map(fn ($license) => [
        'id' => $license->id,
        'customer_name' => $license->customer_name,
        'product_name' => $license->product_name,
        'product_code' => $license->product_code,
        'integration_label' => $license->product?->integration_label,
        'email' => $license->trialRequest?->email,
        'whatsapp' => $license->trialRequest?->whatsapp,
        'domain' => $license->target_domain,
        'ip' => $license->target_ip,
        'plan' => $license->plan,
        'status' => $license->status,
        'status_label' => $license->status_label,
        'masked_key' => $license->masked_license_key,
        'max_routers' => $license->max_routers,
        'installation_id' => $license->installation_id,
        'first_activated_at' => $license->first_activated_at?->format('d M Y H:i'),
        'expires_at' => $license->expires_at?->format('d M Y H:i'),
        'expires_date' => $license->expires_at?->format('Y-m-d'),
        'last_ping_at' => $license->last_ping_at?->format('d M Y H:i'),
        'last_ping_ip' => $license->last_ping_ip,
        'converted_at' => $license->converted_at?->format('d M Y H:i'),
        'activations' => $license->activations->map(fn ($a) => ['installation_id' => $a->installation_id, 'status' => $a->status, 'domain' => $a->domain, 'ip' => $a->ip_address, 'last_seen_at' => $a->last_seen_at?->format('d M Y H:i')])->values(),
        'audit_logs' => $license->auditLogs->map(fn ($log) => ['action' => $log->action, 'actor' => $log->actor, 'created_at' => $log->created_at?->format('d M Y H:i')])->values(),
    ])->keyBy('id');
@endphp
<script type="application/json" id="license-data">@json($detailData)</script>
<script>
const licenses = JSON.parse(document.getElementById('license-data').textContent);
const csrf = document.querySelector('meta[name="csrf-token"]').content;
function openModal(id){const m=document.getElementById(id);m.classList.add('open');m.setAttribute('aria-hidden','false');document.body.style.overflow='hidden'}
function closeModals(){document.querySelectorAll('.modal.open').forEach(m=>{m.classList.remove('open');m.setAttribute('aria-hidden','true')});document.body.style.overflow=''}
document.querySelectorAll('[data-open]').forEach(b=>b.addEventListener('click',()=>openModal(b.dataset.open)));
document.querySelectorAll('[data-close]').forEach(b=>b.addEventListener('click',closeModals));
document.addEventListener('keydown',e=>{if(e.key==='Escape')closeModals()});
function actionForm(url,label,cls,confirmText,method='POST'){
    const form=document.createElement('form');form.method='POST';form.action=url;
    form.innerHTML=`<input type="hidden" name="_token" value="${csrf}">`+(method!=='POST'?`<input type="hidden" name="_method" value="${method}">`:'');
    const button=document.createElement('button');button.type='submit';button.className='btn small '+cls;button.textContent=label;form.appendChild(button);
    if(confirmText)form.addEventListener('submit',e=>{if(!confirm(confirmText))e.preventDefault()});
    return form;
}
function showDetail(id){
    const x=licenses[id];if(!x)return;
    document.getElementById('detail-title').textContent=x.customer_name;
    document.getElementById('detail-status').textContent=x.status_label+' · '+x.masked_key;
    const rows=[['Produk',x.product_name+' · '+x.integration_label],['Email',x.email],['WhatsApp',x.whatsapp],['Domain',x.domain],['IP target',x.ip],['Plan',x.plan],['Batas router',x.product_code==='netsight'?x.max_routers:null],['Installation ID',x.installation_id||'Belum terikat'],['Aktivasi pertama',x.first_activated_at||'Belum'],['Berakhir',x.expires_at||(x.plan==='trial'?'Belum aktif':'Lifetime')],['Terakhir cek',x.last_ping_at||'Belum pernah'],['IP terakhir',x.last_ping_ip],['Konversi',x.converted_at]];
    document.getElementById('detail-grid').innerHTML=rows.filter(r=>r[1]!==null&&r[1]!==undefined&&r[1]!=='').map(r=>`<div class="detail-row"><span>${r[0]}</span><strong></strong></div>`).join('');
    [...document.querySelectorAll('#detail-grid strong')].forEach((el,i)=>el.textContent=rows.filter(r=>r[1]!==null&&r[1]!==undefined&&r[1]!=='')[i][1]);
    const act=document.getElementById('detail-activations');
    act.innerHTML=x.activations.length?x.activations.map(a=>`<div class="timeline-item"><i class="dot"></i><div><strong></strong><span></span></div></div>`).join(''):'<div class="meta">Belum ada aktivasi.</div>';
    [...act.querySelectorAll('.timeline-item')].forEach((el,i)=>{el.querySelector('strong').textContent=x.activations[i].installation_id||'Instalasi';el.querySelector('span').textContent=[x.activations[i].status,x.activations[i].domain,x.activations[i].last_seen_at].filter(Boolean).join(' · ')});
    const hist=document.getElementById('detail-history');
    hist.innerHTML=x.audit_logs.length?x.audit_logs.map(()=>`<div class="timeline-item"><i class="dot"></i><div><strong></strong><span></span></div></div>`).join(''):'<div class="meta">Belum ada riwayat.</div>';
    [...hist.querySelectorAll('.timeline-item')].forEach((el,i)=>{el.querySelector('strong').textContent=x.audit_logs[i].action.replaceAll('.',' ');el.querySelector('span').textContent=[x.audit_logs[i].actor,x.audit_logs[i].created_at].filter(Boolean).join(' · ')});
    const actions=document.getElementById('detail-actions');actions.innerHTML='';
    const edit=document.createElement('button');edit.className='btn small';edit.textContent='Edit';edit.onclick=()=>showEdit(id);actions.appendChild(edit);
    if(x.plan==='trial'&&x.status!=='revoked')actions.appendChild(actionForm(`/admin/licenses/${id}/convert-to-paid`,'Jadikan Paid','good',`Ubah ${x.customer_name} jadi Paid?`));
    if(x.status!=='revoked')actions.appendChild(actionForm(`/admin/licenses/${id}/revoke`,'Cabut','danger',`Cabut lisensi ${x.customer_name}?`));
    actions.appendChild(actionForm(`/admin/licenses/${id}`,'Hapus','danger',`Hapus lisensi ${x.customer_name}?`,'DELETE'));
    openModal('detail-modal');
}
function showEdit(id){
    const x=licenses[id];if(!x)return;closeModals();
    document.getElementById('edit-form').action=`/admin/licenses/${id}`;
    document.getElementById('edit_customer_name').value=x.customer_name||'';
    document.getElementById('edit_target_domain').value=x.domain||'';
    document.getElementById('edit_target_ip').value=x.ip||'';
    document.getElementById('edit_max_routers').value=x.max_routers||5;
    document.getElementById('edit_expires_at').value=x.expires_date||'';
    document.getElementById('edit_status').value=x.status||'active';
    openModal('edit-modal');
}
const detailId=new URLSearchParams(location.search).get('detail');if(detailId&&licenses[detailId])showDetail(detailId);
</script>
</body>
</html>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="theme-color" content="#f4f6f9">
<title>@yield('title', 'Central Vandiza')</title>
<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' rx='14' fill='%231d4ed8'/%3E%3Cpath d='M18 16l14 34 14-34h-9l-5 15-5-15z' fill='white'/%3E%3C/svg%3E">
<style>
:root{color-scheme:light;--bg:#f4f6f9;--surface:#fff;--surface2:#f8fafc;--line:#dfe5ee;--line2:#cbd5e1;--text:#10233f;--muted:#61738c;--faint:#8494aa;--blue:#1d4ed8;--blue-soft:#eaf0ff;--green:#087f5b;--green-soft:#e6f7f0;--amber:#9a6700;--amber-soft:#fff4d6;--red:#c92a2a;--red-soft:#fff0f0;--shadow:0 10px 30px rgba(16,35,63,.07)}
*{box-sizing:border-box}html{scroll-behavior:smooth}body{margin:0;background:var(--bg);color:var(--text);font-family:ui-sans-serif,system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;-webkit-font-smoothing:antialiased}
a{color:inherit;text-decoration:none}button,input,select{font:inherit}button{cursor:pointer}button:focus-visible,a:focus-visible,input:focus-visible,select:focus-visible,summary:focus-visible{outline:3px solid rgba(29,78,216,.25);outline-offset:2px}
.shell{min-height:100vh}.sidebar{display:none}.main{min-width:0;padding-bottom:84px}.wrap{width:min(1180px,100%);margin:auto;padding:18px 16px 42px}
.mobile-top{position:sticky;top:0;z-index:30;background:rgba(255,255,255,.94);backdrop-filter:blur(12px);border-bottom:1px solid var(--line);padding:10px 16px;display:flex;align-items:center;justify-content:space-between;gap:12px}
.brand{display:flex;align-items:center;gap:10px;min-width:0}.mark{width:34px;height:34px;border-radius:9px;background:var(--blue);color:#fff;display:grid;place-items:center;font-weight:900;flex:0 0 auto}.brand .mark{display:grid;color:#fff}.brand strong{display:block;font-size:15px;letter-spacing:-.02em}.brand span{display:block;color:var(--muted);font-size:11px;margin-top:1px}
.mobile-nav{position:fixed;left:10px;right:10px;bottom:10px;z-index:40;background:rgba(255,255,255,.96);border:1px solid var(--line);border-radius:16px;box-shadow:0 16px 40px rgba(16,35,63,.16);display:grid;grid-template-columns:repeat(4,1fr);padding:6px}.mobile-nav a{text-align:center;padding:9px 3px;border-radius:11px;color:var(--muted);font-size:12px;font-weight:750}.mobile-nav a.active{background:var(--blue-soft);color:var(--blue)}
.head{display:flex;align-items:flex-start;justify-content:space-between;gap:14px;margin:4px 0 16px}.head h1{font-size:28px;line-height:1.08;letter-spacing:-.035em;margin:0}.sub{color:var(--muted);font-size:13px;margin-top:6px}.back{color:var(--blue);font-size:13px;font-weight:750;display:inline-block;margin-bottom:10px}
.btn{border:1px solid var(--line2);background:var(--surface);color:var(--text);border-radius:10px;padding:9px 13px;font-size:13px;font-weight:750;display:inline-flex;align-items:center;justify-content:center;gap:7px;min-height:40px;white-space:nowrap}.btn:hover{border-color:#aebdd0;background:var(--surface2)}.btn.primary{background:var(--blue);border-color:var(--blue);color:#fff}.btn.primary:hover{background:#1e40af}.btn.good{color:var(--green)}.btn.danger{color:var(--red)}.btn.small{min-height:34px;padding:6px 10px;font-size:12px}
.alert{border-radius:11px;padding:11px 13px;margin-bottom:14px;font-size:14px;border:1px solid}.alert.ok{background:var(--green-soft);border-color:#b8e6d2;color:#075e43}.alert.err{background:var(--red-soft);border-color:#ffc9c9;color:#8f1d1d}
.toolbar{position:sticky;top:55px;z-index:20;background:rgba(244,246,249,.96);backdrop-filter:blur(10px);padding:8px 0 10px;margin-bottom:8px}.search{display:flex;gap:8px}.search input{flex:1;min-width:0;font-size:16px}.search .btn{min-height:46px}
input,select{width:100%;background:var(--surface);border:1px solid var(--line2);color:var(--text);border-radius:10px;padding:10px 12px;outline:none}input:focus,select:focus{border-color:var(--blue)}input::placeholder{color:var(--faint)}
.queue{display:grid;grid-template-columns:repeat(2,1fr);background:var(--surface);border:1px solid var(--line);border-radius:14px;overflow:hidden;margin-bottom:12px}.queue a{padding:13px 14px;border-right:1px solid var(--line);border-bottom:1px solid var(--line)}.queue a:nth-child(2n){border-right:0}.queue a:nth-child(n+3){border-bottom:0}.queue span{display:block;color:var(--muted);font-size:12px;font-weight:750}.queue strong{display:block;font-size:23px;margin-top:2px}.queue .warn strong{color:var(--amber)}.queue a.active{background:var(--blue-soft)}
.views,.product-picker{display:flex;gap:7px;overflow-x:auto;padding:2px 0 8px;scrollbar-width:none}.views::-webkit-scrollbar,.product-picker::-webkit-scrollbar{display:none}.chip,.product-choice{white-space:nowrap;border:1px solid var(--line);background:var(--surface);border-radius:999px;padding:8px 12px;font-size:13px;color:var(--muted);font-weight:750}.chip.active,.product-choice.active{background:var(--text);border-color:var(--text);color:#fff}.product-choice b{margin-left:5px}.product-picker{align-items:center}.product-picker label{white-space:nowrap}.product-picker select{width:auto;min-width:170px;flex:1}
.panel{background:var(--surface);border:1px solid var(--line);border-radius:15px;overflow:hidden;box-shadow:var(--shadow)}.panel-head{display:flex;justify-content:space-between;gap:12px;align-items:center;padding:13px 15px;border-bottom:1px solid var(--line)}.panel-head strong{font-size:14px}.panel-head span{color:var(--muted);font-size:12px}
.cards{display:grid;gap:10px}.card{display:block;background:var(--surface);border:1px solid var(--line);border-radius:14px;padding:15px;box-shadow:0 4px 16px rgba(16,35,63,.04)}.card:active{border-color:var(--blue)}.card-top{display:flex;justify-content:space-between;gap:12px;align-items:flex-start}.name{font-weight:800;font-size:16px;overflow-wrap:anywhere}.meta{color:var(--muted);font-size:12px;margin-top:3px;overflow-wrap:anywhere}.key{font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:12px;color:var(--muted);margin-top:3px}
.badge{display:inline-flex;align-items:center;border-radius:999px;padding:4px 8px;font-size:11px;font-weight:850;white-space:nowrap;border:1px solid var(--line);color:var(--muted);background:var(--surface2)}.badge.green{color:var(--green);border-color:#b8e6d2;background:var(--green-soft)}.badge.amber{color:var(--amber);border-color:#f2d492;background:var(--amber-soft)}.badge.red{color:var(--red);border-color:#ffc9c9;background:var(--red-soft)}.badge.blue{color:var(--blue);border-color:#bfd0ff;background:var(--blue-soft)}
.facts{display:grid;grid-template-columns:1fr 1fr;gap:11px;margin-top:13px}.fact span{display:block;color:var(--faint);font-size:10px;text-transform:uppercase;letter-spacing:.06em;font-weight:800}.fact strong{display:block;font-size:13px;margin-top:3px;overflow-wrap:anywhere}
.table-wrap{display:none;overflow-x:auto}table{width:100%;border-collapse:collapse;min-width:940px}th,td{text-align:left;padding:13px 15px;border-bottom:1px solid var(--line);vertical-align:middle}th{color:var(--faint);font-size:10px;text-transform:uppercase;letter-spacing:.07em;background:var(--surface2)}td{font-size:13px}tbody tr:last-child td{border-bottom:0}tbody tr[data-href]{cursor:pointer}tbody tr[data-href]:hover{background:#f7faff}
.menu{position:relative}.menu summary{list-style:none;width:36px;height:36px;display:grid;place-items:center;border:1px solid var(--line);border-radius:9px;background:var(--surface);cursor:pointer;font-weight:900}.menu summary::-webkit-details-marker{display:none}.menu-list{position:absolute;right:0;top:42px;z-index:15;min-width:190px;padding:6px;background:var(--surface);border:1px solid var(--line);border-radius:12px;box-shadow:0 18px 45px rgba(16,35,63,.16)}.menu-list .btn,.menu-list form{width:100%}.menu-list .btn{justify-content:flex-start;border:0;min-height:38px}.row-actions{display:flex;align-items:center;justify-content:flex-end;gap:7px}
.empty{padding:48px 18px;text-align:center;color:var(--muted);background:var(--surface);border:1px solid var(--line);border-radius:15px}.empty strong{display:block;color:var(--text);margin-bottom:5px}.empty .btn{margin-top:14px}
.modal{position:fixed;inset:0;z-index:60;display:none}.modal.open{display:block}.backdrop{position:absolute;inset:0;background:rgba(16,35,63,.45)}.sheet{position:absolute;left:0;right:0;bottom:0;max-height:92vh;overflow:auto;background:var(--surface);border-radius:20px 20px 0 0;padding:20px;box-shadow:var(--shadow)}.sheet-head{display:flex;justify-content:space-between;align-items:flex-start;gap:14px;margin-bottom:16px}.sheet h2{font-size:20px;margin:0}.close{width:38px;height:38px;border-radius:10px;border:1px solid var(--line);background:var(--surface2);color:var(--text);font-size:20px}.form{display:grid;gap:12px}.field label{display:block;color:var(--muted);font-size:12px;font-weight:750;margin-bottom:6px}.form-actions{display:grid;grid-template-columns:1fr 1fr;gap:10px}
.detail-layout{display:grid;gap:14px}.detail-panel{background:var(--surface);border:1px solid var(--line);border-radius:15px;padding:16px;box-shadow:var(--shadow)}.detail-panel h2{font-size:15px;margin:0 0 13px}.detail-panel h3{font-size:12px;text-transform:uppercase;letter-spacing:.06em;color:var(--muted);margin:0 0 10px}.kv{display:grid;gap:0}.kv div{display:grid;grid-template-columns:118px 1fr;gap:10px;padding:9px 0;border-bottom:1px solid var(--line);font-size:13px}.kv div:last-child{border-bottom:0}.kv span{color:var(--muted)}.kv strong{overflow-wrap:anywhere}
.timeline{display:grid}.timeline-item{display:grid;grid-template-columns:12px 1fr;gap:10px;padding:10px 0;border-bottom:1px solid var(--line);font-size:13px}.timeline-item:last-child{border-bottom:0}.dot{width:9px;height:9px;border-radius:50%;background:var(--blue);margin-top:5px}.timeline-item.muted{opacity:.45}.timeline-item span{color:var(--muted);display:block;margin-top:2px}
.sticky-actions{position:sticky;bottom:76px;z-index:25;display:flex;gap:8px;background:rgba(255,255,255,.96);border:1px solid var(--line);border-radius:14px;padding:8px;box-shadow:0 14px 36px rgba(16,35,63,.14);margin-top:14px}.sticky-actions .btn{flex:1}.sticky-actions form{flex:1;display:flex}.sticky-actions form .btn{width:100%}
.grid-list{display:grid;gap:10px}.filter-grid{display:grid;gap:8px;margin-bottom:12px}.activity-row{display:grid;gap:3px;padding:13px 15px;border-bottom:1px solid var(--line);font-size:13px}.activity-row:last-child{border-bottom:0}.activity-row span{color:var(--muted);font-size:12px}
@media(min-width:760px){.queue{grid-template-columns:repeat(4,1fr)}.queue a{border-bottom:0}.queue a:nth-child(2n){border-right:1px solid var(--line)}.queue a:last-child{border-right:0}.filter-grid{grid-template-columns:1fr 200px 220px}.form-grid{display:grid;grid-template-columns:1fr 1fr;gap:12px}}
@media(min-width:1024px){.shell{display:grid;grid-template-columns:220px minmax(0,1fr)}.sidebar{display:flex;flex-direction:column;position:sticky;top:0;height:100vh;background:var(--surface);border-right:1px solid var(--line);padding:18px 14px}.sidebar nav{display:grid;gap:4px;margin-top:26px}.sidebar nav a{padding:10px 11px;border-radius:10px;color:var(--muted);font-size:14px;font-weight:750}.sidebar nav a:hover{background:var(--surface2);color:var(--text)}.sidebar nav a.active{background:var(--blue-soft);color:var(--blue)}.sidebar-foot{margin-top:auto;color:var(--faint);font-size:12px;padding:10px}.mobile-top,.mobile-nav{display:none}.main{padding-bottom:0}.wrap{padding:28px 30px 52px}.toolbar{top:0}.cards{display:none}.table-wrap{display:block}.sheet{left:auto;top:0;bottom:0;width:min(480px,100%);max-height:none;border-radius:0}.detail-layout{grid-template-columns:340px minmax(0,1fr);align-items:start}.sticky-actions{bottom:18px}}
</style>
@stack('styles')
</head>
<body>
<div class="shell">
<aside class="sidebar">
    <a class="brand" href="{{ route('admin.licenses.index') }}"><span class="mark">V</span><span><strong>Central Vandiza</strong><span>Pusat lisensi</span></span></a>
    <nav aria-label="Central">
        <a class="{{ request()->routeIs('admin.licenses.*') ? 'active' : '' }}" href="{{ route('admin.licenses.index') }}">Lisensi</a>
        <a class="{{ request()->routeIs('admin.customers.*') ? 'active' : '' }}" href="{{ route('admin.customers.index') }}">Pelanggan</a>
        <a class="{{ request()->routeIs('admin.products.*') ? 'active' : '' }}" href="{{ route('admin.products.index') }}">Produk</a>
        <a class="{{ request()->routeIs('admin.activity.*') ? 'active' : '' }}" href="{{ route('admin.activity.index') }}">Aktivitas</a>
    </nav>
    <div class="sidebar-foot">Admin Vandiza</div>
</aside>
<div class="main">
<header class="mobile-top">
    <a class="brand" href="{{ route('admin.licenses.index') }}"><span class="mark">V</span><span><strong>Central Vandiza</strong><span>Pusat lisensi</span></span></a>
    <span class="badge blue">Admin</span>
</header>
<main class="wrap">
@if(session('success'))<div class="alert ok">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert err">{{ $errors->first() }}</div>@endif
@yield('content')
</main>
</div>
</div>
<nav class="mobile-nav" aria-label="Central">
    <a class="{{ request()->routeIs('admin.licenses.*') ? 'active' : '' }}" href="{{ route('admin.licenses.index') }}">Lisensi</a>
    <a class="{{ request()->routeIs('admin.customers.*') ? 'active' : '' }}" href="{{ route('admin.customers.index') }}">Pelanggan</a>
    <a class="{{ request()->routeIs('admin.products.*') ? 'active' : '' }}" href="{{ route('admin.products.index') }}">Produk</a>
    <a class="{{ request()->routeIs('admin.activity.*') ? 'active' : '' }}" href="{{ route('admin.activity.index') }}">Aktivitas</a>
</nav>

@if(isset($products))
<div class="modal" id="create-modal" aria-hidden="true">
<div class="backdrop" data-close></div>
<section class="sheet" role="dialog" aria-modal="true" aria-labelledby="create-title">
<div class="sheet-head"><h2 id="create-title">Lisensi baru</h2><button class="close" type="button" data-close aria-label="Tutup">×</button></div>
<form class="form" method="POST" action="{{ route('admin.licenses.store') }}">
@csrf
<div class="form-grid">
<div class="field"><label for="product_code">Produk</label><select id="product_code" name="product_code" required>
@foreach($products as $item)<option value="{{ $item->code }}" @selected(old('product_code', $product ?? 'netsight') === $item->code)>{{ $item->name }} · {{ $item->integration_status === 'integrated' ? 'Terintegrasi' : 'Belum terintegrasi' }}</option>@endforeach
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
<div class="sub">Produk katalog bisa dibuatkan lisensi. Validasi menyusul per produk.</div>
<div class="form-actions"><button class="btn" type="button" data-close>Batal</button><button class="btn primary" type="submit">Buat lisensi</button></div>
</form>
</section>
</div>
@endif
<script>
function openModal(id){const m=document.getElementById(id);if(!m)return;m.classList.add('open');m.setAttribute('aria-hidden','false');document.body.style.overflow='hidden'}
function closeModals(){document.querySelectorAll('.modal.open').forEach(m=>{m.classList.remove('open');m.setAttribute('aria-hidden','true')});document.body.style.overflow=''}
document.querySelectorAll('[data-open]').forEach(b=>b.addEventListener('click',()=>openModal(b.dataset.open)));
document.querySelectorAll('[data-close]').forEach(b=>b.addEventListener('click',closeModals));
document.addEventListener('keydown',e=>{if(e.key==='Escape')closeModals()});
document.querySelectorAll('tr[data-href]').forEach(row=>row.addEventListener('click',e=>{if(!e.target.closest('a,button,summary,form'))location.href=row.dataset.href}));
document.querySelectorAll('details.menu').forEach(menu=>menu.addEventListener('click',e=>e.stopPropagation()));
</script>
@stack('scripts')
</body>
</html>

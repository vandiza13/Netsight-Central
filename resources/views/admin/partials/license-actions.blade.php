<div class="row-actions">
@if(!($hideDetail ?? false))<a class="btn small" href="{{ route('admin.licenses.show', $license->id) }}">Detail</a>@endif
<details class="menu">
<summary aria-label="Aksi lisensi {{ $license->customer_name }}">•••</summary>
<div class="menu-list">
<a class="btn small" href="{{ route('admin.licenses.show', $license->id) }}?edit=1">Edit</a>
@if($license->plan === 'trial' && $license->status !== 'revoked')
<form method="POST" action="{{ route('admin.licenses.convert-to-paid', $license->id) }}" onsubmit="return confirm('Ubah trial {{ addslashes($license->customer_name) }} untuk {{ addslashes($license->product_name) }} jadi paid? Key tetap sama.')">@csrf<button class="btn small good" type="submit">Jadikan paid</button></form>
@endif
@if($license->expires_at && $license->status !== 'revoked')
<form method="POST" action="{{ route('admin.licenses.extend-validity', $license->id) }}" onsubmit="return confirm('Perpanjang lisensi {{ addslashes($license->customer_name) }} 30 hari?')">@csrf<button class="btn small" type="submit">Perpanjang 30 hari</button></form>
@endif
@if($license->installation_id)
<form method="POST" action="{{ route('admin.licenses.release-installation', $license->id) }}" onsubmit="return confirm('Lepas instalasi {{ addslashes($license->installation_id) }} dari {{ addslashes($license->customer_name) }}? Lisensi tetap aktif dan bisa diikat ke instalasi lain.')">@csrf<button class="btn small" type="submit">Lepas instalasi</button></form>
@endif
@if($license->status !== 'revoked')
<form method="POST" action="{{ route('admin.licenses.revoke', $license->id) }}" onsubmit="return confirm('Cabut lisensi {{ addslashes($license->product_name) }} milik {{ addslashes($license->customer_name) }}? Akses produk akan berhenti dan lisensi tidak bisa diaktifkan lagi.')">@csrf<button class="btn small danger" type="submit">Cabut lisensi</button></form>
@endif
<form method="POST" action="{{ route('admin.licenses.destroy', $license->id) }}" onsubmit="return confirm('Hapus lisensi {{ addslashes($license->product_name) }} milik {{ addslashes($license->customer_name) }}? Data lisensi dan aktivasi akan hilang. Tindakan ini tidak bisa dibatalkan.')">@csrf @method('DELETE')<button class="btn small danger" type="submit">Hapus lisensi</button></form>
</div>
</details>
</div>

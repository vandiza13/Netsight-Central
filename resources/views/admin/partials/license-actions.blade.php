<div class="row-actions">
    <button class="btn small" type="button" onclick="showDetail({{ $license->id }})">Detail</button>
    <details class="menu">
        <summary aria-label="Aksi lisensi {{ $license->customer_name }}">•••</summary>
        <div class="menu-list">
            <button class="btn small" type="button" onclick="showEdit({{ $license->id }})">Edit</button>
            @if($license->plan === 'trial' && $license->status !== 'revoked')
                <form method="POST" action="{{ route('admin.licenses.convert-to-paid', $license->id) }}" onsubmit="return confirm('Ubah {{ addslashes($license->customer_name) }} jadi paid?')">
                    @csrf
                    <button class="btn small good" type="submit">Jadikan Paid</button>
                </form>
            @endif
            @if($license->status !== 'revoked')
                <form method="POST" action="{{ route('admin.licenses.revoke', $license->id) }}" onsubmit="return confirm('Cabut lisensi {{ addslashes($license->customer_name) }}?')">
                    @csrf
                    <button class="btn small danger" type="submit">Cabut</button>
                </form>
            @endif
        </div>
    </details>
</div>

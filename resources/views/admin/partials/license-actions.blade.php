<div class="actions">
    <button class="btn small" type="button" onclick="showDetail({{ $license->id }})">Detail</button>
    <button class="btn small" type="button" onclick="showEdit({{ $license->id }})">Edit</button>
    @if($license->plan === 'trial' && $license->status !== 'revoked')
        <form method="POST" action="{{ route('admin.licenses.convert-to-paid', $license->id) }}" onsubmit="return confirm('Ubah {{ addslashes($license->customer_name) }} jadi paid lifetime?')">
            @csrf
            <button class="btn small good" type="submit">Jadi paid</button>
        </form>
    @endif
    @if($license->status !== 'revoked')
        <form method="POST" action="{{ route('admin.licenses.revoke', $license->id) }}" onsubmit="return confirm('Cabut lisensi {{ addslashes($license->customer_name) }}?')">
            @csrf
            <button class="btn small danger" type="submit">Cabut</button>
        </form>
    @endif
</div>

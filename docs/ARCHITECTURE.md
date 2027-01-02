# Arsitektur Central Vandiza

Central adalah pusat lisensi produk Vandiza Tech. Netsight sudah terintegrasi. Produk lain baru katalog sampai integrasi validasinya dibangun dan diuji per produk.

## Batas tanggung jawab

- `products`: identitas produk, status integrasi, trial, dan prefix key.
- `plans`: plan per produk, masa trial, dan entitlements awal.
- `licenses`: lisensi client, status, expiry, binding instalasi, dan snapshot entitlements.
- `trial_requests`: permintaan trial publik. Duplikat dibatasi per produk.
- `license_activations`: riwayat binding instalasi dan validasi terakhir.
- `license_audit_logs`: perubahan penting. Key utuh tidak disimpan di audit.

`licenses.plan` dipertahankan sebagai mirror legacy `trial` atau `paid` untuk client Netsight lama. Sumber plan baru adalah `plan_id`.

## Status integrasi

- `integrated`: produk sudah memanggil API Central dan memverifikasi signature.
- `catalog`: produk sudah terdaftar, tetapi belum boleh diklaim memakai Central.
- Trial publik hanya dibuka untuk produk `integrated` dengan `trial_enabled=true`.

## API

Endpoint lama Netsight tidak berubah:

```http
POST /api/v1/validate-license
POST /api/v1/trial-requests
```

Endpoint produk:

```http
POST /api/v1/products/{product_code}/validate-license
POST /api/v1/products/{product_code}/trial-requests
```

Validasi produk menolak key dari produk lain. Payload produk berisi `product_code`, `plan_code`, `entitlements`, status, expiry, binding, hash key, dan timestamp. Seluruh payload ditandatangani RSA SHA256 sebagai `signature_v2`.

Payload lama Netsight tetap delapan field persis agar client lama tidak rusak. Field produk tidak dimasukkan ke payload lama. Hanya `signature_v2` yang diterbitkan; kegagalan sign adalah error 500 fail closed sebelum aktivasi dikonsumsi. IP klien diambil dari koneksi, field `ip` body diabaikan. Endpoint trial dan validasi punya rate limit per IP, trial juga per WhatsApp.

## Aktivasi dan expiry

Trial hanya dibuat dari dashboard instalasi yang sudah terpasang dengan `installation_id` dan `machine_fingerprint` wajib. Trial mulai saat aktivasi pertama, bukan saat key dibuat, dan kunci yang belum aktivasi lewat 30 hari sejak dibuat kedaluwarsa. Aktivasi pertama tidak menimpa binding yang sudah terisi; instalasi atau mesin lain ditolak bila fingerprint tersimpan dan dikirim. Konversi ke paid tidak mengganti key atau binding. Admin melepas instalasi juga melepas fingerprint lama.

Expiry paid mengikuti `licenses.expires_at`. Nilai kosong pada paid berarti lifetime. Plan tidak menimpa expiry lisensi yang sudah dibuat.

## Keamanan dan operasi

- Admin berada di belakang Cloudflare Access dan autentikasi aplikasi.
- Private key hanya dimuat dari environment atau file secret terpasang read only.
- `.env`, `.git`, dan `storage/keys` tidak masuk image Docker.
- Key hanya tampil utuh saat trial diterbitkan. UI admin menampilkan key tersamar.
- Deploy memakai image bertanda commit, backup database dan kode, healthcheck `/up`, lalu verifikasi admin dan API.
- Rollback memakai image sebelumnya. Restore database hanya bila migrasi harus dibatalkan.

## Test wajib

- Migrasi data Netsight lama tanpa mengubah key, expiry, binding, dan status.
- Trial per produk, duplikat, aktivasi, binding, expiry, konversi, dan cabut.
- Penolakan key lintas produk.
- `signature_v2` payload lama dan payload produk.
- Filter produk, pencarian, masking key, dan render desktop serta ponsel.

# Central Vandiza

Pusat lisensi produk Vandiza Tech.

## Produk

- Netsight: terintegrasi, trial mandiri 30 hari.
- Velonix, Mikhmon SaaS, Gasjoki, TopUp, Administrasi Sekolah, Vandiza Vault, Booking Lapangan: katalog dulu, integrasi validasi menyusul per produk.

## API

Endpoint lama Netsight tetap jalan:

```http
POST /api/v1/validate-license
POST /api/v1/trial-requests
```

Endpoint produk:

```http
POST /api/v1/products/{product_code}/validate-license
POST /api/v1/products/{product_code}/trial-requests
```

Validasi mengembalikan `product_code`, `plan_code`, `entitlements`, dan `signature_v2`. Signature lama tidak diterbitkan lagi. Trial wajib `installation_id` dan `machine_fingerprint` dari dashboard instalasi yang sudah terpasang, dan kunci trial yang belum aktivasi lewat 30 hari kedaluwarsa.

## Data

Produk, plan, lisensi, trial, aktivasi, dan audit log terpisah. Lisensi Netsight lama dimigrasi tanpa mengubah key, expiry, binding, atau status.

## Arsitektur

Baca [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) sebelum mengubah skema, API, signature, atau status integrasi produk.

## Test

```bash
php artisan test
```

## Deploy

Backup database dan kode dulu. Build image bertanda commit, uji `/up` dan admin, baru cutover. Cloudflare Access tetap aktif. Rollback memakai image sebelumnya.

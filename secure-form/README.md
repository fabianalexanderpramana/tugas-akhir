## secure-form (CSRF-protected custom form tag)

Folder `secure-form/` adalah plugin sederhana yang menyediakan tag HTML:

- `<secure-form ...> ... </secure-form>`

Tujuan: web developer bisa memakai tag tersebut dan otomatis mendapatkan proteksi CSRF.

## Cara pakai (di project web developer)

- **Langkah 1**: Copy folder `secure-form/` ke root project.
- **Langkah 1b (konfigurasi)**: Ubah semua konfigurasi user di **satu file**: `secure-form/config.php`
- **Langkah 2**: Include script Web Component di halaman yang membutuhkan form:

```html
<script src="secure-form/frontend/secure-form.js"></script>
```

- **Langkah 3**: Ganti `<form>` menjadi `<secure-form>`:

```html
<secure-form action="submit.php" method="POST">
  <!-- input-input kamu -->
</secure-form>
```

- **Catatan path**: default endpoint CSRF mengarah ke `secure-form/backend/verify.php`.
  Kalau folder `secure-form/` kamu taruh di subfolder (bukan di web root), set atribut `csrf-endpoint`:

```html
<secure-form action="submit.php" method="POST"
  csrf-endpoint="/nama-project/secure-form/backend/verify.php">
  ...
</secure-form>
```

- **Langkah 4**: Di endpoint submit (mis. `submit.php`) lakukan validasi CSRF:

```php
require_once "secure-form/backend/Csrf.php";

$token     = $_POST["csrf_token"] ?? null;
$cookieVal = $_COOKIE[defined("CSRF_COOKIE_NAME") ? CSRF_COOKIE_NAME : "csrf_cookie"] ?? null;

if (!Csrf::validate($token, $cookieVal)) {
  die("CSRF validation failed!");
}
```

## Metode pencegahan yang didukung

Plugin ini mendukung kombinasi metode berikut (bisa salah satu atau digabung):

- **Synchronizer Token Pattern** (`synchronizer`)
  - Server menyimpan token di `$_SESSION["csrf_token"]`
  - Client mengirim token via hidden input `csrf_token`
  - Validasi: token POST harus sama dengan token session

- **Signed Double-Submit Cookie** (`signed-double-submit`)
  - Server set cookie `csrf_cookie` berisi `token.signature` (signature = HMAC SHA-256)
  - Client mengirim token via hidden input `csrf_token`
  - Validasi: signature cookie valid dan `token(cookie)` == `token(POST)`

- **SameSite cookie attribute** (konfigurasi cookie)
  - Ini bukan “metode” terpisah; ini adalah atribut cookie yang mengurangi risiko CSRF.
  - Bisa diatur per `<secure-form>` via `csrf-samesite`.

## Konfigurasi per form (atribut <secure-form>)

### 1) Pilih metode

Gunakan atribut `csrf-methods` (comma-separated):

- Default (keduanya aktif):

```html
<secure-form action="submit.php" method="POST"
  csrf-methods="syn,sds">
  ...
</secure-form>
```

- Hanya synchronizer:

```html
<secure-form action="submit.php" method="POST"
  csrf-methods="syn">
  ...
</secure-form>
```

- Hanya signed double-submit:

```html
<secure-form action="submit.php" method="POST"
  csrf-methods="sds">
  ...
</secure-form>
```

### 2) Atur SameSite cookie

Gunakan `csrf-samesite="Strict|Lax|None"` (default `Strict`):

```html
<secure-form action="submit.php" method="POST"
  csrf-methods="sds"
  csrf-samesite="Lax">
  ...
</secure-form>
```

Catatan:
- `SameSite=None` **wajib** `Secure=true` di HTTPS modern. Untuk produksi, ubah opsi cookie di backend.

## File backend yang perlu disesuaikan

### `config.php` (user config)

- **`csrf.secret_key`**: ganti dengan secret yang kuat dan random.
- **`db.*`**: (opsional) di project contoh dipakai oleh `submit.php`, tapi plugin CSRF-nya sendiri tidak wajib DB.

### Cookie options

Cookie dibuat di `backend/csrf.php`, tapi semua opsi cookie bisa diatur di `secure-form/config.php`.
Untuk produksi HTTPS, biasanya:
- `secure` => `true`
- `httponly` => `true` (kalau tidak ada kebutuhan membaca cookie dari JS)

## Contoh pemakaian

Kalau kamu mau melihat demo cepat, lihat folder `example/` (di repo ini) yang berisi halaman contoh.
Saat kamu “mengirim plugin” ke user akhir, cukup berikan folder `secure-form/` saja.


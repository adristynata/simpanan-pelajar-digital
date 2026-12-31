# Dokumentasi API SimPel v1

> Panduan resmi untuk developer aplikasi mobile (Flutter).
> Dokumen ini menjelaskan semua endpoint yang bisa dipakai akun **siswa**.

---

## 1. Info Umum

| Keterangan | Nilai |
|---|---|
| Base URL | `http://<ip-server>:8000/api/v1` (lokal) — nanti di produksi pakai domain HTTPS |
| Format | JSON |
| Autentikasi | Bearer token (Laravel Sanctum) |

### Header wajib di SEMUA request

```
Accept: application/json
```

Untuk endpoint yang butuh login, tambahkan:

```
Authorization: Bearer <token>
```

Untuk request dengan body (POST), tambahkan:

```
Content-Type: application/json
```

> Catatan Flutter: aplikasi mobile native (Android/iOS) **tidak** butuh CORS.
> CORS hanya relevan kalau nanti ada Flutter Web.

---

## 2. Autentikasi

### 2.1 Login

```
POST /auth/login
```

Body (JSON):

```json
{
  "username": "1234567890",
  "password": "rahasia123",
  "school_code": "SMAN1"
}
```

`username` adalah **NIS siswa**. NIS boleh sama antar bank/sekolah.

`school_code` (opsional, disarankan) adalah kode sekolah/bank dari admin. Bila dikirim, login hanya mencocokkan akun di sekolah tersebut sehingga lebih cepat dan tidak ambigu saat ada NIS yang sama. Huruf besar/kecil tidak berpengaruh (`sman1` = `SMAN1`). Klien lama yang belum mengirim `school_code` tetap jalan: sistem mencocokkan NIS + password di semua sekolah.

Response sukses (200):

```json
{
  "token": "1|Xy9kLmNopQrStUvWxYzAbCdEfGhIjKlMn",
  "user": {
    "name": "Siswa 1234567890",
    "username": "1234567890"
  }
}
```

Simpan `token` untuk dipakai di request berikutnya.

Token berlaku **30 hari** sejak login. Setelah kedaluwarsa, API membalas 401 dan aplikasi harus mengarahkan siswa login ulang. Token juga langsung tidak berlaku bila akun siswa atau sekolah dinonaktifkan admin.

Response error:

| Status | Body | Arti |
|---|---|---|
| 401 | `{"message": "NIS atau password salah."}` | NIS/password salah atau `school_code` tidak dikenal |
| 403 | `{"message": "Akun Anda sedang dinonaktifkan."}` | Akun siswa dinonaktifkan |
| 403 | `{"message": "Sekolah tidak aktif atau tidak terdaftar."}` | Bank/sekolahnya nonaktif |
| 429 | `{"message": "Terlalu banyak percobaan login untuk akun ini. ..."}` + header `Retry-After` | Password salah 5x untuk akun yang sama dalam 1 menit — tunggu sesuai `Retry-After` (detik) |

Batas lain: total request login dari satu alamat IP dibatasi 120/menit (cukup longgar untuk lab sekolah). Batas brute-force utama dihitung per akun (NIS + `school_code`), bukan per IP.

### 2.2 Logout

```
POST /auth/logout
```

Header: `Authorization: Bearer <token>`

Response sukses (200):

```json
{ "message": "Berhasil keluar." }
```

Token yang dipakai langsung tidak berlaku lagi. Di aplikasi: hapus token dari penyimpanan lokal.

### 2.3 Ganti Password

```
POST /auth/change-password
```

Header: `Authorization: Bearer <token>`

Body (JSON):

```json
{
  "current_password": "rahasia123",
  "password": "PasswordBaru123",
  "password_confirmation": "PasswordBaru123"
}
```

Aturan password baru: minimal 8 karakter, mengandung huruf dan angka, tidak sama dengan password lama.

Response sukses (200):

```json
{ "message": "Password berhasil diubah." }
```

Setelah sukses, **semua token lain milik siswa dicabut** (HP lain harus login ulang). Token yang dipakai untuk request ini tetap berlaku. Batas 5 percobaan/menit per siswa.

Response error:

| Status | Body | Arti |
|---|---|---|
| 401 | `{"message": "Unauthenticated."}` | Token tidak ada/kedaluwarsa |
| 422 | `{"message": "Password saat ini salah.", "errors": {"current_password": ["Password saat ini salah."]}}` | `current_password` salah |
| 422 | `{"message": "...", "errors": {"password": ["..."]}}` | Password baru lemah / konfirmasi tidak cocok |
| 429 | `{"message": "Terlalu banyak percobaan ganti password. ..."}` | > 5 percobaan/menit |

---

## 3. Profil & Saldo

```
GET /me
```

Header: `Authorization: Bearer <token>`

Response sukses (200):

```json
{
  "data": {
    "nis": "1234567890",
    "full_name": "Siswa 1234567890",
    "class": "Kelas 7A",
    "academic_year": "2026/2027",
    "account": {
      "account_number": "001000001",
      "balance": "125000.25",
      "current_streak": 3,
      "longest_streak": 5
    }
  }
}
```

Penjelasan field:

| Field | Tipe | Keterangan |
|---|---|---|
| `nis` | string | Nomor Induk Siswa |
| `full_name` | string | Nama lengkap siswa |
| `class` | string/null | Nama kelas (bisa null kalau belum diisi) |
| `academic_year` | string/null | Tahun ajaran |
| `account.account_number` | string | Nomor rekening tabungan |
| `account.balance` | **string** | Saldo saat ini. Selalu string berformat desimal 2 digit, contoh `"125000.25"`. **Jangan** disimpan sebagai float mentah di sisi app; parse dengan `double.tryParse()` untuk tampilan atau `BigDecimal` untuk presisi penuh. |
| `account.current_streak` | integer | Streak menabung berjalan |
| `account.longest_streak` | integer | Streak terpanjang |

Response error: 404 kalau data siswa tidak ditemukan, 401 kalau token tidak valid/kadaluarsa.

---

## 4. Riwayat Transaksi

```
GET /transactions?page=2
```

Header: `Authorization: Bearer <token>`

Parameter query opsional: `page` (nomor halaman, default 1).

Response sukses (200):

```json
{
  "data": [
    {
      "reference_number": "TRX-20261209103000-AB12CD",
      "type": "withdrawal",
      "is_reversal": false,
      "reversal_of": null,
      "amount": "25000.25",
      "balance_after": "125000.25",
      "notes": "Jajan mingguan",
      "transacted_at": "2026-12-09T10:30:00.000000Z",
      "recorded_by": "Ibu Sari Bendahara"
    },
    {
      "reference_number": "REV-20261209110000-KR55QX",
      "type": "deposit",
      "is_reversal": true,
      "reversal_of": "TRX-20261209103000-AB12CD",
      "amount": "25000.25",
      "balance_after": "150000.50",
      "notes": "Salah input nominal",
      "transacted_at": "2026-12-09T11:00:00.000000Z",
      "recorded_by": "Ibu Sari Bendahara"
    },
    {
      "reference_number": "TRX-20261209100000-XY99ZZ",
      "type": "deposit",
      "amount": "150000.50",
      "balance_after": "150000.50",
      "notes": null,
      "transacted_at": "2026-12-09T10:00:00.000000Z",
      "recorded_by": "Ibu Sari Bendahara"
    }
  ],
  "meta": {
    "current_page": 1,
    "last_page": 3,
    "per_page": 15,
    "total": 32
  }
}
```

Penjelasan field:

| Field | Tipe | Keterangan |
|---|---|---|
| `reference_number` | string | Nomor referensi unik transaksi |
| `type` | string | `deposit` (Setoran) atau `withdrawal` (Penarikan) |
| `is_reversal` | boolean | `true` jika baris ini adalah entri koreksi (pembatalan) atas transaksi lain |
| `reversal_of` | string/null | Nomor referensi transaksi asli yang dikoreksi (hanya untuk entri koreksi) |
| `amount` | string | Nominal transaksi (desimal 2 digit) |
| `balance_after` | string | Saldo SETELAH transaksi ini. Urutan data sudah terbaru dulu (DESC) |
| `notes` | string/null | Catatan dari admin bank |
| `transacted_at` | string | Waktu transaksi, format ISO-8601 UTC (akhiran `Z`). Konversi ke waktu lokal dengan `DateTime.parse(...).toLocal()` |
| `recorded_by` | string | Nama admin bank yang mencatat |

Pagination: naikkan `page` selama `current_page < last_page`.

> Transaksi bersifat **append-only** — tidak ada endpoint edit/hapus dari sisi app. Semua datanya hanya bertambah.

---

## 5. Tema Tampilan (untuk fitur event Natal, dll.)

```
GET /theme
```

Header: `Authorization: Bearer <token>`

Response sukses (200):

```json
{
  "data": {
    "code": "natal",
    "name": "Natal",
    "description": "Nuansa pohon natal dan salju untuk perayaan Natal.",
    "image_url": "http://192.168.1.7:8000/storage/themes/natal.png",
    "config": {
      "primary": "#FF6B6B"
    },
    "event_date": "2026-12-25",
    "starts_at": "2026-12-18",
    "ends_at": "2026-12-25"
  }
}
```

Penjelasan field:

| Field | Tipe | Keterangan |
|---|---|---|
| `code` | string | Kode unik tema. `default` artinya tampilan standard (tema bawaan) |
| `name` | string | Nama tema untuk ditampilkan |
| `description` | string/null | Deskripsi tema |
| `image_url` | string/null | URL gambar/asset tema. `null` kalau tidak ada gambar |
| `config` | object | Konfigurasi bebas (JSON) yang diisi super admin, mis. warna-warna tema. Strukturnya bebas — nanti disepakati bersama |
| `event_date` | string/null | Hari H event (contoh: tanggal Natal), format `YYYY-MM-DD` |
| `starts_at` | string/null | Tema mulai aktif: hari H dikurangi 7 hari, format `YYYY-MM-DD` |
| `ends_at` | string/null | Tema berhenti aktif: tepat di hari H, format `YYYY-MM-DD` |

**Logika tampilan di app:**

- Kalau `event_date` = null (atau hari ini di luar `starts_at` s.d. `ends_at`) → tampilkan **tampilan default/bawaan**.
- Kalau hari ini berada di antara `starts_at` dan `ends_at` (inklusif) → tampilkan **nuansa tema event** sesuai `code`, `config`, dan `image_url`.

**Cara kerja tema:** super admin menyediakan tema (mis. Natal, Idul Fitri, Tahun Baru). Admin bank memilih satu tema + tanggal hari H untuk bank-nya, dan **semua akun siswa di bank itu** otomatis mendapat tema tersebut lewat endpoint ini. Jadi app cukup:

1. Login → ambil token
2. Panggil `GET /theme`
3. Cek tanggal sekarang terhadap `starts_at`/`ends_at`, lalu render tampilan yang sesuai
4. (Opsional) panggil ulang saat app dibuka lagi untuk mendeteksi pergantian tema

---

## 6. Kode Error Umum

| Status | Arti | Penanganan |
|---|---|---|
| 401 | Token tidak ada/salah/kadaluarsa | Kembali ke halaman login |
| 403 | Role tidak diizinkan / akun nonaktif | Tampilkan pesan dari `message` |
| 404 | Data tidak ditemukan | Tampilkan pesan dari `message` |
| 422 | Validasi gagal | Format: `{"message": "...", "errors": {"field": ["..."]}}` |
| 429 | Terlalu banyak request | Tunggu sesuai header `Retry-After` lalu coba lagi. Batas: login 120/menit per IP + 5 gagal/menit per akun; endpoint terautentikasi 60/menit per siswa; ganti password 5/menit per siswa |
| 500 | Error server | Laporkan ke tim backend |

---

## 7. Contoh Kode Dart (paket `http`)

```dart
import 'dart:convert';
import 'package:http/http.dart' as http;

class SimPelApi {
  SimPelApi({required this.baseUrl});

  final String baseUrl; // contoh: http://192.168.1.10:8000/api/v1
  String? _token;

  Map<String, String> get _headers => {
        'Accept': 'application/json',
        if (_token != null) 'Authorization': 'Bearer $_token',
      };

  /// Return true jika login sukses.
  Future<bool> login(String nis, String password) async {
    final res = await http.post(
      Uri.parse('$baseUrl/auth/login'),
      headers: {'Accept': 'application/json', 'Content-Type': 'application/json'},
      body: jsonEncode({'username': nis, 'password': password}),
    );

    if (res.statusCode == 200) {
      final body = jsonDecode(res.body);
      _token = body['token'] as String;
      return true;
    }
    return false;
  }

  Future<Map<String, dynamic>> me() async {
    final res = await http.get(Uri.parse('$baseUrl/me'), headers: _headers);
    final body = jsonDecode(res.body);
    return body['data'] as Map<String, dynamic>;
  }

  Future<Map<String, dynamic>> transactions({int page = 1}) async {
    final res = await http.get(
      Uri.parse('$baseUrl/transactions?page=$page'),
      headers: _headers,
    );
    return jsonDecode(res.body) as Map<String, dynamic>;
  }

  Future<Map<String, dynamic>> theme() async {
    final res = await http.get(Uri.parse('$baseUrl/theme'), headers: _headers);
    final body = jsonDecode(res.body);
    return body['data'] as Map<String, dynamic>;
  }
}

// Contoh pemakaian:
// final api = SimPelApi(baseUrl: 'http://192.168.1.10:8000/api/v1');
// await api.login(nis, password);
// final saldo = api.me()['account']['balance']; // "125000.25"
```

---

## 8. Cara Tes dari HP (Lia, buat development)

1. Pastikan server backend jalan dengan bind ke semua interface:
   ```bash
   php artisan serve --host 0.0.0.0 --port 8000
   ```
2. Cek IP lokal komputer server: `ipconfig` (Windows) — cari `IPv4 Address`, contoh `192.168.1.10`.
3. HP dan komputer harus di **Wi-Fi yang sama**.
4. Buka `http://192.168.1.10:8000/api/v1/...` dari HP/emulator.
   - Emulator Android: server di `10.0.2.2` (menggantikan IP lokal).
5. Kalau tidak tersambung, cek firewall Windows — izinkan port 8000.

Data percobaan: akun siswa (NIS + password) dibuat oleh admin bank lewat website. Minta data uji ke admin bank.

---

## 9. Ringkasan Endpoint

| Method | Endpoint | Auth | Fungsi |
|---|---|---|---|
| POST | `/auth/login` | Tidak | Login siswa, dapat token (berlaku 30 hari) |
| POST | `/auth/logout` | Ya | Logout, cabut token |
| POST | `/auth/change-password` | Ya | Ganti password sendiri, cabut token lain |
| GET | `/me` | Ya | Profil, saldo, streak |
| GET | `/transactions` | Ya | Riwayat transaksi (pagination 15/page) |
| GET | `/theme` | Ya | Tema aktif bank untuk tampilan event |

Versi dokumen: 1.1 — diperbarui 2026-12-29
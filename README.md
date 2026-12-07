# FlipPlay API: Demo Modul 5 (JWT, Role, Upload File, CORS)

Lanjutan demo Modul 4. Di Modul 4, API FlipPlay sudah punya CRUD media dan koleksi, tapi **siapa pun bisa melakukan apa pun**: tambah/hapus media tanpa login, bahkan mengubah koleksi orang lain cukup dengan mengganti id di URL. Modul 5 menambahkan 4 fitur utama:

1. **Autentikasi JWT**: register, login, logout, `/api/me`. API tahu *siapa* yang memanggil dari token.
2. **Otorisasi role**: role `user` dan `creator`. Fitur Creator Studio hanya untuk creator.
3. **Upload file**: creator mengunggah poster media (validasi tipe & ukuran).
4. **Penyimpanan aset**: poster disimpan di server dan bisa dibuka lewat URL publik.

Ditambah konfigurasi **CORS** supaya frontend di origin lain bisa memanggil API dari browser.

## Cara Menjalankan

1. Nyalakan MySQL di XAMPP, lalu buat database `flipplay_demo5` (lewat phpMyAdmin).
2. Di folder project:

```bash
cp .env.example .env          # sekali saja, kalau .env belum ada
composer install              # sekali saja, kalau folder vendor belum ada
php artisan key:generate      # sekali saja
php artisan jwt:secret        # sekali saja: mengisi JWT_SECRET di .env
php artisan storage:link      # sekali saja: public/storage -> storage/app/public (URL poster)
php artisan migrate:fresh --seed
php artisan serve
```

3. Import `postman/FlipPlay-Demo-Modul5.postman_collection.json` ke Postman. Base URL: `http://127.0.0.1:8000/api`.
4. Untuk request upload poster: buka **Postman Settings > General > Working directory**, arahkan ke folder `postman/` di project ini (file uji ada di `postman/files/`). Kalau tidak diatur, pilih ulang file-nya manual di tab Body > form-data.

Token otomatis tersimpan ke collection variable (`token_user`, `token_creator`, `token_creator2`) saat request Login dijalankan, jadi request lain tinggal dipakai.

### Akun Contoh (password semua: `password123`)

| Nama | Email | Role | Keterangan |
| --- | --- | --- | --- |
| Rina | `rina@flipplay.test` | user | Punya 2 media di koleksi |
| Budi | `budi@flipplay.test` | user | Punya 2 media di koleksi |
| Dewi | `dewi@flipplay.test` | user | Koleksi kosong |
| FlipPlay Studio | `creator@flipplay.test` | creator | Pemilik 8 media katalog awal |
| Nusantara Animation | `creator2@flipplay.test` | creator | Belum punya media (dipakai untuk demo tambah media + upload poster) |

## Modul 4 vs Modul 5 (Singkatnya)

| Aspek | Modul 4 | Modul 5 |
| --- | --- | --- |
| Identitas pemanggil | Tidak ada. API tidak tahu siapa yang memanggil | Login → dapat **token JWT** → dikirim di header `Authorization: Bearer <token>` |
| Akun | Hanya dari seeder | `POST /api/register`, `POST /api/login`, `POST /api/logout`, `GET /api/me` |
| Tambah/ubah/hapus media | `POST/PATCH/DELETE /api/media`, siapa saja bisa | Hanya **creator**, lewat **Creator Studio** `/api/studio/media`, dan hanya media miliknya sendiri |
| Katalog `GET /api/media` | Publik | Tetap publik (**public route**), sekarang hanya baca |
| Koleksi | `/api/users/{user}/collection`, bisa mengubah koleksi orang lain | `/api/me/collection`, pemilik koleksi diambil dari token (**protected route**) |
| Daftar pengguna | `GET /api/users` (publik, email terlihat) | Dihapus, diganti `GET /api/me` (data diri sendiri) |
| Role | Tidak ada | `user` dan `creator` (kolom `role` di tabel users) |
| Middleware | Bawaan saja | `auth:api` (autentikasi), `role:creator` (otorisasi role), `can:manage,media` (otorisasi kepemilikan) |
| Media | Tanpa pemilik, tanpa gambar | Punya `creator_id` (pemilik) dan `poster_path` (file poster) |
| File | Tidak ada | Upload poster `multipart/form-data`, validasi tipe & ukuran, URL publik `/storage/posters/...` |
| CORS | Belum diatur | `config/cors.php`, origin frontend diatur di `.env` |
| Kode error baru | 404, 405, 409, 422 | + **401** (belum login/token salah) dan **403** (tidak berhak) |
| Postman | 30 request, tanpa token | 51 request dengan Bearer Token, upload file, dan uji CORS |

## Pemetaan ke Ketentuan Demo Modul 5

| No | Ketentuan | Bukti di project |
| --- | --- | --- |
| 1 | Melanjutkan API FlipPlay dari demo Modul 4 | Branch `modul5` dibuat dari `main` (Modul 4). Model, validasi, resource, dan koleksi Modul 4 tetap dipakai |
| 2 | Menggunakan JWT untuk autentikasi | `app/Services/JwtService.php` (library `firebase/php-jwt`, HS256), guard `api` driver `jwt` di `config/auth.php` + `AppServiceProvider` |
| 3 | Endpoint register, login, logout, dan `/api/me` | `AuthController`: `POST /api/register`, `POST /api/login`, `POST /api/logout`, `GET /api/me` |
| 4 | Middleware authentication dan authorization | Authentication: `auth:api`. Authorization: `role:creator` (`EnsureUserHasRole`) dan `can:manage,media` (`MediaPolicy`) |
| 5 | Public route dan protected route | Public: register, login, `GET /api/media`, `GET /api/media/{media}`. Protected: semua route di grup `auth:api` (lihat `routes/api.php`) |
| 6 | Minimal dua role dengan pembatasan akses | Kolom `role` (`user`/`creator`). User ke Creator Studio → **403**. Register selalu jadi `user` |
| 7 | Creator Studio khusus role tertentu + CRUD konten | `StudioMediaController`: index, store, show, update, destroy di `/api/studio/media` dengan `role:creator` |
| 8 | Fitur file upload pada salah satu resource | `POST /api/studio/media/{media}/poster` (form-data `poster`) |
| 9 | Validasi tipe dan ukuran file | `UploadPosterRequest`: `mimes:jpg,jpeg,png,webp` dan `max:2048` (2 MB) |
| 10 | File bisa diakses lewat URL publik | Disk `public` + `php artisan storage:link`. Response berisi `poster_url`, contoh `http://127.0.0.1:8000/storage/posters/xxx.png` |
| 11 | Uji di Postman dengan Bearer Token | `postman/FlipPlay-Demo-Modul5.postman_collection.json`: 51 request (auth, protected endpoint, role, Creator Studio, upload), semua berisi test |
| 12 | Konfigurasi CORS | `config/cors.php` + `CORS_ALLOWED_ORIGINS` di `.env`. Diuji di folder Postman "7. CORS" |

## Daftar Endpoint

Cek dengan `php artisan route:list --path=api` (16 route).

**Public route** (tanpa token)

| Method | Endpoint | Fungsi | Sukses | Gagal |
| --- | --- | --- | --- | --- |
| POST | `/api/register` | Daftar akun baru (role `user`), langsung dapat token | 201 | 422 |
| POST | `/api/login` | Login, dapat token JWT | 200 | 401, 422 |
| GET | `/api/media` | Katalog media. Query: `?search=`, `?type=` | 200 | |
| GET | `/api/media/{media}` | Detail media + creator + poster | 200 | 404 |

**Protected route** (`auth:api`, semua role)

| Method | Endpoint | Fungsi | Sukses | Gagal |
| --- | --- | --- | --- | --- |
| GET | `/api/me` | Profil akun yang login | 200 | 401 |
| POST | `/api/logout` | Logout, token masuk blacklist | 200 | 401 |
| GET | `/api/me/collection` | Koleksi saya + progres | 200 | 401 |
| POST | `/api/me/collection` | Tambah media ke koleksi (`attach`) | 201 | 401, 409, 422 |
| PATCH | `/api/me/collection/{media}` | Ubah progres (`updateExistingPivot`) | 200 | 401, 404, 422 |
| DELETE | `/api/me/collection/{media}` | Hapus dari koleksi (`detach`) | 200 | 401, 404 |

**Creator Studio** (`auth:api` + `role:creator`)

| Method | Endpoint | Fungsi | Sukses | Gagal |
| --- | --- | --- | --- | --- |
| GET | `/api/studio/media` | Media milik saya | 200 | 401, 403 |
| POST | `/api/studio/media` | Tambah media (pemilik = saya) | 201 | 401, 403, 422 |
| GET | `/api/studio/media/{media}` | Detail + siapa yang mengoleksi | 200 | 401, 403, 404 |
| PATCH | `/api/studio/media/{media}` | Ubah media milik saya | 200 | 401, 403, 404, 422 |
| DELETE | `/api/studio/media/{media}` | Hapus media milik saya (poster ikut terhapus) | 200 | 401, 403, 404 |
| POST | `/api/studio/media/{media}/poster` | Upload/ganti poster (form-data `poster`) | 200 | 401, 403, 404, 422 |

Empat route terakhir juga melewati `can:manage,media`: media milik creator lain → **403**.

## Alur Request Protected

```text
Postman ── Authorization: Bearer eyJhbGciOi... ──▶ /api/studio/media/9/poster
                                                     │
  auth:api ─────────── token ada, signature cocok, belum kedaluwarsa, belum logout?
     │                    tidak → 401
  role:creator ─────── role pengguna = creator?            tidak → 403
     │
  Route Model Binding ─ media 9 ada?                        tidak → 404
     │
  can:manage,media ──── media 9 milik pengguna ini?         tidak → 403
     │
  UploadPosterRequest ─ file gambar jpg/png/webp, ≤ 2 MB?   tidak → 422
     │
  StudioMediaController@uploadPoster → simpan file → 200 + poster_url
```

## Struktur Database (perubahan dari Modul 4)

```text
users                         media
-----                         -----
...                           id
role  (user|creator)  ◀────── creator_id (nullable, FK users.id, null on delete)   ← baru
      default "user"  ← baru  ...
                              poster_path (nullable), contoh posters/AbC123.png      ← baru
```

Relasi baru **one-to-many**: satu creator punya banyak media (`User::createdMedia()` ↔ `Media::creator()`). Relasi koleksi many-to-many (`media_user`) dari Modul 4 tetap sama.

## Struktur Kode

```text
app/
├── Services/JwtService.php              # BARU: buat & cek token JWT, blacklist saat logout
├── Http/
│   ├── Controllers/
│   │   ├── AuthController.php           # BARU: register, login, me, logout
│   │   ├── StudioMediaController.php    # BARU: Creator Studio (CRUD + upload poster)
│   │   ├── MediaController.php          # DIUBAH: katalog publik, hanya index & show
│   │   └── CollectionController.php     # DIUBAH: pemilik koleksi dari token ($request->user())
│   ├── Middleware/EnsureUserHasRole.php # BARU: middleware role:creator
│   ├── Requests/
│   │   ├── RegisterRequest.php          # BARU
│   │   ├── LoginRequest.php             # BARU
│   │   └── UploadPosterRequest.php      # BARU: validasi tipe & ukuran file
│   └── Resources/                       # DIUBAH: + poster_url, creator, role
├── Policies/MediaPolicy.php             # BARU: creator hanya kelola media miliknya
├── Models/User.php                      # DIUBAH: role, hasRole(), createdMedia()
├── Models/Media.php                     # DIUBAH: creator(), poster_url, hapus file saat media dihapus
└── Providers/AppServiceProvider.php     # DIUBAH: driver guard "jwt"
bootstrap/app.php                        # DIUBAH: alias middleware role, respons 401 & 403 JSON
config/jwt.php, config/cors.php          # BARU
config/auth.php                          # DIUBAH: guard "api"
routes/api.php                           # DIUBAH: public route, protected route, Creator Studio
routes/console.php                       # BARU: command php artisan jwt:secret
database/migrations/…add_role_to_users_table.php
database/migrations/…add_creator_and_poster_to_media_table.php
postman/FlipPlay-Demo-Modul5.postman_collection.json
postman/files/                           # file uji upload (poster valid, > 2 MB, dan file .txt)
```

## Langkah Presentasi Demo (sekitar 10 menit)

Persiapan sebelum maju: `php artisan migrate:fresh --seed`, `php artisan serve`, Postman sudah import collection dan working directory sudah diatur. Buka juga `routes/api.php` di editor.

**Tahap 1: Pembukaan (1 menit)**

1. Jelaskan masalah di Modul 4: `POST /api/media` dan `PATCH /api/users/2/collection/...` bisa dipanggil siapa saja tanpa login.
2. Sebutkan 4 fitur Modul 5 (JWT, role, upload file, penyimpanan aset) + CORS, lalu tunjukkan tabel "Modul 4 vs Modul 5" di atas.
3. Jalankan `php artisan route:list --path=api` → 16 route. Tunjukkan `routes/api.php`: bagian public route, grup `auth:api`, dan grup `role:creator`.

**Tahap 2: Autentikasi JWT (2 menit)**, folder Postman "1. Auth"

4. `POST Register` → **201**. Tunjukkan body yang mengirim `"role": "creator"`, tapi hasilnya tetap `"role": "user"`.
5. `POST Login user - Rina` → **200** + `access_token`. Salin token ke [jwt.io](https://jwt.io) untuk menunjukkan isi payload (`sub`, `exp`, `jti`), lalu jelaskan bahwa isi token bisa dibaca tapi tidak bisa diubah.
6. `GET /me` dengan token → **200** data Rina. `GET /me tanpa token` → **401**.
7. `GET /me dengan token yang diubah` → **401**. Jelaskan: payload diganti jadi id creator, tapi signature tidak cocok lagi.
8. `POST Login password salah` → **401**.

**Tahap 3: Public route vs protected route (1 menit)**, folder 2 dan 3

9. `GET Daftar media` tanpa token → **200** (public route). Tunjukkan field baru `creator` dan `poster_url`.
10. `POST Tambah media lewat katalog publik` → **405**. Tambah media sudah pindah ke Creator Studio.
11. `GET Koleksi saya` → **200** milik Rina, dikenali dari token (bukan dari id di URL seperti Modul 4). Tanpa token → **401**.

**Tahap 4: Otorisasi role (1 menit)**, folder 4

12. `GET Creator Studio sebagai user` (token Rina) → **403** "hanya untuk role: creator".
13. Tanpa token → **401**. Jelaskan bedanya: 401 = belum dikenali, 403 = dikenali tapi tidak berhak. Tunjukkan `EnsureUserHasRole.php`.

**Tahap 5: Creator Studio (2 menit)**, folder 5

14. `GET Media milik FlipPlay Studio` → 8 media.
15. `POST Tambah media sebagai Nusantara Animation` → **201** "Langit Nusantara". `creator` otomatis dari token.
16. `POST Tambah media tidak valid` → **422** (validasi Modul 4 tetap berlaku).
17. `PATCH Ubah media milik sendiri` → **200**.
18. `PATCH Ubah media milik creator lain` (media 1 milik FlipPlay Studio) → **403**. Tunjukkan `MediaPolicy.php`: role creator saja tidak cukup, media juga harus miliknya sendiri.
19. `POST User mengoleksi media baru ini` lalu `GET Creator melihat siapa yang mengoleksi` → Rina muncul di `collected_by` tanpa email.

**Tahap 6: Upload file & URL publik (2 menit)**, folder 6

20. `POST Upload poster` (Body > form-data, key `poster` tipe File) → **200** + `poster_url`.
21. Klik/buka `poster_url` di browser → gambar tampil tanpa login. Tunjukkan file-nya di `storage/app/public/posters/` dan jelaskan `storage:link`.
22. Upload `bukan-gambar.txt` → **422**. Upload `poster-kebesaran.png` (2,3 MB) → **422** "maksimal 2 MB". Tanpa file → **422**. Tunjukkan `UploadPosterRequest.php`.
23. `POST Ganti poster dengan versi 2` → **200**, lalu `GET Poster lama` → **404** (file lama ikut dihapus).

**Tahap 7: CORS (30 detik)**, folder 7

24. `OPTIONS Preflight dari origin terdaftar` → **204** + header `Access-Control-Allow-Origin: http://localhost:5173`.
25. `GET Dari origin tidak terdaftar` → tidak ada header CORS, browser akan memblokir. Tunjukkan `config/cors.php` dan `CORS_ALLOWED_ORIGINS` di `.env`.

**Tahap 8: Penutup (30 detik)**, folder 8

26. `DELETE Hapus media milik sendiri` → **200**, poster ikut terhapus (**404**).
27. `POST Logout` → **200**, lalu `GET /me` dengan token yang sama → **401**.
28. (Opsional) Jalankan semua lewat **Collection Runner**: 51 request, semua test hijau.

## Konsep yang Sering Ditanyakan

- **JWT itu apa?** Token berbentuk `header.payload.signature`. Payload berisi id pengguna (`sub`) dan waktu kedaluwarsa (`exp`). Signature dibuat dari payload + `JWT_SECRET`, jadi server bisa memastikan token tidak diubah tanpa menyimpan token di database (stateless).
- **Isi JWT bisa dibaca orang lain?** Bisa, payload hanya di-encode Base64URL, tidak dienkripsi. Karena itu payload tidak boleh berisi password. Yang dijamin JWT adalah keasliannya, bukan kerahasiaannya.
- **Kenapa `firebase/php-jwt`, bukan `tymon/jwt-auth`?** Package jwt-auth (dan fork `php-open-source-saver`) butuh ekstensi PHP `sodium`, yang tidak ada di PHP XAMPP macOS. `firebase/php-jwt` adalah library JWT murni PHP. Hasilnya tetap token JWT standar, dan alur buat/cek token terlihat jelas di `JwtService`.
- **Logout JWT bagaimana kalau server tidak menyimpan token?** Saat logout, id unik token (`jti`) dimasukkan ke blacklist (cache) sampai waktu `exp`-nya habis. Token yang ada di blacklist ditolak 401.
- **401 vs 403?** 401 Unauthorized: server tidak tahu kamu siapa (token tidak ada/salah/kedaluwarsa). 403 Forbidden: server tahu kamu siapa, tapi kamu tidak berhak (role user ke Creator Studio, atau creator mengubah media milik creator lain).
- **Middleware role vs Policy?** `role:creator` menjawab "apakah dia creator?". `MediaPolicy` menjawab "apakah media ini miliknya?". Tanpa policy, creator A bisa menghapus media creator B.
- **Kenapa role tidak bisa dipilih saat register?** Kalau bisa, siapa pun bisa menjadikan dirinya creator dan otorisasi jadi tidak berguna. `role` tidak ada di `$fillable` dan tidak ada di `RegisterRequest`. Akun creator dibuat lewat seeder (`forceCreate`).
- **Kenapa koleksi pindah ke `/api/me/collection`?** Di Modul 4 id pengguna diambil dari URL, jadi bisa diganti. Sekarang id diambil dari token, jadi setiap orang hanya bisa mengubah koleksinya sendiri.
- **`storage/app/public` vs `public/storage`?** File disimpan di `storage/app/public` (di luar folder web). `php artisan storage:link` membuat shortcut `public/storage` ke folder itu, sehingga file bisa dibuka lewat `http://127.0.0.1:8000/storage/...`.
- **Kenapa nama file poster acak?** `store()` membuat nama unik, sehingga file tidak saling menimpa dan nama file dari pengguna (yang bisa berisi karakter aneh) tidak dipakai.
- **`mimes` mengecek ekstensi saja?** Tidak. `mimes` membaca isi file. File teks yang di-rename menjadi `.png` tetap ditolak 422.
- **CORS itu apa? Kenapa Postman tidak terkena?** CORS adalah aturan browser: JavaScript dari `http://localhost:5173` tidak boleh membaca response API di `http://127.0.0.1:8000` kecuali API mengizinkannya lewat header `Access-Control-Allow-Origin`. Postman bukan browser, jadi tidak menerapkan aturan ini. Di demo, perilaku browser disimulasikan dengan header `Origin` dan request `OPTIONS` (preflight).
- **Kenapa `allowed_origins` tidak `*`?** `*` mengizinkan website mana pun memanggil API dari browser pengguna. Lebih aman hanya mengizinkan origin frontend sendiri.
- **Sanctum ke mana?** Modul 4 membawa Sanctum dari `php artisan install:api`, tapi tidak dipakai. Di Modul 5 autentikasi memakai JWT, jadi Sanctum dihapus supaya tidak membingungkan.

# FlipPlay API: Demo Modul 4 (Laravel REST API)

Lanjutan demo Modul 3. Di Modul 3, FlipPlay adalah simulasi PHP OOP yang jalan di terminal dan datanya hilang begitu program ditutup. Di Modul 4, entitas yang sama (Media, Pengguna, Koleksi) dipindah ke **database MySQL** dan dibuka sebagai **REST API** dengan Laravel 12, sehingga bisa diakses dari Postman atau frontend.

## Cara Menjalankan

1. Nyalakan MySQL di XAMPP, lalu buat database `flipplay_demo4` (lewat phpMyAdmin).
2. Di folder project:

```bash
cp .env.example .env          # sekali saja, kalau .env belum ada
composer install              # sekali saja, kalau folder vendor belum ada
php artisan key:generate      # sekali saja
php artisan migrate:fresh --seed
php artisan serve
```

3. Import `postman/FlipPlay-Demo-Modul4.postman_collection.json` ke Postman. Base URL: `http://127.0.0.1:8000/api`.

`migrate:fresh --seed` menghapus semua tabel, membuat ulang, lalu mengisi data contoh: 8 media (sama dengan katalog awal di Modul 3), 3 pengguna (Rina, Budi, Dewi), dan beberapa koleksi.

## Dari Modul 3 ke Modul 4

| Modul 3 (PHP OOP, terminal) | Modul 4 (Laravel, database) |
| --- | --- |
| `abstract class Media` + `Anime`, `Drama`, `Manga` | 1 tabel `media`, dibedakan kolom `type` (anime/drama/manga) |
| Property khusus `Anime::$studio`, `Drama::$country`, `Manga::$author` | kolom nullable `studio`, `country`, `author`. Hanya yang sesuai `type` yang boleh diisi |
| Override `getDetail()` di tiap turunan | `MediaResource` menampilkan `studio`/`country`/`author` hanya untuk tipe pemiliknya (`when()`) |
| `getTotalUnits()`, `getUnitLabel()` | kolom `total_units` + accessor `unit_label` (episode/chapter) |
| `class User` dengan array `$collection` | tabel `users` + relasi `belongsToMany` |
| `class CollectionItem` (media + progress) | tabel pivot `media_user` dengan kolom `progress` |
| `MediaLibrary::searchByTitle()` | query scope `Media::search()` → `GET /api/media?search=` |
| `User::addToCollection()` menolak duplikat | custom action `attach()` + respons **409 Conflict** |
| `CollectionItem::getStatus()` | `Media::statusFor()` (Belum mulai / Sedang berjalan / Selesai) |
| Data hilang saat program ditutup | Data tersimpan permanen di MySQL |

## Struktur Database

```text
users                 media                          media_user (pivot)
-----                 -----                          ------------------
id                    id                             id
name                  type  (anime|drama|manga)      media_id  -> media.id  (cascade)
email (unique)        title                          user_id   -> users.id  (cascade)
password              synopsis (nullable)            progress  (default 0)
...                   release_year                   timestamps
                      genres (JSON)                  UNIQUE (media_id, user_id)
                      rating (nullable)
                      total_units
                      studio  (nullable, anime)
                      country (nullable, drama)
                      author  (nullable, manga)
                      UNIQUE (title, type)
```

Relasinya **many-to-many**: satu pengguna bisa mengoleksi banyak media, dan satu media bisa dikoleksi banyak pengguna. Nama pivot `media_user` mengikuti konvensi Laravel: nama kedua model dalam bentuk singular, diurutkan alfabet.

## Daftar Endpoint

Cek dengan `php artisan route:list --path=api`.

| Method | Endpoint | Fungsi | Sukses | Gagal |
| --- | --- | --- | --- | --- |
| GET | `/api/media` | Daftar media (paginate 10). Query: `?search=`, `?type=` | 200 | |
| GET | `/api/media/{media}` | Detail media + siapa saja yang mengoleksi | 200 | 404 |
| POST | `/api/media` | Tambah media | 201 | 422 |
| PATCH | `/api/media/{media}` | Ubah sebagian data media | 200 | 404, 422 |
| DELETE | `/api/media/{media}` | Hapus media | 200 | 404 |
| GET | `/api/users` | Daftar pengguna + jumlah koleksi | 200 | |
| GET | `/api/users/{user}` | Detail pengguna + koleksinya | 200 | 404 |
| GET | `/api/users/{user}/collection` | Koleksi pengguna + progres | 200 | 404 |
| POST | `/api/users/{user}/collection` | **Custom action:** tambah media ke koleksi (`attach`) | 201 | 404, 409, 422 |
| PATCH | `/api/users/{user}/collection/{media}` | **Custom action:** ubah progres (`updateExistingPivot`) | 200 | 404, 422 |
| DELETE | `/api/users/{user}/collection/{media}` | **Custom action:** hapus dari koleksi (`detach`) | 200 | 404 |

Method yang tidak terdaftar, misalnya `POST /api/users`, dibalas **405** beserta daftar method yang tersedia.

Contoh body `POST /api/media`:

```json
{
  "type": "anime",
  "title": "Jujutsu Kaisen",
  "synopsis": "Yuji Itadori menelan jari Sukuna.",
  "release_year": 2020,
  "genres": ["Action", "Supernatural"],
  "rating": 8.6,
  "total_units": 24,
  "studio": "MAPPA"
}
```

Field khusus tipe: anime wajib `studio`, drama wajib `country` (negara asal), manga wajib `author` (pengarang). Mengirim field milik tipe lain (misalnya `author` untuk anime) ditolak **422**.

## Struktur Kode

```text
app/
├── Models/
│   ├── Media.php                  # fillable, casts, DETAIL_FIELDS, event saving, relasi users(), accessor unit_label, scope search/ofType
│   └── User.php                   # + relasi media() (koleksi)
├── Http/
│   ├── Controllers/
│   │   ├── MediaController.php      # CRUD standar media
│   │   ├── UserController.php       # index & show pengguna
│   │   └── CollectionController.php # custom action attach / updateExistingPivot / detach
│   ├── Requests/
│   │   ├── StoreMediaRequest.php      # validasi POST (required) & PATCH (sometimes) + studio/country/author per tipe
│   │   ├── AddToCollectionRequest.php # media_id wajib & harus ada
│   │   └── UpdateProgressRequest.php  # progres 0 sampai total_units
│   └── Resources/
│       ├── MediaResource.php      # format JSON media (+ whenLoaded, whenCounted, whenPivotLoaded)
│       └── UserResource.php       # format JSON pengguna (password tidak pernah ikut)
database/
├── migrations/…create_media_table.php
├── migrations/…create_media_user_table.php
└── seeders/ (DatabaseSeeder, MediaSeeder)
routes/api.php                      # semua endpoint
bootstrap/app.php                   # error /api/* selalu JSON + pesan 404 & 405
postman/FlipPlay-Demo-Modul4.postman_collection.json
```

## Pemetaan ke Ketentuan Demo

| Ketentuan | Bukti |
| --- | --- |
| Satu repositori GitHub berisi project Laravel | [DevJamHub/PemrogramanWEB](https://github.com/DevJamHub/PemrogramanWEB), branch `main` dan `modul4` |
| Minimal 2 entitas dengan relasi Eloquent | `Media` dan `User`, relasi `belongsToMany` di kedua model |
| Migration benar, termasuk foreign key/pivot | `create_media_table`, `create_media_user_table` (`foreignId()->constrained()->cascadeOnDelete()`, unique) |
| Controller CRUD standar untuk Media | `MediaController`: index, show, store, update, destroy |
| Form Request Validation untuk POST/PATCH | `StoreMediaRequest` (judul wajib & tidak boleh duplikat), `AddToCollectionRequest`, `UpdateProgressRequest` |
| API Resource, termasuk relasi dengan `whenLoaded` | `MediaResource` (`collected_by`), `UserResource` (`collection`) |
| Semua endpoint di `routes/api.php`, cek dengan `route:list` | 11 route |
| Minimal satu custom action yang mengubah relasi | `CollectionController@store` (attach), `@destroy` (detach), `@update` (updateExistingPivot) |
| Pengujian happy path & failure path | Postman collection: 30 request, setiap endpoint punya skenario berhasil dan gagal, semua berisi test status code |

## Skenario Demo (urut, sekitar 5 menit)

1. `php artisan route:list --path=api` → tunjukkan 11 route.
2. `GET /api/media?search=attack` → 2 hasil (anime & manga), sama seperti menu cari di Modul 3. Versi anime menampilkan `studio`, versi manga menampilkan `author`.
3. `POST /api/media` Jujutsu Kaisen (studio MAPPA) → **201**. Kirim lagi → **422** "Judul ini sudah ada untuk tipe yang sama".
4. `POST /api/media` dengan judul kosong → **422** dengan daftar error. Anime tanpa `studio` atau dengan `author` → **422**.
5. `POST /api/users/1/collection` `{ "media_id": 9 }` → **201**. Kirim lagi → **409**.
6. `PATCH /api/users/1/collection/9` `{ "progress": 12 }` → status "Sedang berjalan". Coba `999` → **422**.
7. `GET /api/users/1` → koleksi Rina lengkap dengan `progress_label`.
8. `GET /api/media/9` → `collected_by` berisi Rina beserta progresnya (detail media + pengguna yang mengoleksi).
9. `DELETE /api/users/1/collection/9` → **200**, ulangi → **404**.
10. `GET /api/media/999` → **404** "Data tidak ditemukan". `POST /api/users` → **405**.

Postman Collection Runner bisa menjalankan semua request sekaligus (jalankan `migrate:fresh --seed` dulu).

## Konsep yang Sering Ditanyakan

- **Kenapa satu tabel `media`, bukan tabel anime/drama/manga terpisah?** Kolomnya hampir sama semua. Cukup dibedakan kolom `type`, mirip abstract class `Media` di Modul 3 yang punya 3 turunan.
- **Lalu `studio`, `country`, `author` disimpan di mana?** Di tabel yang sama sebagai kolom nullable. Hanya satu yang terisi sesuai `type`, sama seperti di Modul 3 hanya `Anime` yang punya `$studio`. Pemetaannya ada di `Media::DETAIL_FIELDS` dan dipakai ulang oleh validasi, seeder, dan event `saving`.
- **`required`, `filled`, `prohibited`?** `required`: wajib dikirim dan tidak kosong (POST anime wajib `studio`). `filled`: boleh tidak dikirim, tapi kalau dikirim tidak boleh kosong (PATCH). `prohibited`: tidak boleh dikirim sama sekali (`author` untuk anime).
- **Event `saving` di Model?** Dijalankan otomatis setiap kali media disimpan. Kolom milik tipe lain dikosongkan, jadi kalau PATCH mengganti tipe anime → manga, `studio` lama ikut terhapus dan `author` wajib dikirim.
- **`$this->when()` di Resource?** Field hanya muncul kalau kondisinya benar. `studio` hanya tampil untuk anime, mirip override `getDetail()` di Modul 3.
- **Pivot table itu apa?** Tabel penghubung untuk relasi many-to-many. Isinya pasangan `media_id` + `user_id`, ditambah data milik relasi itu sendiri (`progress`). Dipanggil lewat `withPivot('progress')`.
- **`attach()` vs `create()`?** `attach()` hanya menambah baris di pivot (menghubungkan dua data yang sudah ada). Media-nya sendiri tidak dibuat ulang. `detach()` kebalikannya.
- **Kenapa 409, bukan 422?** 422 artinya format input salah. 409 artinya inputnya benar, tapi bentrok dengan data yang sudah ada (media sudah ada di koleksi).
- **Race condition?** Pengecekan duplikat dilakukan dulu di controller. Kalau dua request masuk bersamaan dan sama-sama lolos, unique index `(media_id, user_id)` di database menolak yang kedua. Error itu ditangkap (`UniqueConstraintViolationException`) dan dibalas 409.
- **Route Model Binding?** `show(Media $media)`: Laravel otomatis mencari media berdasarkan ID di URL. Kalau tidak ada, langsung 404 tanpa `findOrFail()` manual.
- **Kenapa ada `->parameters(['media' => 'media'])`?** Laravel menganggap "media" itu jamak dari "medium", jadi parameter default-nya `{medium}`. Dipaksa jadi `{media}` agar cocok dengan `$media` di controller.
- **`required` vs `sometimes`?** POST memakai `required` (wajib ada). PATCH memakai `sometimes` (divalidasi hanya kalau dikirim), jadi bisa ubah satu field saja.
- **`whenLoaded`, `whenCounted`, `whenPivotLoaded`?** Field hanya muncul di JSON kalau datanya memang diambil (`load('users')`, `withCount('users')`, atau lewat relasi koleksi). Ini mencegah query tambahan yang tidak perlu (N+1).
- **Eager loading?** Relasi diambil sekaligus dalam 1 query tambahan, bukan 1 query per baris (N+1). Dipakai di `MediaController@show` (`load('users')`), `UserController@show` (`load('media')`), dan `withCount()` di kedua `index`. `load()` dipakai karena modelnya sudah diambil oleh Route Model Binding. Kalau query dibuat sendiri, bentuknya `Media::with('users')->get()`.
- **Accessor & query scope?** `unit_label` dihitung otomatis dari `type`. `scopeSearch` dan `scopeOfType` membuat filter bisa dipakai ulang: `Media::search('attack')->ofType('manga')`.
- **Kenapa error selalu JSON?** Di `bootstrap/app.php`, `shouldRenderJsonWhen` memaksa error di `/api/*` dibalas JSON walaupun Postman tidak mengirim `Accept: application/json`. Tanpa ini, validasi gagal akan me-redirect (302). Handler 404 dan 405 di file yang sama mengganti pesan bawaan (bahasa Inggris + stack trace saat `APP_DEBUG=true`) dengan pesan singkat berbahasa Indonesia.
- **`serialize_precision` di AppServiceProvider?** php.ini XAMPP membuat rating `8.8` tampil `8.8000000000000007…` di JSON. Baris itu membuatnya tampil normal.

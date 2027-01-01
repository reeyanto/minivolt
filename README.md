# Minivolt — Headless CMS

<p align="center">
  <img src="minivolt.svg" alt="Minivolt Logo" width="120"/>
</p>

<p align="center">
  <img src="https://img.shields.io/badge/version-1.1.1-blue.svg" alt="Version 1.1.1"/>
  <img src="https://img.shields.io/badge/license-MIT-green.svg" alt="License MIT"/>
</p>

**Minivolt** adalah headless CMS ringan yang dibangun di atas [MiniMVC](https://github.com/reeyanto/minimvc).
Kelola konten lewat admin panel dengan *collection builder* drag & drop — tanpa menulis migrasi
atau kode per resource — dan konsumsi konten langsung sebagai REST API JSON.

## Fitur

- **Collection plug-and-play** — buat collection baru, drag & drop field-nya (text, textarea,
  number, email, date, radio, dropdown, checkbox, **file upload**, **relation**), lalu simpan.
  Tidak ada migrasi database per collection: field disimpan sebagai skema dinamis.
- **Admin panel** — bahasa Inggris, Tailwind CSS, sidebar collapsible, toast notifikasi,
  dialog konfirmasi kustom, tabel entri dengan sortir semua kolom, pencarian otomatis
  (debounce), dan paginasi.
- **Multi-role** — role Administrator, Editor, dan Viewer; akses per collection bisa
  diatur per role (RBAC).
- **Profile & keamanan** — ubah profil dan ganti password per user.
- **REST API** — semua konten published tersedia di `/api/v1/{collection}` dengan
  autentikasi header `X-API-KEY`.

## Tipe field

| Tipe | Keterangan |
|------|------------|
| `text`, `textarea`, `number`, `email`, `date` | field dasar |
| `radio`, `select` | pilihan; options berupa daftar dipisah koma |
| `checkbox` | boolean |
| `fileupload` | unggah berkas; options = ekstensi yang diizinkan (mis. `pdf, jpg`); berkas tersimpan di `public/uploads/{collection}` |
| `collection` | relasi ke collection lain; options = slug collection target; nilai = id entry target |

## REST API

| Method | Endpoint | Keterangan |
|--------|----------|------------|
| GET | `/api/v1` | daftar collection + skema field |
| GET | `/api/v1/{slug}` | daftar entry published (`?page`, `?per_page`, `?sort`, `?dir`, `?{field}=value`, `?include=`) |
| GET | `/api/v1/{slug}/{id}` | detail entry |
| POST | `/api/v1/{slug}` | buat entry (body JSON = field collection) |
| PUT / PATCH | `/api/v1/{slug}/{id}` | update sebagian (partial) |
| DELETE | `/api/v1/{slug}/{id}` | hapus entry |

Semua method non-GET memerlukan header `X-API-KEY`.

### Format respons

```json
{
  "data": [
    {
      "id": 1,
      "published": 1,
      "title": "Company Launches New Product Line for 2027",
      "categories_id": 2,
      "created_at": "...",
      "updated_at": "..."
    }
  ],
  "meta": {
    "id": 1,
    "collection": "news",
    "total": 1,
    "page": 1,
    "per_page": 10,
    "total_pages": 1
  }
}
```

- Field relasi keluar sebagai `<field>_id` (id entry target).
- Tambahkan `?include=<relation_field>` (bisa dipisah koma) untuk menyertakan
  objek target di `<field>` — informatif tanpa memperberat respons default.

## Spesifikasi Teknis

| Komponen | Keterangan |
|----------|------------|
| PHP | >= 8.0 |
| Framework | [MiniMVC](https://github.com/reeyanto/minimvc) `^1.5` — dipasang sebagai dependensi Composer (Router, Query Builder, Migrations, CLI) |
| Database | MariaDB / MySQL (utf8mb4) |
| Ikon | [Heroicons](https://heroicons.com) v2 via `roelmagdaleno/php-heroicons` `^1.1` |
| Frontend | Tailwind CSS via CDN + SortableJS (drag & drop) — **tanpa build step** |
| Autentikasi admin | Session (login di `/admin/login`) |
| Autentikasi API | Header `X-API-KEY` |
| Data per halaman | **10** (default, admin & API; bisa diubah via `?per_page`, maks 100) |
| Server development | PHP built-in server (`php -S 0.0.0.0:8000 -t public`) |

## Instalasi

```bash
composer create-project reeyanto/minivolt nama-project
cd nama-project
```


### 1. Konfigurasi database
File `.env` dibuat otomatis oleh installer. Sesuaikan kredensial MySQL/MariaDB,
lalu pastikan database-nya sudah ada:
```sql
CREATE DATABASE IF NOT EXISTS minivolt_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### 2. Migrasi & seed admin
```bash
php mini migrate:fresh     # buat tabel + user admin awal dari .env
```

### 3. Jalankan server
```bash
php -S 0.0.0.0:8000 -t public
```

Login admin: `http://localhost:8000/admin/login` (kredensial dari `.env`).
Halaman `/` dan `/admin` otomatis mengarah ke login bila belum masuk.

## Teknologi

- [MiniMVC](https://github.com/reeyanto/minimvc) — framework MVC PHP ringan (Router, Query Builder, Migrations, CLI)
- Tailwind CSS via CDN + SortableJS (drag & drop field builder) — tanpa build step
- [Heroicons](https://heroicons.com) via `roelmagdaleno/php-heroicons`
- MariaDB / MySQL

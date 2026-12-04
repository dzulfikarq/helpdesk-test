# Helpdesk Ticketing

Aplikasi helpdesk sederhana: user membuat tiket, agent/admin menindaklanjuti, dan semua pihak bisa berdiskusi lewat komentar.

| Bagian | Stack |
|---|---|
| `backend/` | Laravel 13, Sanctum (token API), SQLite |
| `frontend/` | Nuxt 4 (SPA), TypeScript |

## Menjalankan

### Opsi A — Podman / Docker (disarankan)

```bash
podman compose up --build      # atau: docker compose up --build
```

- Frontend: http://localhost:3000
- API: http://localhost:8000/api/v1

Saat pertama kali jalan, database SQLite dibuat dan diisi data demo otomatis.

### Opsi B — Native

Prasyarat: PHP 8.3+, Composer 2, Node.js 22+.

```bash
# Backend
cd backend
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan serve --port=8000

# Frontend (terminal lain)
cd frontend
npm ci
npm run dev
```

## Akun demo

Semua akun memakai password `password` (data sintetis).

| Email | Role |
|---|---|
| `admin@helpdesk.test` | admin |
| `agent1@helpdesk.test`, `agent2@helpdesk.test` | agent |
| `user1@helpdesk.test`, `user2@helpdesk.test`, `user3@helpdesk.test` | user |

## Menjalankan test

```bash
# Backend (PHPUnit)
podman compose exec backend php artisan test      # atau native: cd backend && php artisan test
podman compose exec backend vendor/bin/pint --test

# Frontend (Vitest, ESLint, typecheck)
podman compose exec frontend npm test             # atau native: cd frontend && npm test
podman compose exec frontend npm run lint
podman compose exec frontend npm run typecheck
```

## Aturan akses

| Aksi | user | agent | admin |
|---|---|---|---|
| Lihat & komentar tiket milik sendiri | ✅ | ✅ | ✅ |
| Lihat & komentar semua tiket | ❌ | ✅ | ✅ |
| Ubah judul/deskripsi/prioritas tiket sendiri (status `open`) | ✅ | ✅ | ✅ |
| Ubah status & penugasan tiket | ❌ | ✅ | ✅ |
| Kelola role user | ❌ | ❌ | ✅ |

## API (ringkas)

Semua endpoint di bawah prefix `/api/v1` dan (kecuali login) membutuhkan header `Authorization: Bearer <token>`.

| Method | Path | Keterangan |
|---|---|---|
| POST | `/auth/login` | Login, mengembalikan token |
| POST | `/auth/logout` | Revoke token saat ini |
| GET | `/auth/me` | User saat ini |
| GET | `/tickets` | List (paginated). Query: `q`, `status`, `priority`, `assigned_to`, `sort`, `direction`, `per_page` (maks 50), `page` |
| POST | `/tickets` | Buat tiket |
| GET | `/tickets/{id}` | Detail tiket + komentar |
| PATCH | `/tickets/{id}` | Ubah judul/deskripsi/prioritas |
| PATCH | `/tickets/{id}/manage` | (staff) Ubah status/penugasan |
| POST | `/tickets/{id}/comments` | Tambah komentar |
| GET | `/staff` | (staff) Daftar agent/admin |
| GET | `/admin/users` | (admin) List user |
| PATCH | `/admin/users/{id}/role` | (admin) Ubah role |

Format response: sukses `{ "data": ..., "meta": ... }`; error `{ "message": ..., "errors": { "field": [...] } }`.

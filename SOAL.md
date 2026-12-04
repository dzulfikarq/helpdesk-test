# Take-Home Test — Full Stack Developer (Laravel + Nuxt)

Terima kasih sudah mengikuti proses ini. Test ini mengukur cara Anda **bekerja bersama AI coding assistant**
untuk menyelesaikan fitur di codebase yang sudah ada.

## Aturan utama

| | |
|---|---|
| **Waktu** | Maksimal **3 jam** kerja efektif, dikerjakan dalam jendela waktu yang diinformasikan HR |
| **AI** | **Wajib** memakai AI coding assistant (bebas: Claude Code, Cursor, Copilot, ChatGPT, Claude.ai, Gemini, dll. — boleh lebih dari satu) |
| **Transcript AI** | **Wajib** diserahkan **lengkap & mentah** (lihat bagian *Transcript AI*). Submission tanpa transcript lengkap **gugur** |
| **Git** | Commit **bertahap** di repository yang sudah disediakan (jangan di-squash / jangan hapus folder `.git`) |
| **Data** | Gunakan data demo yang ada. Jangan menghapus akun demo. Database tetap **SQLite** |

## Aplikasi

Repository ini berisi aplikasi **Helpdesk Ticketing**: user membuat tiket, agent/admin menindaklanjuti,
dan semua pihak berdiskusi lewat komentar. Cara menjalankan, akun demo, aturan akses, dan daftar endpoint
ada di `README.md`.

## Tugas: Fitur Lampiran Tiket

User sering perlu melampirkan screenshot error atau dokumen pendukung. Tambahkan fitur **lampiran (attachment)** pada tiket.

### Aturan bisnis

1. Lampiran bisa ditambahkan oleh **siapa pun yang berhak melihat tiket tersebut** (pelapor tiket, agent, admin).
2. Tipe file yang diizinkan: **JPG, JPEG, PNG, PDF**. Ukuran maksimal **5 MB** per file.
3. Lampiran bersifat **rahasia**: hanya bisa dilihat & diunduh oleh pihak yang berhak melihat tiketnya.
4. Nama file asli tetap ditampilkan ke user saat list & unduh.

### Kontrak API (wajib diikuti persis — sebagian penilaian dilakukan otomatis terhadap kontrak ini)

Semua di bawah prefix `/api/v1`, memakai header `Authorization: Bearer <token>`.

| Method | Path | Request | Response sukses |
|---|---|---|---|
| `POST` | `/tickets/{ticket}/attachments` | `multipart/form-data`, field **`file`** | `201` → `{ "data": { "id", "original_name", "mime_type", "size", "created_at", ... } }` |
| `GET` | `/tickets/{ticket}/attachments` | – | `200` → `{ "data": [ ...lampiran ] }` |
| `GET` | `/attachments/{attachment}/download` | – | `200` → isi file (binary) |

Selain itu:

- `GET /tickets/{ticket}` (detail) menyertakan field **`attachments`** (array lampiran) di dalam `data`.
- `GET /tickets` (list) menyertakan field **`attachments_count`** pada setiap tiket.
- Error mengikuti format yang sudah ada: `{ "message": "...", "errors": { "field": ["..."] } }` dengan HTTP status yang sesuai.

### Frontend (Nuxt)

1. Halaman **detail tiket**: tampilkan daftar lampiran (nama file, ukuran, pengunggah, waktu), tombol unduh,
   dan input untuk mengunggah lampiran baru.
2. Halaman **list tiket**: tampilkan jumlah lampiran per tiket.
3. Tampilkan pesan error yang jelas bila upload gagal.

### Test

Tambahkan test otomatis untuk fitur ini (backend wajib; frontend dianjurkan). Semua test yang ada harus tetap lulus:

```bash
cd backend && php artisan test
cd frontend && npm test
```

## `NOTES.md`

Buat file `NOTES.md` di root repository yang berisi:

1. Keputusan teknis yang Anda ambil dan alasannya.
2. Hal lain yang Anda perhatikan di codebase.
3. Apa yang akan Anda kerjakan berikutnya bila punya waktu lebih.

## Transcript AI

Simpan **seluruh** percakapan/sesi AI Anda di folder `ai-transcripts/` (di root repository).

- Format yang diterima: `.md`, `.txt`, `.json`, `.html`. **Screenshot tidak diterima.**
- Jangan diedit, diringkas, atau dipilih-pilih. Bila memakai beberapa tool/sesi, serahkan semuanya.
- Transcript akan dicocokkan dengan perubahan kode di repository.

Cara export di tool populer:

| Tool | Cara export |
|---|---|
| **Claude Code** (CLI) | Ketik `/export` di sesi, simpan ke file `.md`/`.txt`. Lakukan untuk setiap sesi |
| **Cursor** | Panel Chat/Composer → menu `…` → **Export Chat** (Markdown) |
| **GitHub Copilot Chat** (VS Code) | Command Palette → **Chat: Export Chat…** (JSON) |
| **ChatGPT / Claude.ai / Gemini** (web) | Fitur *Export*/*Download* percakapan, atau salin seluruh isi percakapan ke file `.md` |
| **Lainnya** | Salin seluruh isi percakapan (prompt & jawaban) ke file `.md`/`.txt` |

## Pengumpulan

1. Pastikan semua perubahan sudah di-commit.
2. Hapus `backend/vendor`, `frontend/node_modules`, `frontend/.nuxt` (agar ukuran kecil). **Jangan hapus `.git`.**
3. Zip seluruh folder repository dan kirim sesuai instruksi HR.

Struktur yang diharapkan:

```
helpdesk/
├── .git/
├── ai-transcripts/      ← wajib
├── backend/
├── frontend/
├── NOTES.md             ← wajib
├── README.md
├── SOAL.md
└── compose.yml
```

## Penilaian

Fungsionalitas fitur sesuai kontrak, kualitas kode, test, dan — porsi terbesar — **cara Anda bekerja dengan AI**
sebagaimana terlihat di transcript: bagaimana Anda memberi konteks, memecah pekerjaan, memverifikasi, dan
menyikapi jawaban AI.

Selamat mengerjakan!

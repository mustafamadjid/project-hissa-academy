# Hissa Market Analytics

Dashboard analitik pasar saham untuk membaca pola akumulasi, distribusi, net value, serta aktivitas investor foreign dan domestic pada saham-saham yang tersedia.

Proyek ini terdiri dari frontend interaktif berbasis Vue dan backend API berbasis Laravel. Data dapat dianalisis berdasarkan rentang tanggal, kode saham, granularitas, limit ranking, dan filter nilai minimum.

> Catatan: repository ini menyediakan data contoh melalui migration backend. Pastikan sumber data dan definisi metrik diverifikasi kembali sebelum digunakan untuk keputusan investasi.

## Fitur utama

- Ringkasan akumulasi dan distribusi pasar.
- Ranking emiten berdasarkan net value tertinggi dan terendah.
- Analisis komposisi dominance ratio investor institusi, retail, dan mixed.
- Market scanner berbasis heatmap net value lintas saham dan tanggal.
- Analisis cross-sectional foreign net flow terhadap net value.
- Detail saham dengan beberapa perspektif aliran dana investor.
- Filter tanggal dan kode saham yang tersinkron ke URL query.
- Loading state, empty state, error state, dan tombol retry pada grafik.
- Validasi respons API menggunakan schema Zod di frontend.
- Endpoint API dilengkapi validasi parameter, throttling berbasis IP, dan pencatatan performa query/request.

## Data yang tersaji

### Data pasar

- Kode saham/emiten yang tersedia.
- Net value agregat per emiten dalam satu periode.
- Klasifikasi saham: `akumulasi` atau `distribusi`.
- Nilai broker/top net value pada data dominance.

### Data dominance ratio

Komposisi transaksi berdasarkan kategori investor:

- `Institusi`
- `Retail`
- `Mixed`

Data ini ditampilkan sebagai proporsi terhadap total transaksi, dengan dukungan granularitas harian, mingguan, dan bulanan.

### Data foreign dan domestic flow

Untuk setiap saham dan tanggal, backend menyediakan:

- Domestic buy
- Foreign buy
- Domestic sell
- Foreign sell
- Domestic net flow
- Foreign net flow
- Foreign gross buy dan gross sell

Satuan nilai keuangan yang dikirim API adalah IDR.

### Data net value

- Tren net value harian per emiten.
- Net value kumulatif sejak awal periode yang dipilih.
- Net value lintas saham dan tanggal untuk kebutuhan scanning pasar.
- Perbandingan foreign net flow dengan net value secara agregat dalam satu periode.

## Halaman dan grafik

### 1. Market Overview — `/market`

Halaman ringkasan pasar dengan filter periode, limit ranking, kode saham, dan granularitas dominance ratio.

- **Dominance Ratio** — grafik komposisi proporsi investor institusi, retail, dan mixed.
- **Net Value Ranking** — grafik bar divergen; bar ke kanan menunjukkan akumulasi dan bar ke kiri menunjukkan distribusi, dengan nilai nol sebagai titik tengah. Bar dapat diklik untuk membuka detail saham.

### 2. Market Scanner — `/market/scanner`

- **Net Value Heatmap** — peta panas net value berdasarkan saham dan tanggal. Sel kosong menunjukkan data tidak tersedia. Saham pada heatmap dapat dipilih untuk membuka detail saham.

### 3. Analisis Foreign Flow — `/market/analysis/foreign-flow`

Membandingkan aktivitas foreign flow dengan net value lintas saham dalam periode terpilih.

- **Foreign Flow vs Net Value Scatter Plot** — setiap titik merepresentasikan saham; tersedia filter nilai minimum absolut dan limit hingga 100 item.

### 4. Detail Saham — `/stocks/:stockCode`

Menampilkan analisis lebih rinci untuk satu kode saham dan periode tertentu.

- **Tren Net Value** — grafik garis net value harian; nilai positif menunjukkan akumulasi dan nilai negatif menunjukkan distribusi.
- **Investor Net Flow** — perbandingan foreign net flow dan domestic net flow per hari.
- **Foreign Buy vs Sell** — perbandingan gross foreign buy dan gross foreign sell per hari; net flow tersedia pada tooltip.
- **Cumulative Net Value** — perkembangan net value kumulatif yang di-reset dari awal periode terpilih.

## Struktur aplikasi

```text
.
├── backend/                 # Laravel API dan akses database
│   ├── app/Features/        # Modul fitur per domain analitik
│   ├── database/            # Migration, factory, dan seeder
│   └── routes/api/v1/       # Definisi endpoint API v1
├── frontend/                # Vue 3 SPA
│   └── src/features/        # Modul halaman, API client, mapper, schema, dan chart
├── apidocs.yaml             # Spesifikasi dokumentasi API
├── design.md                # Dokumen desain produk
└── README.md
```

Backend menggunakan pola feature-oriented. Setiap fitur umumnya memiliki contract, model, repository, service, exception, dan controller sendiri. Frontend memisahkan page, component, composable query, API client, schema, type, dan mapper chart per fitur.

## Tech stack

### Frontend

- Vue 3 dengan Composition API
- TypeScript
- Vite
- Vue Router
- TanStack Vue Query untuk fetching dan caching data
- Apache ECharts melalui `vue-echarts`
- Tailwind CSS
- Axios
- Zod
- Vitest, Vue Test Utils, dan jsdom
- ESLint

### Backend

- PHP 8.3+
- Laravel 13
- Laravel Tinker
- PostgreSQL sebagai konfigurasi database utama pada `.env.example`
- Composer
- Pest dan Pest Laravel untuk pengujian
- Laravel Pint untuk formatting
- Middleware throttling dan observability request/query

## Prasyarat

Pastikan perangkat sudah memiliki:

- PHP `8.3` atau lebih baru
- Composer
- Node.js dan npm
- PostgreSQL
- Git

## Instalasi

### 1. Clone repository

```bash
git clone <URL-REPOSITORY>
cd project-sandbox
```

### 2. Siapkan database PostgreSQL

Buat database sesuai konfigurasi lokal, misalnya:

```sql
CREATE DATABASE backend;
```

Sesuaikan kredensial database pada `backend/.env` setelah file tersebut dibuat.

### 3. Instalasi backend

```bash
cd backend
composer install
copy .env.example .env        # Windows PowerShell
# cp .env.example .env        # macOS/Linux
php artisan key:generate
php artisan migrate
```

Atur minimal variabel berikut pada `backend/.env`:

```dotenv
APP_URL=http://localhost:8000

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=backend
DB_USERNAME=root
DB_PASSWORD=
```

Migration `2026_08_24_090023_create_all_updated_table.php` membuat tabel analitik dan memasukkan data contoh yang digunakan oleh dashboard.

### 4. Instalasi frontend

Buka terminal baru dari root repository:

```bash
cd frontend
npm install
copy .env.example .env        # Windows PowerShell, jika file tersedia
# cp .env.example .env        # macOS/Linux
```

Jika belum ada file `frontend/.env`, buat file tersebut dengan isi:

```dotenv
VITE_API_BASE_URL=http://localhost:8000/api/v1
```

## Menjalankan aplikasi saat development

Jalankan backend:

```bash
cd backend
php artisan serve --host=127.0.0.1 --port=8000
```

Jalankan frontend di terminal lain:

```bash
cd frontend
npm run dev
```

Buka URL yang diberikan Vite, biasanya `http://localhost:5173`.

Backend juga menyediakan script untuk menjalankan server Laravel, queue listener, dan Vite secara bersamaan dari direktori `backend`:

```bash
cd backend
composer run dev
```

## Perintah yang tersedia

### Backend

```bash
cd backend
composer run setup       # install, env, key, migration, install frontend, build
composer run dev         # Laravel server + queue listener + Vite
composer run test        # Menjalankan PHP/Laravel test suite
php artisan migrate:fresh
```

### Frontend

```bash
cd frontend
npm run dev              # Development server
npm run build            # Type-check dan production build
npm run preview          # Preview hasil production build
npm run type-check      # Type-check TypeScript/Vue
npm run lint             # ESLint
npm run test             # Vitest sekali jalan
npm run test:watch       # Vitest watch mode
```

## API endpoint

Base URL default: `http://localhost:8000/api/v1`

| Method | Endpoint | Kegunaan |
|---|---|---|
| GET | `/market/stock-codes` | Daftar kode saham yang tersedia |
| GET | `/market/net-value-ranking` | Ranking net value/akumulasi-distribusi |
| GET | `/market/dominance-ratio` | Dominance ratio investor |
| GET | `/market/net-value-heatmap` | Data heatmap net value |
| GET | `/market/foreign-flow-net-value-scatter` | Data scatter foreign flow vs net value |
| GET | `/tren-net-value/{stockCode}` | Tren net value per emiten |
| GET | `/market/stocks/{stock_code}/cumulative-net-value` | Net value kumulatif |
| GET | `/market/stocks/{stock_code}/investor/net-flow` | Foreign dan domestic net flow |
| GET | `/market/stocks/{stock_code}/foreign/gross-flow` | Foreign gross buy/sell |

Sebagian besar endpoint analitik membutuhkan `start_date` dan `end_date` dengan format `YYYY-MM-DD`. `end_date` tidak boleh lebih awal dari `start_date`. Parameter tambahan seperti `stock_code`, `granularity`, `limit`, `aggregation`, dan `min_abs_value` bergantung pada endpoint.

Contoh request:

```text
GET /api/v1/market/net-value-ranking?start_date=2026-08-10&end_date=2026-08-14&limit=10
```

## Pengujian dan kualitas kode

Sebelum membuka pull request, jalankan pemeriksaan berikut:

```bash
cd frontend
npm run type-check
npm run lint
npm run test
npm run build

cd ../backend
composer run test
```

## Lisensi

Belum ada lisensi proyek yang ditetapkan secara eksplisit pada repository ini. Tambahkan file `LICENSE` sebelum mendistribusikan proyek secara publik.

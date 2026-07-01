# P2P Investment Platform — Laravel Backend

Backend API untuk platform **P2P Investment / Crowdfunding** yang bersifat white-label, multi-tenant, dan cross-border.

---

## Deskripsi Singkat

Satu sistem melayani banyak operator (tenant) dengan subdomain masing-masing. Investor dan agent mendaftar sekali di platform pusat dan bisa berinvestasi ke proyek-proyek di semua tenant, lintas negara dan lintas mata uang.

### Aktor
| Aktor | Scope | Keterangan |
|---|---|---|
| **Admin** | Per-tenant | Review proyek, approve pembayaran, kelola setting |
| **Issuer** | Per-tenant | Submit proyek untuk pendanaan |
| **Investor** | Cross-tenant | Daftar sekali, invest ke semua tenant |
| **Agent** | Cross-tenant | Rekrut investor, jaringan 3 tier (Bronze/Silver/Gold) |

---

## Tech Stack

- **Framework**: Laravel 10 (PHP 8.1)
- **Database**: MySQL 8 — single database, model terpisah by namespace (Central / Tenant)
- **Multi-tenancy**: stancl/tenancy v3 — subdomain routing tanpa database-per-tenant
- **Autentikasi**: Laravel Sanctum (API token)
- **Kalkulasi uang**: PHP BCMath (presisi tinggi, menghindari floating point error)
- **Komisi**: Event-driven (Event + Listener via queue)
- **Scheduler**: Laravel Scheduler — unlock investasi otomatis harian
- **Exchange rate**: Node.js scraper (tanpa API pihak ketiga)

---

## Cara Install

### 1. Clone repository

```bash
git clone https://github.com/tonnyheru/P2P-Investment-Platform.git
cd P2P-Investment-Platform
```

### 2. Install dependencies

```bash
composer install
```

### 3. Setup environment

```bash
cp .env.example .env
php artisan key:generate
```

Edit file `.env`, sesuaikan konfigurasi database:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=p2p_central
DB_USERNAME=root
DB_PASSWORD=

QUEUE_CONNECTION=sync
```

### 4. Buat database

Buat database bernama `p2p_central` di MySQL:

```sql
CREATE DATABASE p2p_central;
```

### 5. Tambahkan koneksi `central` di `config/database.php`

Tambahkan blok berikut di dalam array `connections`, setelah blok `mysql`:

```php
'central' => [
    'driver'    => 'mysql',
    'url'       => env('DATABASE_URL'),
    'host'      => env('DB_HOST', '127.0.0.1'),
    'port'      => env('DB_PORT', '3306'),
    'database'  => env('DB_DATABASE', 'p2p_central'),
    'username'  => env('DB_USERNAME', 'root'),
    'password'  => env('DB_PASSWORD', ''),
    'charset'   => 'utf8mb4',
    'collation' => 'utf8mb4_unicode_ci',
    'prefix'    => '',
    'strict'    => true,
    'engine'    => null,
],
```

### 6. Jalankan migration

```bash
# Migration central (users, tenants, wallets, exchange_rates, dll)
php artisan migrate --path=database/migrations/central --database=central

# Migration Sanctum
php artisan migrate --database=central

# Migration tenant (projects, investments, commissions, dll)
php artisan migrate --path=database/migrations/tenant --database=central
```

### 7. Jalankan seeder

```bash
# Default settings (eligible countries, referral rate)
php artisan db:seed --class=SettingsSeeder --database=central

# Default commission rates (Bronze/Silver/Gold)
php artisan db:seed --class=AgentCommissionRateSeeder
```

### 8. Jalankan server

```bash
php artisan serve
```

---

## Setup Subdomain Lokal (untuk testing tenant)

Tambahkan baris berikut di file `C:\Windows\System32\drivers\etc\hosts` (Windows) atau `/etc/hosts` (Mac/Linux):

```
127.0.0.1   nama-tenant.localhost
```

Contoh untuk tenant dengan subdomain `properti-id`:
```
127.0.0.1   properti-id.localhost
```

---

## API Endpoints

### Central API (root domain — `http://127.0.0.1:8000`)

#### Auth
| Method | Endpoint | Keterangan |
|---|---|---|
| POST | `/api/auth/register/investor` | Daftar sebagai investor |
| POST | `/api/auth/register/agent` | Daftar sebagai agent |
| POST | `/api/auth/register/tenant` | Daftar sebagai operator tenant |
| POST | `/api/auth/login` | Login semua role |
| POST | `/api/auth/logout` | Logout |

#### Wallet
| Method | Endpoint | Keterangan |
|---|---|---|
| GET | `/api/wallet` | Lihat saldo wallet |
| GET | `/api/wallet/transactions` | Riwayat transaksi |
| POST | `/api/wallet/withdraw` | Request withdrawal |

#### Superadmin
| Method | Endpoint | Keterangan |
|---|---|---|
| GET | `/api/admin/tenants` | Daftar semua tenant |
| POST | `/api/admin/tenants/{id}/approve` | Approve tenant |
| POST | `/api/admin/tenants/{id}/suspend` | Suspend tenant |
| GET | `/api/admin/settings` | Lihat settings platform |
| PUT | `/api/admin/settings/{key}` | Update setting |
| GET | `/api/admin/exchange-rates` | Lihat kurs terbaru |

---

### Tenant API (subdomain — `http://nama-tenant.localhost:8000`)

#### Admin Tenant
| Method | Endpoint | Keterangan |
|---|---|---|
| GET | `/api/admin/projects` | Daftar proyek |
| PUT | `/api/admin/projects/{id}` | Edit return values proyek |
| POST | `/api/admin/projects/{id}/publish` | Publish proyek |
| POST | `/api/admin/projects/{id}/reject` | Tolak proyek |
| GET | `/api/admin/topups` | Daftar request topup |
| POST | `/api/admin/topups/{id}/approve` | Approve topup |
| POST | `/api/admin/topups/{id}/reject` | Tolak topup |
| GET | `/api/admin/commission-rates` | Lihat rate komisi |
| PUT | `/api/admin/commission-rates/{tier}` | Update rate komisi |
| GET | `/api/admin/reports/revenue` | Laporan pendapatan |

#### Issuer
| Method | Endpoint | Keterangan |
|---|---|---|
| GET | `/api/issuer/projects` | Daftar proyek milik issuer |
| POST | `/api/issuer/projects` | Submit proyek baru |
| PUT | `/api/issuer/projects/{id}` | Edit proyek (hanya saat submitted) |

#### Investor
| Method | Endpoint | Keterangan |
|---|---|---|
| GET | `/api/projects` | Daftar proyek published (public) |
| POST | `/api/topup` | Submit request topup |
| POST | `/api/projects/{id}/invest` | Invest ke proyek |
| GET | `/api/investments` | Riwayat investasi |

---

## Artisan Commands

```bash
# Unlock investasi yang sudah melewati lock period (dijalankan otomatis oleh scheduler)
php artisan investments:unlock

# Update tier agent berdasarkan jumlah downline
php artisan agents:update-tiers

# Scrape exchange rate terbaru
php artisan rates:scrape
```

---

## Mekanisme Bisnis Utama

### Konversi Mata Uang
- Saat **invest**: home currency investor → tenant currency (kurs saat invest, disimpan permanen)
- Saat **unlock**: tenant currency → home currency investor (kurs saat unlock)
- Selama terkunci, nilai disimpan dalam tenant currency

### Struktur Komisi
| Tipe | Trigger | Rate Default |
|---|---|---|
| Referral | Investor yang direferensikan berhasil invest | 1% dari nilai investasi |
| Agent Direct | Investor rekrutan langsung agent invest | Bronze 4%, Silver 5%, Gold 6% |
| Agent Override | Investor rekrutan downline agent invest | Bronze 0.5%, Silver 0.5%, Gold 0.7% |

### Validasi Publish Project
- `investor_return_rate` ≤ 50% × `gross_return_rate`
- Total estimasi komisi tidak boleh melebihi `platform_margin`

---

## Struktur Database

### Central Database (`p2p_central`)
- `tenants` — data operator platform
- `users` — semua user (investor, agent, issuer, admin) — cross-tenant
- `wallets` + `wallet_transactions` — saldo dan riwayat transaksi
- `exchange_rates` — hasil scraping kurs
- `agent_networks` — hierarki agent (adjacency list, max 3 level)
- `agent_investor` — relasi agent-investor yang direkrut
- `referrals` — catatan penggunaan referral code
- `settings` — konfigurasi platform (eligible countries, dll)
- `domains` — mapping domain ke tenant

### Tenant Tables (dalam central DB, diakses via subdomain context)
- `projects` — proyek investasi
- `investments` — record investasi dengan snapshot kurs permanen
- `commissions` — komisi referral dan agent
- `topup_requests` — request top up wallet
- `agent_commission_rates` — rate komisi per tier (bisa berbeda per tenant)

---

## Keputusan Arsitektur

Lihat file [`DECISIONS.md`](./DECISIONS.md) untuk penjelasan lengkap setiap keputusan teknis beserta alasannya.

---

## Lisensi

Confidential — dibuat untuk keperluan technical assessment.

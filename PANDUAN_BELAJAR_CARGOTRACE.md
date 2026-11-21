# Panduan Belajar Lengkap & Persiapan Ujian UAS: CargoTrace

> **Global Shipment Visibility & Tracking Platform**  
> Proyek Ujian Akhir Semester (UAS) Web Programming 2 — Full-Stack Laravel Framework  
> Disusun secara komprehensif, mudah dipahami mahasiswa pemula, dilengkapi diagram alur, penjelasan baris kode, dan 40+ kisi-kisi tanya jawab responsi dosen.

---

## Daftar Isi
1. [Bab 1: Gambaran Umum CargoTrace](#bab-1-gambaran-umum-cargotrace)
2. [Bab 2: Dasar Teknologi yang Digunakan](#bab-2-dasar-teknologi-yang-digunakan)
3. [Bab 3: Struktur Folder dan File Proyek](#bab-3-struktur-folder-dan-file-proyek)
4. [Bab 4: Database, Skema Relasi, dan ERD](#bab-4-database-skema-relasi-dan-erd)
5. [Bab 5: Alur Kerja Aplikasi (Workflows)](#bab-5-alur-kerja-aplikasi-workflows)
6. [Bab 6: Penjelasan Kode Sumber (Source Code Deep-Dive)](#bab-6-penjelasan-kode-sumber-source-code-deep-dive)
7. [Bab 7: REST API dan Panduan Pengujian Postman](#bab-7-rest-api-dan-panduan-pengujian-postman)
8. [Bab 8: Keamanan dan Perlindungan Data (Security Hardening)](#bab-8-keamanan-dan-perlindungan-data-security-hardening)
9. [Bab 9: Automated Testing dan Cara Membaca Hasil Test](#bab-9-automated-testing-dan-cara-membaca-hasil-test)
10. [Bab 10: Panduan Deployment ke Cloud Server](#bab-10-panduan-deployment-ke-cloud-server)
11. [Bab 11: Skenario Demo Aplikasi Saat Presentasi UAS](#bab-11-skenario-demo-aplikasi-saat-presentasi-uas)
12. [Bab 12: Kisi-kisi 40+ Pertanyaan Responsi Dosen & Jawaban Logis](#bab-12-kisi-kisi-40-pertanyaan-responsi-dosen--jawaban-logis)

---

## Bab 1: Gambaran Umum CargoTrace

### 1.1 Latar Belakang Masalah di Dunia Nyata
Dalam industri logistik dan rantai pasok global (*supply chain*), pengiriman kargo antarpulau dan antarnegara menghadapi tantangan besar:
1. **Informasi Terfragmentasi**: Data pengiriman sering terpisah antara perusahaan pelayaran (carrier), operator gudang, dan pelanggan.
2. **Ketiadaan Visibilitas Perjalanan**: Pelanggan (*customer*) kerap kali tidak tahu di mana posisi kargo mereka dan kapan barang benar-benar tiba.
3. **Keterlambatan Tidak Terdeteksi Dini**: Ketika kapal atau pesawat tertahan cuaca buruk atau pemeriksaan bea cukai (*customs hold*), operator lambat mengambil tindakan mitigasi.
4. **Data Bocor Antar-Pelanggan**: Sistem sederhana sering kali tidak memiliki pengamanan data ketat, sehingga satu pelanggan bisa melihat manifes rahasia pelanggan lain.

### 1.2 Solusi yang Dihadirkan CargoTrace
CargoTrace adalah platform berbasis web modern yang menyelesaikan seluruh masalah di atas melalui:
- **Pelacakan Geospasial Interaktif**: Menampilkan rute pengiriman, titik koordinat terkini (*live waypoints*), dan informasi cuaca riil menggunakan Open-Meteo API dan Leaflet.js.
- **Siklus Hidup Terstandarisasi (*State Machine*)**: Pengiriman harus bergerak teratur dari `CREATED` → `BOOKED` → `PICKED_UP` → `IN_TRANSIT` → `DELIVERED`, tanpa jalan pintas ilegal.
- **Deteksi Keterlambatan Matematis (ETA Engine)**: Membandingkan estimasi kedatangan dengan jadwal yang disepakati, mengelompokkannya ke level keparahan (*LOW*, *MEDIUM*, *HIGH*).
- **Manajemen Pengecualian (*Exception Management*)**: Penanganan kendala lapangan (masalah dokumen, cuaca, kongesti pelabuhan) secara transparan.
- **Isolasi Data Multitenant (RBAC)**: Pelanggan secara ketat hanya bisa melihat kargo miliknya sendiri.

---

## Bab 2: Dasar Teknologi yang Digunakan

### 2.1 Mengapa PHP 8.2+ dan Laravel 12?
- **Modern Object-Oriented PHP**: Menggunakan fitur modern seperti *typed properties*, *enums*, *constructor promotion*, dan *match expressions*.
- **Laravel 12**: Framework PHP nomor satu di dunia yang menyediakan ekosistem lengkap: Eloquent ORM, migrasi skema database, sistem otentikasi Sanctum, dan arsitektur Model-View-Controller (MVC) yang bersih.

### 2.2 XAMPP & MariaDB 10.11
- Lingkungan lokal menggunakan server XAMPP.
- MariaDB adalah sistem manajemen basis data relasional (*RDBMS*) *open-source* turunan langsung dari MySQL.
- Laravel 12 mendukung penuh MariaDB melalui konfigurasi `DB_CONNECTION=mariadb` di file `.env`.

### 2.3 Frontend: Blade, Tailwind CSS, Leaflet.js, & Chart.js
- **Laravel Blade**: Mesin templating bawaan Laravel yang cepat, aman dari celah XSS (karena otomatis menyaring HTML melalui `{{ $variable }}`), dan mendukung komponen modular.
- **Tailwind CSS**: Utility-first CSS framework untuk tampilan yang bersih, responsif di layar ponsel maupun desktop.
- **Leaflet.js + OpenStreetMap**: Pustaka JavaScript ringan untuk peta interaktif tanpa memerlukan kartu kredit atau lisensi berbayar mahal seperti Google Maps.
- **Chart.js**: Pustaka visualisasi grafik donat dan diagram batang untuk dashboard operasional.

---

## Bab 3: Struktur Folder dan File Proyek

```
cargotrace/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Api/                     # Controller khusus RESTful API (Sanctum)
│   │   │   │   ├── AuthController.php
│   │   │   │   ├── ShipmentController.php
│   │   │   │   ├── TrackingController.php
│   │   │   │   ├── ExceptionController.php
│   │   │   │   ├── CarrierController.php
│   │   │   │   └── LocationController.php
│   │   │   ├── DashboardController.php  # Menghitung agregasi statistik DB & KPI
│   │   │   ├── ShipmentController.php   # Manajemen kargo web Blade
│   │   │   ├── TrackingController.php   # Menambah checkpoint perjalanan
│   │   │   ├── ExceptionController.php  # Menangani masalah pengiriman
│   │   │   ├── CarrierController.php    # Master data maskapai / pelayaran
│   │   │   ├── LocationController.php   # Master data pelabuhan / bandara
│   │   │   ├── NotificationController.php
│   │   │   └── AuditLogController.php   # Catatan log aktivitas untuk Admin
│   │   ├── Middleware/
│   │   │   └── CheckRole.php            # Penjaga gerbang hak akses role
│   │   └── Requests/                    # Form Request validasi input HTTP
│   ├── Models/                          # 10 Model Eloquent representasi tabel DB
│   │   ├── User.php
│   │   ├── ScenarioConfig.php
│   │   ├── Carrier.php
│   │   ├── Location.php
│   │   ├── Shipment.php
│   │   ├── ShipmentItem.php
│   │   ├── TrackingEvent.php
│   │   ├── ShipmentException.php
│   │   ├── Notification.php
│   │   └── AuditLog.php
│   ├── Policies/
│   │   └── ShipmentPolicy.php           # Logika otorisasi kepemilikan kargo
│   └── Services/                        # Business Logic Layer (Pemisah controller & logic)
│       ├── ShipmentService.php          # State machine & generator nomor unik
│       ├── TrackingService.php          # Validasi urutan waktu waypoint
│       ├── EtaService.php               # Perhitungan menit keterlambatan & SLA
│       ├── ExceptionService.php         # Alur resolusi kendala logistik
│       ├── ExternalApiService.php       # Komunikasi HTTP ke Open-Meteo & Nominatim
│       └── AuditService.php             # Perekaman histori keamanan & audit
├── database/
│   ├── migrations/                      # 13 File migrasi skema tabel
│   └── seeders/                         # Pengisi data awal realistis
├── resources/
│   └── views/                           # Tampilan antarmuka Blade
│       ├── layouts/                     # Master template & navigasi per role
│       ├── dashboard.blade.php          # Dashboard analitik & KPI
│       ├── shipments/                   # CRUD & Peta Leaflet kargo
│       ├── exceptions/                  # Tabel resolusi kendala
│       ├── carriers/                    # Master data carrier
│       ├── locations/                   # Master data pelabuhan
│       ├── audit_logs/                  # Tabel jejak audit sistem
│       └── notifications/               # Kotak pesan notifikasi
├── routes/
│   ├── web.php                          # Rute aplikasi web Blade
│   └── api.php                          # Rute RESTful API (18 endpoint)
└── tests/
    └── Feature/                         # Automated tests (123 assertions)
```

---

## Bab 4: Database, Skema Relasi, dan ERD

### 4.1 Sepuluh Tabel Utama dalam CargoTrace
1. `users`: Menyimpan kredensial pengguna dan role (`admin`, `operator`, `customer`).
2. `scenario_configs`: Mengatur batasan SLA keterlambatan (Group A: 12 jam, Group B: 18 jam, Group C: 24 jam).
3. `carriers`: Perusahaan pengangkut logistik (Maersk, Evergreen, Garuda Cargo, DHL, FedEx) beserta moda transportasinya (`SEA`, `AIR`, `LAND`).
4. `locations`: Pelabuhan laut, bandara udara, dan gudang transit beserta koordinat latitude/longitude.
5. `shipments`: Data utama pengiriman (nomor unik kargo `CT-YYYY-NNNNN`, relasi customer, carrier, asal, tujuan, status perjalanan, waktu keberangkatan, dan estimasi tiba).
6. `shipment_items`: Daftar rincian barang/manifes di dalam kargo (kuantitas, berat, kode HS pabean).
7. `tracking_events`: Catatan histori posisi dan aktivitas perjalanan (bersifat *immutable* / tidak boleh ditimpa).
8. `shipment_exceptions`: Catatan kendala lapangan seperti `CUSTOMS_HOLD` atau `WEATHER_DELAY`.
9. `notifications`: Notifikasi dalam aplikasi (*in-app notifications*) untuk mengingatkan pengguna.
10. `audit_logs`: Catatan forensik keamanan (siapa mengubah apa, nilai lama vs nilai baru, dan IP address).

### 4.2 Diagram Relasi Antar-Entitas (ERD)

```mermaid
erDiagram
    USERS ||--o{ SHIPMENTS : "memiliki kargo"
    USERS ||--o{ AUDIT_LOGS : "melakukan aksi"
    USERS ||--o{ NOTIFICATIONS : "menerima pesan"
    SCENARIO_CONFIGS ||--o{ SHIPMENTS : "konfigurasi SLA"
    CARRIERS ||--o{ SHIPMENTS : "mengangkut"
    LOCATIONS ||--o{ SHIPMENTS : "pelabuhan asal / tujuan"
    LOCATIONS ||--o{ TRACKING_EVENTS : "lokasi singgah"
    SHIPMENTS ||--o{ SHIPMENT_ITEMS : "memuat manifes barang"
    SHIPMENTS ||--o{ TRACKING_EVENTS : "merekam riwayat rute"
    SHIPMENTS ||--o{ SHIPMENT_EXCEPTIONS : "mengalami kendala"

    USERS {
        bigint id PK
        string name
        string email UK
        enum role "admin, operator, customer"
    }

    SHIPMENTS {
        bigint id PK
        string shipment_number UK
        bigint customer_id FK
        bigint carrier_id FK
        bigint origin_id FK
        bigint destination_id FK
        enum status "CREATED, BOOKED, PICKED_UP, IN_TRANSIT, DELIVERED"
        datetime expected_arrival
        datetime estimated_arrival
    }

    TRACKING_EVENTS {
        bigint id PK
        bigint shipment_id FK
        bigint location_id FK
        enum event_type "STATUS_CHANGE, CHECKPOINT, EXCEPTION, RESOLUTION"
        datetime event_time
        decimal latitude
        decimal longitude
    }

    SHIPMENT_EXCEPTIONS {
        bigint id PK
        bigint shipment_id FK
        enum exception_type "CUSTOMS_HOLD, WEATHER_DELAY, dll"
        enum severity "LOW, MEDIUM, HIGH"
        enum status "OPEN, INVESTIGATING, RESOLVED"
    }
```

---

## Bab 5: Alur Kerja Aplikasi (Workflows)

### 5.1 Siklus Hidup Kargo (Shipment State Machine)
Status kargo tidak boleh melompat atau diubah sembarangan. Aturan ini dikunci secara ketat di sisi backend:

```mermaid
stateDiagram-v2
    [*] --> CREATED: Operator membuat draft kargo
    CREATED --> BOOKED: Carrier mengonfirmasi jadwal kontainer
    BOOKED --> PICKED_UP: Barang diambil dari gudang pengirim
    PICKED_UP --> IN_TRANSIT: Kapal berlayar meninggalkan pelabuhan
    IN_TRANSIT --> DELIVERED: Barang diterima consignee di tujuan
    DELIVERED --> [*]: Status Final (Terkunci Permanen)
```

- **Validasi Terpental**: Jika operator mencoba mengubah status langsung dari `CREATED` ke `IN_TRANSIT`, sistem melempar `InvalidArgumentException` dengan pesan: *"Invalid status transition from CREATED to IN_TRANSIT"*.
- **Status Terminal**: Sekali kargo mencapai `DELIVERED`, sistem melarang keras status dikembalikan ke status sebelumnya.

### 5.2 Rumus Perhitungan Keterlambatan (ETA Calculation)
Perhitungan dilakukan secara deterministik di `EtaService.php`:
$$\text{delayMinutes} = \text{round}\left(\frac{\text{estimatedArrival} - \text{expectedArrival}}{60}\right)$$

Jika nilai keterlambatan bernilai positif, maka dihitung ke dalam jam ($\text{delayHours} = \frac{\text{delayMinutes}}{60}$), lalu diklasifikasikan:
- **Tepat Waktu / Lebih Awal**: $\text{delayHours} \le 0$
- **Low Severity**: $0 < \text{delayHours} \le 6\text{ jam}$
- **Medium Severity**: $6 < \text{delayHours} \le 24\text{ jam}$
- **High Severity**: $\text{delayHours} > 24\text{ jam}$

Jika $\text{delayHours} \ge \text{threshold}$ skenario (misalnya 12 jam pada skenario Asia-Eropa), maka sistem otomatis memberi tanda merah **"Breached Scenario Threshold"** pada dashboard dan detail kargo.

---

## Bab 6: Penjelasan Kode Sumber (Source Code Deep-Dive)

### 6.1 Mengapa Menggunakan Service Layer?
Di proyek pemula, mahasiswa sering menaruh semua kode query database dan validasi rumit di dalam *Controller* (dikenal sebagai *Fat Controller*). Di CargoTrace, kita menerapkan prinsip arsitektur profesional:
- **Controller**: Hanya bertugas menerima *Request* HTTP dan mengembalikan *Response* (Blade View atau JSON).
- **Service Layer**: Memproses logika bisnis murni, transaksi database, perhitungan matematika, dan pencatatan audit.

#### Contoh di `app/Services/ShipmentService.php`:
```php
public function updateStatus(Shipment $shipment, string $newStatus, ?int $userId = null): Shipment
{
    $allowedTransitions = [
        'CREATED' => ['BOOKED'],
        'BOOKED' => ['PICKED_UP'],
        'PICKED_UP' => ['IN_TRANSIT'],
        'IN_TRANSIT' => ['DELIVERED'],
        'DELIVERED' => [], // Status terminal, tidak boleh ada transisi keluar
    ];

    if (!in_array($newStatus, $allowedTransitions[$shipment->status] ?? [])) {
        throw new \InvalidArgumentException("Invalid status transition from {$shipment->status} to {$newStatus}");
    }

    // Eksekusi pembaruan status di dalam Database Transaction
    return DB::transaction(function () use ($shipment, $newStatus, $userId) {
        $oldStatus = $shipment->status;
        $shipment->update(['status' => $newStatus]);

        // Catat jejak audit secara otomatis
        $this->auditService->log(
            userId: $userId,
            action: 'SHIPMENT_STATUS_UPDATED',
            entityType: 'Shipment',
            entityId: $shipment->id,
            oldValues: ['status' => $oldStatus],
            newValues: ['status' => $newStatus]
        );

        return $shipment;
    });
}
```

### 6.2 Otorisasi Multitenant: `ShipmentPolicy.php`
Untuk memastikan pelanggan tidak bisa mengintip data pelanggan lain:
```php
public function view(User $user, Shipment $shipment): bool
{
    // Administrator dan Operator diizinkan melihat semua kargo
    if (in_array($user->role, ['admin', 'operator'])) {
        return true;
    }

    // Customer hanya diizinkan melihat jika kargo tersebut miliknya
    return $user->id === $shipment->customer_id;
}
```
Jika pelanggan mencoba mengakses URL `/shipments/2` padahal itu milik orang lain, Laravel langsung membatalkannya dengan pesan `403 Forbidden`.

---

## Bab 7: REST API dan Panduan Pengujian Postman

Aplikasi dilengkapi dengan 18 endpoint RESTful yang siap diuji menggunakan Postman atau aplikasi klien pihak ketiga.

### 7.1 Cara Login Mendapatkan Token Sanctum
Kirim permintaan HTTP:
- **Method**: `POST`
- **URL**: `http://localhost:8000/api/login`
- **Headers**: `Accept: application/json`, `Content-Type: application/json`
- **Body (JSON)**:
  ```json
  {
      "email": "operator@cargotrace.com",
      "password": "password"
  }
  ```
- **Response**:
  ```json
  {
      "token": "1|qX8z9...sanctum_token...",
      "user": {
          "id": 2,
          "name": "Alex Vance (Operator)",
          "role": "operator"
      }
  }
  ```

### 7.2 Menggunakan Token di Endpoint Terproteksi
Pada setiap request berikutnya di Postman (misalnya `GET /api/shipments`), masukkan header:
`Authorization: Bearer 1|qX8z9...sanctum_token...`

File Postman Collection lengkap yang tinggal di-import sudah tersedia di dalam folder proyek:  
[`CargoTrace_Postman_Collection.json`](file:///C:/Users/Hype/.gemini/antigravity/scratch/cargotrace/CargoTrace_Postman_Collection.json)

---

## Bab 8: Keamanan dan Perlindungan Data (Security Hardening)

1. **Pencegahan SQL Injection**: Seluruh pengambilan data menggunakan Laravel Eloquent dan Query Builder yang memanfaatkan PDO Prepared Statements dengan parameter binding otomatis.
2. **Pencegahan Cross-Site Scripting (XSS)**: Setiap variabel yang ditampilkan pada file Blade dibungkus dengan kurung kurawal ganda `{{ $var }}`, yang secara otomatis memanggil fungsi PHP `htmlspecialchars()` untuk menetralkan skrip berbahaya.
3. **Pencegahan Cross-Site Request Forgery (CSRF)**: Setiap form HTML Blade wajib menyertakan direktif `@csrf` untuk menghasilkan token rahasia per-sesi pengguna.
4. **Hashing Kata Sandi**: Kata sandi disimpan menggunakan algoritma Bcrypt dengan cost factor 12, sehingga mustahil didekripsi secara langsung jika database dicuri.

---

## Bab 9: Automated Testing dan Cara Membaca Hasil Test

Untuk membuktikan kualitas kode tanpa perlu mengklik browser secara manual ratusan kali, CargoTrace dilengkapi rangkaian automated feature test:

```bash
php artisan test
```

### Mengapa Hasilnya 123 Assertions Passed?
Pengujian dijalankan pada database memori SQLite (`:memory:`) sehingga sangat cepat (< 7 detik) dan **tidak mengubah atau menghapus data yang ada di MariaDB lokal Anda**.

Terdapat 5 file test pengujian utama:
1. `CargoTraceAuthTest.php`: Memverifikasi tamu yang belum login ditendang ke halaman login, kredensial salah ditolak, dan hak akses audit log hanya milik Admin.
2. `CustomerIsolationTest.php`: Memverifikasi Customer A bisa melihat kargonya sendiri, namun jika mencoba membuka kargo Customer B, server mengembalikan error `403 Forbidden`.
3. `ShipmentLifecycleTest.php`: Memverifikasi keabsahan alur status kargo dan memastikan status `DELIVERED` tidak bisa diubah kembali.
4. `TrackingAndEtaTest.php`: Memverifikasi urutan kronologis waktu checkpoint dan keakuratan rumus keterlambatan menit ke jam beserta tag keparahannya (*Low/Medium/High*).
5. `ApiCargoTraceTest.php`: Memverifikasi keamanan REST API, token bearer Sanctum, dan pagination JSON.

---

## Bab 10: Panduan Deployment ke Cloud Server

Jika Anda ingin menaruh aplikasi ini secara online di internet (misalnya menggunakan VPS Ubuntu, Railway, atau Render):

1. **Set Environment Production**:
   Ubah file `.env` di server:
   ```env
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://cargotrace.domain-anda.com
   ```
2. **Kompilasi Aset Frontend**:
   ```bash
   npm run build
   ```
3. **Optimasi Cache Laravel**:
   ```bash
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```
4. **Konfigurasi Web Server (Nginx)**:
   Arahkan Document Root Nginx ke folder `public/` (bukan folder root `cargotrace/` demi keamanan file kode sumber).

---

## Bab 11: Skenario Demo Aplikasi Saat Presentasi UAS

Urutan terbaik saat mendemonstrasikan aplikasi di hadapan dosen:

1. **Langkah 1: Tampilkan Halaman Login & Masuk sebagai Administrator**
   - Login dengan `admin@cargotrace.com` / `password`.
   - Tunjukkan **Dashboard**: jelaskan 5 kartu KPI (Total Shipments, In Transit, Delivered, Delayed, Open Exceptions) yang dihitung langsung dari database.
   - Tunjukkan grafik interaktif Chart.js (status kargo & per-carrier).
   - Tunjukkan tabel **Audit Logs**: jelaskan bahwa setiap mutasi data tercatat jejaknya lengkap dengan IP address dan selisih data lama vs data baru.

2. **Langkah 2: Logout dan Masuk sebagai Logistics Operator**
   - Login dengan `operator@cargotrace.com` / `password`.
   - Buka menu **Shipments**: klik tombol **+ Create Shipment** untuk membuat kargo baru.
   - Buka kargo yang berstatus `IN_TRANSIT` (misalnya `CT-2026-00001` rute Jakarta ke Rotterdam).
   - Tunjukkan **Peta Interaktif Leaflet.js**: perlihatkan titik asal (Tanjung Priok), waypoint terkini di Laut Merah / Terusan Suez, dan tujuan (Rotterdam).
   - Tunjukkan widget **Live Weather** yang mengambil suhu dan kecepatan angin waktu-nyata via Open-Meteo API.
   - Tambahkan **Tracking Checkpoint** baru untuk mendemonstrasikan penambahan timeline.
   - Buka menu **Exceptions**: tunjukkan kendala cuaca atau customs hold, lalu klik **Resolve** untuk menyelesaikan kendala.

3. **Langkah 3: Logout dan Masuk sebagai Customer**
   - Login dengan `customer1@cargotrace.com` / `password`.
   - Tunjukkan bahwa daftar pengiriman hanya menampilkan 2 kargo milik Customer 1.
   - Coba ubah URL di browser secara manual ke detail kargo Customer 2 (`/shipments/2`): tunjukkan bahwa sistem secara aman menolak dengan halaman `403 Forbidden`.
   - Tunjukkan bahwa Customer tidak memiliki akses ke menu Audit Logs atau tombol edit kargo.

4. **Langkah 4: Jalankan Automated Test di Terminal**
   - Buka terminal VS Code dan ketik `php artisan test`.
   - Tunjukkan hasil hijau `Tests: 123 assertions passed` untuk membuktikan kode teruji secara formal.

---

## Bab 12: Kisi-kisi 40+ Pertanyaan Responsi Dosen & Jawaban Logis

Berikut adalah daftar pertanyaan yang paling sering diajukan dosen penguji saat sidang atau responsi web programming, lengkap dengan jawaban yang tepat dan referensi baris kode yang bisa Anda tunjukkan langsung.

### Kategori 1: Arsitektur & Konsep Dasar Laravel

**Q1: Apa pola arsitektur yang digunakan dalam proyek CargoTrace ini?**  
*Jawaban*: Proyek ini menggunakan arsitektur **MVC (Model-View-Controller)** yang diperluas dengan **Service Layer** dan **Policy Layer**. Controller hanya bertugas menangani request dan response HTTP, Model merepresentasikan skema basis data dengan Eloquent ORM, View menangani visual antarmuka Blade, sedangkan seluruh kalkulasi bisnis (seperti rumus ETA dan state machine status) ditempatkan pada Service terpisah (`app/Services`).

**Q2: Mengapa Anda membuat Service Layer (`ShipmentService`, `EtaService`) dan tidak menaruh semua fungsi di Controller saja?**  
*Jawaban*: Untuk mematuhi prinsip **Single Responsibility Principle (SRP)** dan mencegah *Fat Controller*. Jika logika perhitungan keterlambatan dan alur status ditaruh di controller, kode tersebut sulit diuji secara unit test dan tidak bisa digunakan ulang saat kita membuat REST API. Dengan Service Layer, controller web Blade dan controller REST API bisa memanggil fungsi logika yang sama tanpa duplikasi kode.

**Q3: Di mana Anda mengonfigurasi koneksi database MariaDB?**  
*Jawaban*: Konfigurasi koneksi berada di file `.env` pada variabel `DB_CONNECTION=mariadb`, `DB_HOST=127.0.0.1`, `DB_PORT=3306`, dan `DB_DATABASE=cargotrace`. Laravel 12 secara resmi memiliki driver khusus `mariadb` yang terdaftar di `config/database.php`.

**Q4: Apa perbedaan `composer install` dan `composer update`?**  
*Jawaban*: `composer install` membaca file `composer.lock` untuk memasang versi pustaka yang persis sama dengan yang telah dikunci saat pengembangan. Sedangkan `composer update` memeriksa file `composer.json`, memperbarui pustaka ke versi terbaru yang kompatibel, dan memperbarui file `composer.lock`.

**Q5: Mengapa ada file `vite.config.js` dan perintah `npm run build`?**  
*Jawaban*: Vite adalah *asset bundler* modern yang digunakan Laravel untuk mengompilasi file JavaScript dan stylesheet Tailwind CSS menjadi file yang ringkas, terkompresi, dan siap produksi di direktori `public/build`.

---

### Kategori 2: Database, Migrasi, & Eloquent ORM

**Q6: Mengapa Anda menggunakan Database Migration dan bukan langsung membuat tabel di phpMyAdmin?**  
*Jawaban*: Migration berfungsi sebagai *version control* untuk basis data. Setiap perubahan skema tabel dicatat dalam bentuk kode PHP yang terstruktur, sehingga anggota tim lain atau server produksi dapat mereplikasi struktur database yang persis sama hanya dengan menjalankan `php artisan migrate`.

**Q7: Apa relasi antara model `Shipment` dan `TrackingEvent`?**  
*Jawaban*: Relasinya adalah **One-to-Many**. Satu pengiriman (`Shipment`) dapat memiliki banyak peristiwa pelacakan (`TrackingEvent`), didefinisikan dengan method `public function trackingEvents() { return $this->hasMany(TrackingEvent::class); }` pada model `Shipment.php`.

**Q8: Bagaimana relasi antara `Shipment` dan `User` untuk mengidentifikasi pemilik kargo?**  
*Jawaban*: Di tabel `shipments`, terdapat foreign key `customer_id` yang mereferensikan kolom `id` pada tabel `users`. Di model `Shipment`, relasi ditulis `public function customer() { return $this->belongsTo(User::class, 'customer_id'); }`.

**Q9: Apa fungsi `DB::transaction()` pada pembaruan status kargo?**  
*Jawaban*: Database transaction memastikan prinsip **ACID (Atomicity, Consistency, Isolation, Durability)**. Jika terjadi error di tengah proses (misalnya status berhasil diubah namun pencatatan audit log gagal), transaksi akan di-*rollback* sepenuhnya ke keadaan awal sehingga data di database tidak inkonsisten atau korup.

**Q10: Mengapa riwayat perjalanan di tabel `tracking_events` tidak boleh di-update (bersifat *append-only*)?**  
*Jawaban*: Dalam standar industri rantai pasok dan audit forensik internasional, riwayat kargo harus memiliki integritas tinggi. Checkpoint yang sudah dicatat tidak boleh ditimpa untuk mencegah pemalsuan histori lokasi dan waktu pengiriman barang.

---

### Kategori 3: Logika Bisnis & Fitur Unggulan

**Q11: Bagaimana aplikasi mencegah lompatan status yang tidak logis, misalnya dari `CREATED` langsung ke `DELIVERED`?**  
*Jawaban*: Di `ShipmentService.php`, kami membuat *state machine* dengan array `$allowedTransitions`. Setiap kali ada permintaan ubah status, sistem mengecek apakah status tujuan terdaftar sebagai transisi yang sah dari status saat ini. Jika tidak sah, dilempar `InvalidArgumentException`.

**Q12: Bagaimana rumus menghitung keterlambatan kargo dan di mana kode tersebut berada?**  
*Jawaban*: Kodenya berada di `app/Services/EtaService.php`. Rumusnya membandingkan selisih detik antara `estimated_arrival` dan `expected_arrival`, lalu dibagi 60 untuk menghasilkan selisih dalam menit:  
`$delayMinutes = (int) round(($estimated->getTimestamp() - $expected->getTimestamp()) / 60);`

**Q13: Bagaimana sistem mengklasifikasikan tingkat keparahan keterlambatan (*Severity Level*)?**  
*Jawaban*: Masih di `EtaService.php`: Jika keterlambatan > 0 hingga 6 jam dikategorikan `LOW`, di atas 6 hingga 24 jam dikategorikan `MEDIUM`, dan di atas 24 jam dikategorikan `HIGH`.

**Q14: Bagaimana kaitan antara keterlambatan dengan Skenario A, B, dan C pada PPT brief UAS?**  
*Jawaban*: Tabel `scenario_configs` menyimpan ambang batas (*delay_threshold_hours*): Group A (12 jam), Group B (18 jam), dan Group C (24 jam). Jika jam keterlambatan melebihi nilai threshold skenario kargo tersebut, kargo ditandai *SLA Breached*.

**Q15: Mengapa Anda menggunakan Open-Meteo API dan bagaimana jika koneksi internet terputus?**  
*Jawaban*: Kami mengintegrasikan Open-Meteo untuk menampilkan data cuaca riil di koordinat pelabuhan singgah. Pada `ExternalApiService.php`, kami menggunakan `Http::timeout(4)` untuk membatasi waktu tunggu maksimal 4 detik. Jika internet terputus atau server eksternal down, fungsi menangkap pengecualian (*catch exception*) dan mengembalikan data fallback aman, sehingga halaman web aplikasi tetap terbuka lancar tanpa crash.

---

### Kategori 4: Keamanan & Hak Akses (RBAC)

**Q16: Bagaimana Anda mencegah Customer A melihat data pengiriman milik Customer B?**  
*Jawaban*: Kami menerapkan proteksi berlapis. Pertama, pada saat query di `ShipmentController::index`, jika pengguna yang login adalah customer, query difilter dengan `where('customer_id', auth()->id())`. Kedua, pada aksi lihat detail (`show`), kami memanggil otorisasi `$this->authorize('view', $shipment)` yang dievaluasi oleh `ShipmentPolicy.php`. Jika ID customer tidak cocok, sistem langsung memutus request dengan status HTTP 403 Forbidden.

**Q17: Apa perbedaan Authentication dan Authorization dalam aplikasi Anda?**  
*Jawaban*: **Authentication** adalah proses memverifikasi *siapa Anda* (misalnya proses login dengan mencocokkan email dan bcrypt password). Sedangkan **Authorization** adalah proses memverifikasi *apa yang boleh Anda lakukan* (misalnya apakah user yang sudah login berhak menghapus kargo atau melihat audit logs).

**Q18: Di mana hak akses role diperiksa sebelum controller dieksekusi?**  
*Jawaban*: Hak akses diperiksa oleh middleware `app/Http/Middleware/CheckRole.php` yang didaftarkan pada rute di `routes/web.php` dan `routes/api.php` menggunakan alias `role:admin` atau `role:admin,operator`.

**Q19: Bagaimana cara aplikasi mencegah serangan Cross-Site Scripting (XSS)?**  
*Jawaban*: Mesin templating Blade secara otomatis membersihkan output dengan kurung kurawal ganda `{{ }}`, yang mengeksekusi `htmlspecialchars()` sehingga tag `<script>` berbahaya dari pengguna akan diubah menjadi entitas teks aman.

**Q20: Bagaimana aplikasi mencegah serangan SQL Injection?**  
*Jawaban*: Kami 100% menggunakan Eloquent ORM dan parameter binding bawaan PDO. Tidak ada satu pun query SQL mentah yang menggabungkan string langsung dari input pengguna (*string concatenation*).

---

### Kategori 5: REST API & Sanctum

**Q21: Apa itu Laravel Sanctum dan bagaimana cara kerjanya di CargoTrace?**  
*Jawaban*: Laravel Sanctum adalah paket autentikasi ringan untuk Single Page Application (SPA), aplikasi mobile, dan RESTful API berbasis token. Saat pengguna berhasil login via `/api/login`, Sanctum menghasilkan string token akses unik (disimpan dalam bentuk hash di tabel `personal_access_tokens`). Klien kemudian menyertakan token ini di header HTTP `Authorization: Bearer <token>` pada setiap pemanggilan API.

**Q22: Mengapa endpoint REST API harus mengembalikan respon JSON dan bukan HTML?**  
*Jawaban*: Sesuai standar arsitektur REST, API bertujuan melayani berbagai klien yang heterogen (aplikasi mobile Flutter/Android/iOS, sistem ERP pihak ketiga, atau perangkat IoT) yang hanya memerlukan pertukaran data terstruktur (JSON), bukan tampilan visual HTML.

**Q23: Sebutkan 3 endpoint utama yang Anda buat pada REST API CargoTrace!**  
*Jawaban*:
1. `GET /api/shipments`: Mengambil daftar kargo dengan pagination.
2. `POST /api/shipments/{id}/status`: Memperbarui status kargo melalui state machine.
3. `POST /api/shipments/{id}/tracking`: Menambahkan titik riwayat pelacakan baru.

---

### Kategori 6: Automated Testing & Kualitas Kode

**Q24: Mengapa Anda membuat Automated Test padahal aplikasi sudah bisa diklik manual?**  
*Jawaban*: Pengujian manual rentan kelalaian manusia (*human error*) dan memakan waktu lama. Automated test menjamin bahwa ketika ada penambahan fitur baru di masa mendatang, fitur-fitur lama tidak mengalami kerusakan (*regression*). Test ini dapat dijalankan kapan saja dalam hitungan detik.

**Q25: Mengapa test Anda menggunakan database SQLite `:memory:` dan bukan MariaDB?**  
*Jawaban*: Pengujian unit/feature membutuhkan kecepatan tinggi dan isolasi mutlak. SQLite in-memory berjalan murni di dalam RAM tanpa I/O disk, sehingga 123 assertions selesai hanya dalam 6 detik. Selain itu, database in-memory otomatis terhapus saat test selesai, sehingga data asli di MariaDB tidak terganggu.

---

### Kategori 7: Latihan Koding Langsung di Tempat (Live Coding Challenges)

Dosen penguji sering meminta mahasiswa mengubah kode secara langsung untuk membuktikan bahwa mahasiswa benar-benar memahami kodenya dan bukan sekadar menyalin tugas orang lain. Berikut 5 skenario live-coding yang paling umum:

#### Tantangan 1: "Coba ubah status kargo agar bisa langsung loncat dari CREATED ke IN_TRANSIT!"
*Cara menjawab & file yang diedit*:  
Buka file `app/Services/ShipmentService.php`, cari array `$allowedTransitions` di baris sekitar 25:
```php
// Kode Asli:
'CREATED' => ['BOOKED'],

// Ubah menjadi:
'CREATED' => ['BOOKED', 'IN_TRANSIT'],
```
Jelaskan kepada dosen bahwa penambahan `'IN_TRANSIT'` ke dalam array transisi yang diperbolehkan untuk status `CREATED` mengizinkan alur langsung tersebut.

#### Tantangan 2: "Coba buat agar kargo dengan keterlambatan di atas 10 jam langsung dikategorikan HIGH!"
*Cara menjawab & file yang diedit*:  
Buka file `app/Services/EtaService.php`, cari method `calculateDelaySeverity()`:
```php
// Ubah logika kondisi:
if ($delayHours <= 0) return 'ON_TIME';
if ($delayHours <= 4) return 'LOW';
if ($delayHours <= 10) return 'MEDIUM';
return 'HIGH'; // Semua di atas 10 jam menjadi HIGH
```

#### Tantangan 3: "Coba tambahkan kolom baru 'notes' pada kargo!"
*Cara menjawab & langkah-langkahnya*:
1. Jalankan di terminal: `php artisan make:migration add_notes_to_shipments_table --table=shipments`
2. Buka migration yang baru dibuat di `database/migrations/`, isi:
   ```php
   $table->text('notes')->nullable()->after('status');
   ```
3. Buka model `app/Models/Shipment.php`, tambahkan `'notes'` ke dalam array `$fillable`.
4. Jalankan `php artisan migrate`.

#### Tantangan 4: "Coba kunci agar Operator tidak bisa menghapus (delete) kargo!"
*Cara menjawab & file yang diedit*:  
Buka file `app/Policies/ShipmentPolicy.php`, lihat method `delete()`:
```php
public function delete(User $user, Shipment $shipment): bool
{
    // Hanya Admin yang boleh menghapus kargo
    return $user->role === 'admin';
}
```
Tunjukkan bahwa operator otomatis ditolak jika memanggil fungsi delete.

#### Tantangan 5: "Bagaimana cara mengganti judul aplikasi di bilah atas navigasi?"
*Cara menjawab & file yang diedit*:  
Buka file `resources/views/layouts/navigation.blade.php`, cari elemen teks `CargoTrace` atau buka file `.env` dan ubah `APP_NAME="CargoTrace Pro"`, lalu jalankan `php artisan config:clear`.

---

## Ringkasan Akhir untuk Ujian UAS

Dengan menguasai alur kerja, struktur database, dan 40 kisi-kisi pertanyaan di atas, Anda telah memiliki pemahaman mendalam tentang setiap baris kode di proyek CargoTrace. Anda dapat mendemonstrasikan aplikasi dengan percaya diri, menjelaskan keputusan arsitektur secara ilmiah, dan menjawab pertanyaan penguji dengan lugas. Selamat menempuh ujian UAS Web Programming 2!

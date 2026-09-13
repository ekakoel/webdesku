# Roadmap — Pengembangan Informasi Desa pada Data Desa > Infografis

> **Dokumen kerja:** penambahan dan penyempurnaan informasi publik desa pada halaman **Data Desa > Infografis**.  
> **Tanggal:** 5 September 2026  
> **Status:** Draft / Ready for implementation

---

## 1. Tujuan

Melengkapi halaman **Data Desa > Infografis** agar menjadi pusat informasi statistik dan profil kuantitatif desa yang terstruktur, mudah dibaca, dapat diperbarui oleh operator, dan konsisten dengan database.

Target informasi:

1. Geografi dan iklim
2. Kependudukan
3. Infrastruktur
4. Ekonomi
5. Pemerintah Desa
6. Kesehatan
7. Skor SDGs Desa

Prinsip utama:

- **Single Source of Truth:** satu indikator publik harus mempunyai satu sumber data utama.
- **Tidak menduplikasi data** yang sudah tersedia di modul lain.
- **Derived metric dihitung oleh service**, bukan disimpan ulang jika dapat dihitung dari data dasar.
- Data publik hanya mengambil data yang **published/approved**.
- Data harus mempunyai **tahun/periode** jika bersifat periodik.
- Setiap data penting menyimpan **sumber data dan catatan metodologi** bila diperlukan.
- Empty state harus informatif; jangan menampilkan angka dummy/0 yang dapat disalahartikan sebagai data nyata.
- Tetap mengikuti arsitektur repository saat ini: **single-village reusable deployment**, bukan multi-tenant SaaS.

---

# 2. Audit Baseline Repository

Repository saat ini adalah aplikasi Laravel 12 dengan Blade, Vite, Tailwind CSS, Alpine.js dan Eloquent. README menegaskan bahwa satu deployment melayani satu desa dan codebase dibuat reusable untuk deployment desa lain.

Referensi repository:
- `https://github.com/ekakoel/webdesku`

Struktur publik/admin saat ini sudah memisahkan halaman web dan admin. Repository juga telah memiliki `app/Services`, model statistik, model aset, model profil, serta halaman publik `resources/views/web/infographics/index.blade.php`.

## Komponen yang sudah terdeteksi

### Sudah tersedia / dapat digunakan kembali

- `VillagePopulation`
  - total laki-laki
  - total perempuan
  - jumlah KK
  - tahun
  - publish state
- `VillagePopulationStat`
  - umur
  - pendidikan
  - pekerjaan
  - agama
  - status perkawinan
- `VillageHamlet`
  - master dusun/banjar
- `VillageAsset`
  - aset desa
  - UMKM
  - fasilitas umum
  - pasar
  - pendidikan
  - kesehatan
  - lokasi/peta
- `VillageOfficial`
  - perangkat desa
- `VillageApbdesDocument`
  - dokumen APBDes
- `VillageApbdesItem`
  - data/rincian APBDes
- `VillageLandUseArea`
  - luas wilayah menurut penggunaan
- `VillageInfographicItem`
  - indikator infografis fleksibel
  - sudah memiliki kategori `geografi_iklim`, `infrastruktur`, `ekonomi`, `pemerintahan`, `kesehatan_sosial`, dll.
- `DesilAnalysisService`
  - analisis desil kesejahteraan
- `StatisticsService`
  - agregasi statistik publik dan export
- `ModuleManager`
  - mekanisme modular/feature enablement
- `data-governance-matrix.md`
  - prinsip single source of truth dan pemetaan sumber data

**Catatan penting:** keberadaan model/route belum otomatis berarti seluruh kebutuhan indikator sudah selesai. Checklist di bawah membedakan **komponen tersedia** dengan **indikator end-to-end selesai**.

---

# 3. Struktur Tab yang Direkomendasikan

## Tab utama

| Urutan | Tab | Key | Isi |
|---|---|---|---|
| 1 | **Geografi & Iklim** | `geografi` | kondisi geografis, wilayah, luas, iklim |
| 2 | **Kependudukan** | `kependudukan` | seluruh statistik penduduk |
| 3 | **Infrastruktur** | `infrastruktur` | pendidikan, kesehatan, tempat ibadah |
| 4 | **Ekonomi** | `ekonomi` | lembaga ekonomi, JPS, koperasi |
| 5 | **Pemerintahan Desa** | `pemerintahan` | perangkat, APB Desa, produk hukum |
| 6 | **Kesehatan** | `kesehatan` | penyakit dan jumlah penderita |
| 7 | **SDGs Desa** | `sdgs` | skor dan indikator SDGs |
| 8 | **Aset Desa** | `aset` | **pertahankan sebagai tab existing** |

### Keputusan UI

Tab existing:

- `Aset Desa` → **dipertahankan**
- `Penduduk` → **direkomendasikan diubah menjadi `Kependudukan`**
- `Lainnya` → **direkomendasikan dihapus/dipecah**, karena akan menjadi wadah terlalu generik setelah informasi desa diperluas.

Jika jumlah tab terlalu panjang di mobile, gunakan:

- horizontal scroll;
- active tab indicator;
- sticky tab bar;
- icon kecil;
- jangan membuat dropdown untuk desktop jika masih mudah dibaca sebagai tab.

---

# 4. Detail Isi Setiap Tab

## 4.1 Geografi & Iklim

**Tab title:** `Geografi & Iklim`

### Informasi

- luas wilayah
- luas wilayah menurut penggunaan
- batas wilayah
- koordinat/letak geografis
- ketinggian
- topografi
- kondisi wilayah
- iklim
- curah hujan
- jumlah hari hujan
- suhu rata-rata/minimum/maksimum bila tersedia
- musim/karakteristik iklim bila tersedia

### Sumber existing

`VillageLandUseArea` dapat dipakai untuk data luas wilayah menurut penggunaan.

Data geografis yang belum tersedia sebaiknya masuk ke model/settings khusus geografi, bukan dipaksakan ke tabel populasi.

### Status

- [x] Kategori `geografi_iklim` tersedia pada `VillageInfographicItem`
- [x] Luas wilayah menurut penggunaan sudah mempunyai model tersendiri
- [ ] Struktur data geografi utama
- [ ] Struktur data iklim tahunan
- [ ] Admin CRUD
- [ ] Public tab
- [ ] Filter tahun
- [ ] Empty state
- [ ] Source/methodology display
- [ ] Test

---

# 5. Kependudukan

**Tab title:** `Kependudukan`

Ini adalah tab terbesar. Jangan membuat semua informasi sebagai satu tabel panjang.

Gunakan sub-section/card:

### A. Ringkasan Penduduk

- jumlah penduduk
- jumlah laki-laki
- jumlah perempuan
- jumlah keluarga/KK
- rasio jenis kelamin

### B. Penduduk Menurut Dusun

- dusun/banjar
- laki-laki
- perempuan
- total

### C. Penduduk Menurut Agama/Kepercayaan

- kategori agama/kepercayaan
- jumlah

### D. Kewarganegaraan

- WNI/WNA atau kategori yang tersedia
- laki-laki
- perempuan
- total

### E. Pendidikan Tertinggi

- kategori pendidikan
- laki-laki/perempuan jika sumber mendukung
- total

### F. Pekerjaan

- kategori pekerjaan
- jumlah

### G. Kelompok Umur

- kelompok umur
- laki-laki
- perempuan
- total

### H. Kepala Keluarga Menurut Jenis Kelamin

- kepala keluarga laki-laki
- kepala keluarga perempuan
- total KK

### I. Suku/Etnis

- kategori suku/etnis
- jumlah

---

## 5.1 Pemanfaatan model existing

`VillagePopulation` sudah menyediakan:

- `male`
- `female`
- `households`
- `year`

Sehingga **jangan membuat tabel baru hanya untuk total penduduk/KK**.

`VillagePopulationStat` sudah menyediakan kategori:

- umur
- pendidikan
- pekerjaan
- agama
- status perkawinan

Sehingga kategori existing sebaiknya diperluas secara terkontrol.

---

## 5.2 Perluasan statistik penduduk

Direkomendasikan menambahkan kategori:

- `kewarganegaraan`
- `suku`
- `jenis_kelamin_kepala_keluarga`

Untuk kebutuhan dusun:

**jangan membuat data duplikat village-wide.**

Lebih baik memperluas struktur statistik agar dapat memiliki:

- `hamlet_id` nullable
- `gender` nullable
- `category`
- `label`
- `value`
- `year`
- `source`
- `is_published`

Dengan demikian satu engine statistik dapat menangani:

`umur + gender + dusun + tahun`

tanpa membuat banyak tabel kecil.

### Status

- [x] Total penduduk
- [x] Laki-laki/perempuan
- [x] Jumlah KK
- [x] Kelompok umur
- [x] Pendidikan
- [x] Pekerjaan
- [x] Agama
- [ ] Rasio jenis kelamin sebagai derived metric
- [ ] Penduduk per dusun + gender
- [ ] Kewarganegaraan + gender
- [ ] Kepala keluarga berdasarkan gender
- [ ] Suku/etnis
- [ ] Normalisasi kategori baru
- [ ] Filter tahun
- [ ] Chart/table responsive
- [ ] Validasi total
- [ ] Test

---

# 6. Rumus Derived Metrics

## Rasio Jenis Kelamin

Gunakan:

`Rasio Jenis Kelamin = (Jumlah Laki-laki / Jumlah Perempuan) × 100`

Contoh:

`Laki-laki = 500`
`Perempuan = 520`

Rasio:

`500 / 520 × 100 = 96,15`

Tampilkan:

> **96,15 laki-laki per 100 perempuan**

Jangan menyimpan rasio jika dapat dihitung langsung dari `VillagePopulation`.

---

# 7. Infrastruktur

**Tab title:** `Infrastruktur`

### Sub-section

#### Sarana Pendidikan

- PAUD
- TK
- SD
- SMP
- SMA/SMK
- perguruan tinggi
- jenis lain yang disediakan desa

#### Sarana Kesehatan

- puskesmas
- pustu
- posyandu
- klinik
- praktik kesehatan
- fasilitas kesehatan lainnya

#### Tempat Ibadah

- pura
- masjid
- gereja
- vihara
- klenteng
- kategori lain

### Arsitektur

Prioritas pertama:

- gunakan `VillageAsset` jika objek yang dimaksud memang merupakan fasilitas/lokasi yang dikelola sebagai aset/infrastruktur.

Jika kebutuhan statistik membutuhkan registri fasilitas yang berbeda dari aset:

- buat model `VillageFacility`
- tipe: `education`, `health`, `worship`
- nama
- kategori
- alamat
- jumlah/unit
- tahun
- sumber
- publish state

**Jangan menghitung sarana hanya berdasarkan teks/nama aset secara ad-hoc di Blade.**

### Status

- [x] Aset pendidikan tersedia melalui `VillageAsset`
- [x] Aset kesehatan tersedia melalui `VillageAsset`
- [ ] Kategori tempat ibadah
- [ ] Definisi resmi sarana/infrastruktur
- [ ] Model/extension yang diperlukan
- [ ] Admin CRUD
- [ ] Public tab
- [ ] Rekap jumlah
- [ ] Filter tahun
- [ ] Test

---

# 8. Ekonomi

**Tab title:** `Ekonomi`

### A. Lembaga Ekonomi

- BUM Desa
- koperasi
- pasar
- lembaga ekonomi lainnya

### B. Jaring Pengaman Sosial

Jumlah keluarga penerima berdasarkan jenis:

- PKH
- BPNT/sembako
- BLT Desa
- bantuan sosial lain
- kategori sesuai sumber resmi desa

### C. Koperasi

Jumlah koperasi menurut jenis:

- koperasi konsumsi
- koperasi produksi
- koperasi simpan pinjam
- koperasi jasa
- kategori lain

### Arsitektur

Jangan memasukkan semua data ekonomi ke `VillageInfographicItem` jika membutuhkan:

- kategori;
- tahun;
- penerima;
- jenis;
- jumlah;
- validasi.

Direkomendasikan model statistik ekonomi terstruktur.

### Status

- [x] Kategori `ekonomi` tersedia pada infographic item
- [x] Pasar/UMKM dapat menggunakan `VillageAsset`
- [ ] Registry lembaga ekonomi
- [ ] Statistik penerima JPS
- [ ] Statistik koperasi menurut jenis
- [ ] Admin CRUD
- [ ] Public tab
- [ ] Filter tahun
- [ ] Source metadata
- [ ] Test

---

# 9. Pemerintahan Desa

**Tab title:** `Pemerintahan Desa`

### A. Perangkat Desa

Gunakan `VillageOfficial`.

Tampilkan:

- jumlah perangkat
- struktur jabatan
- perangkat aktif/published

Jumlah sebaiknya dihitung dari data perangkat yang published/aktif, bukan input manual kedua.

### B. APB Desa

Gunakan:

- `VillageApbdesDocument`
- `VillageApbdesItem`

Jika sudah tersedia ringkasan APB Desa, gunakan data tersebut sebagai source utama.

### C. Produk Hukum

Gunakan modul `regulations`/produk hukum existing.

Tampilkan:

- jumlah produk hukum
- berdasarkan tahun
- berdasarkan jenis jika tersedia

### Status

- [x] Model perangkat desa
- [x] APB Desa document
- [x] APB Desa item
- [x] Modul peraturan/produk hukum
- [ ] Aggregator jumlah perangkat
- [ ] Aggregator APB Desa untuk infografis
- [ ] Aggregator produk hukum
- [ ] Public tab
- [ ] Filter tahun
- [ ] Test

---

# 10. Kesehatan

**Tab title:** `Kesehatan`

### Isi

Tabel utama:

| Jenis Penyakit | Jumlah Penderita | Tahun |
|---|---:|---:|
| Penyakit A | ... | ... |
| Penyakit B | ... | ... |

Opsional:

- tren tahunan
- top 5 penyakit
- persentase distribusi

### Catatan privasi

Hanya tampilkan **agregat**.

Jangan tampilkan:

- NIK
- nama penderita
- alamat individu
- nomor KK
- data medis individual

### Status

- [x] Kategori `kesehatan_sosial` tersedia sebagai kategori infographic
- [ ] Model statistik penyakit
- [ ] Jenis penyakit master/controlled vocabulary
- [ ] Jumlah penderita per tahun
- [ ] Admin CRUD
- [ ] Public tab
- [ ] Chart
- [ ] Privacy check
- [ ] Test

---

# 11. SDGs Desa

**Tab title:** `SDGs Desa`

### Isi yang direkomendasikan

- skor SDGs Desa keseluruhan
- tahun penilaian
- status/kategori capaian
- skor per tujuan jika tersedia
- ringkasan capaian
- sumber data
- tanggal pemutakhiran

Jika tersedia 18 tujuan SDGs Desa, tampilkan:

1. Desa Tanpa Kemiskinan
2. Desa Tanpa Kelaparan
3. Desa Sehat dan Sejahtera
4. Pendidikan Desa Berkualitas
5. Kesetaraan Gender
6. Desa Layak Air Bersih dan Sanitasi
7. Desa Berenergi Bersih dan Terbarukan
8. Pekerjaan Layak dan Pertumbuhan Ekonomi
9. Infrastruktur dan Inovasi Desa
10. Desa Tanpa Kesenjangan
11. Kawasan Permukiman Desa Berkelanjutan
12. Konsumsi dan Produksi Desa Sadar Lingkungan
13. Desa Tanggap Perubahan Iklim
14. Ekosistem Laut
15. Ekosistem Daratan
16. Perdamaian, Keadilan dan Kelembagaan Desa Dinamis
17. Kemitraan untuk Pembangunan Desa
18. Kelembagaan Desa Dinamis dan Budaya Desa Adaptif

**Catatan:** daftar/terminologi indikator harus disesuaikan dengan sumber resmi data yang dipakai desa. Jangan membuat skor sendiri dan mengklaim sebagai skor resmi.

### Status

- [ ] Model SDGs
- [ ] Master tujuan
- [ ] Skor keseluruhan
- [ ] Skor per tujuan
- [ ] Tahun penilaian
- [ ] Sumber/metodologi
- [ ] Admin CRUD
- [ ] Public tab
- [ ] Chart
- [ ] Test

---

# 12. Arsitektur Data yang Direkomendasikan

## Jangan membuat satu tabel raksasa

Hindari desain seperti:

`village_information`

dengan puluhan kolom:

`male, female, religion, education, job, disease, koperasi, jps, ...`

Desain tersebut akan sulit dirawat dan tidak fleksibel.

## Gunakan pendekatan hybrid

### Existing canonical source

- `village_populations`
- `village_population_stats`
- `village_hamlets`
- `village_assets`
- `village_land_use_areas`
- `village_officials`
- `village_apbdes_documents`
- `village_apbdes_items`
- `regulations`
- `village_infographic_items`

### New structured sources

Buat tabel/model baru hanya untuk domain yang memang belum memiliki source canonical:

- `village_geography_stats`
- `village_health_stats`
- `village_economic_stats` atau tabel lebih spesifik sesuai hasil audit
- `village_sdgs_scores`

Untuk fasilitas/infrastruktur, lakukan audit `VillageAsset` terlebih dahulu sebelum membuat tabel baru.

---

# 13. Service Layer

Jangan membuat `HomeController::infografis()` menjadi controller raksasa.

Direkomendasikan:

```text
app/Services/
├── VillageInformationService.php
├── VillagePopulationInformationService.php
├── VillageInfrastructureService.php
├── VillageEconomicInformationService.php
├── VillageGovernmentInformationService.php
├── VillageHealthInformationService.php
├── VillageGeographyInformationService.php
└── VillageSdgsService.php
```

Alternatif yang lebih sederhana untuk fase pertama:

```text
VillageInformationService
    ├── geography()
    ├── population()
    ├── infrastructure()
    ├── economy()
    ├── government()
    ├── health()
    └── sdgs()
```

**Rekomendasi:** mulai dengan satu `VillageInformationService` sebagai facade/aggregator, lalu pecah menjadi service domain jika kompleksitas meningkat.

---

# 14. Public Data Contract

Public page sebaiknya menerima payload terstruktur:

```text
information
├── selectedYear
├── availableYears
├── geography
├── population
├── infrastructure
├── economy
├── government
├── health
├── sdgs
└── metadata
    ├── generatedAt
    ├── sources
    └── methodology
```

Dengan pola ini Blade hanya bertugas merender.

Blade **tidak boleh**:

- menjalankan query database;
- menghitung agregasi kompleks;
- menghitung ratio secara tersebar;
- mencari data dengan fallback manual;
- membuat angka dari data lain tanpa service.

---

# 15. Routing

Pertahankan satu route utama:

```text
GET /infografis
```

Gunakan query:

```text
/infografis?tab=geografi
/infografis?tab=kependudukan
/infografis?tab=infrastruktur
/infografis?tab=ekonomi
/infografis?tab=pemerintahan
/infografis?tab=kesehatan
/infografis?tab=sdgs
/infografis?tab=aset
```

Filter tahun:

```text
/infografis?tab=kependudukan&year=2026
```

Tidak perlu membuat route berbeda untuk setiap tab kecuali kebutuhan SEO atau caching di masa depan benar-benar memerlukannya.

---

# 16. Admin Architecture

Admin harus mempunyai sumber CRUD yang jelas.

## Population

- `village-populations`
- `village-population-stats`

## Infographic

- `village-infographic-items`

## Asset

- `village-assets`

## Hamlet

- `village-hamlets`

## Government

- `officials`
- APB Desa
- regulations

## New

Tambahkan hanya CRUD untuk source yang belum ada.

Semua CRUD wajib:

- authorization;
- validation;
- year validation;
- publish/unpublish;
- source;
- notes;
- sort order jika diperlukan;
- audit/test.

---

# 17. Single Source of Truth Matrix

| Informasi | Source utama | Derived? |
|---|---|---|
| Total penduduk | `village_populations` | Tidak |
| Laki-laki | `village_populations` | Tidak |
| Perempuan | `village_populations` | Tidak |
| KK | `village_populations` | Tidak |
| Rasio jenis kelamin | `village_populations` | **Ya** |
| Umur | `village_population_stats` | Tidak |
| Pendidikan | `village_population_stats` | Tidak |
| Pekerjaan | `village_population_stats` | Tidak |
| Agama | `village_population_stats` | Tidak |
| Dusun | `village_hamlets` | Master |
| Aset | `village_assets` | Tidak |
| Luas penggunaan lahan | `village_land_use_areas` | Tidak |
| Perangkat desa | `village_officials` | **Ya, count** |
| APB Desa | `village_apbdes_*` | **Ya, summary** |
| Produk hukum | regulations | **Ya, count** |
| Geografi | source geography | Tidak |
| Kesehatan | health source | Tidak |
| SDGs | SDGs source | Tidak |

---

# 18. Roadmap Implementasi

## Phase 0 — Audit dan Data Contract

- [x] Audit repository baseline
- [x] Audit model existing
- [x] Audit route `infografis`
- [x] Audit view `web/infographics/index.blade.php`
- [x] Audit `StatisticsService`
- [x] Audit data governance
- [x] Audit seluruh migration terkait population/asset/government
- [x] Audit controller `HomeController::infografis`
- [x] Audit admin CRUD existing
- [x] Finalisasi data dictionary
- [x] Finalisasi source-of-truth matrix

**Output:** dokumen data contract final.

---

## Phase 1 — Refactor Tab Navigation

- [x] Ganti `Penduduk` → `Kependudukan`.
- [x] Pertahankan `Aset Desa`.
- [x] Tambahkan `Geografi & Iklim`.
- [x] Tambahkan `Infrastruktur`.
- [x] Tambahkan `Ekonomi`.
- [x] Tambahkan `Pemerintahan Desa`.
- [x] Tambahkan `Kesehatan`.
- [x] Tambahkan `SDGs Desa`.
- [x] Hapus navigasi tab generik `Lainnya` dengan fallback aman.
- [x] Responsive horizontal tab menggunakan class tab existing.
- [x] Active state.
- [x] URL query state.
- [x] Browser back/forward compatibility.

---

## Phase 2 — Kependudukan

Status: `[x] COMPLETED` — Phase 2A sampai 2E selesai; next Phase 3 (Geografi & Iklim).

- [x] Pertahankan source `VillagePopulation`
- [x] Pertahankan kategori existing untuk Phase 2A
- [x] Tambahkan `kewarganegaraan`
- [x] Tambahkan `suku`
- [x] Tambahkan `jenis_kelamin_kepala_keluarga`
- [x] Tambahkan dimensi `hamlet_id` bila diperlukan
- [x] Tambahkan dimensi `gender` bila diperlukan
- [x] Implementasi rasio jenis kelamin
- [x] Total dihitung dari `male + female`
- [x] Public UI Phase 2A
- [x] Chart existing digunakan ulang
- [x] Filter tahun summary dan kategori
- [x] Admin CRUD data demografi multidimensi dan kategori kepala keluarga menurut gender
- [x] Tests Phase 2A

### Phase 2D — Public Multidimensional Population UI

- [x] Query data demografi published pada desa dan snapshot year yang sama.
- [x] Render Banjar, kewarganegaraan, kepala keluarga menurut gender, dan suku/etnis dengan empty state mandiri.
- [x] Tambahkan warning kualitas data non-blocking untuk selisih terhadap ringkasan penduduk.
- [x] Lindungi label publik dari key Banjar internal serta metadata admin.
- [x] Tambahkan focused public feature tests.
- [x] Phase 2E — Population QA & Consistency.

### Phase 2B — Multidimensional Population Data Contract & Schema

- [x] Verifikasi tidak ada structured source existing untuk empat kebutuhan multidimensi.
- [x] Bandingkan Option A/B/C dan tetapkan satu arsitektur.
- [x] Putuskan `village_population_demographics` untuk dusun, kewarganegaraan, dan etnis.
- [x] Putuskan `village_population_stats` untuk kepala keluarga menurut gender.
- [x] Dokumentasikan schema, uniqueness, publication, metadata, dan data-quality rule.
- [x] Phase 2C — migration, model, validation, CRUD, dan tests.

---

## Phase 3 — Geografi & Iklim

Status: `[x] COMPLETED` — Phase 3A dan Phase 3B selesai; next Phase 4 (Infrastruktur).

- [x] Audit `VillageLandUseArea`
- [x] Definisikan source geografi dan iklim scalar
- [x] Migration tidak diperlukan; gunakan sumber existing sesuai kontrak Phase 3A.
- [x] Model reuse: `Village`, `VillageHamlet`, `VillageLandUseArea`, dan `VillageInfographicItem`.
- [x] Query minimal di `HomeController`; service khusus tetap ditunda ke Phase 9.
- [x] Admin CRUD existing untuk master desa, penggunaan lahan, dan item infografis digunakan kembali.
- [x] Public UI untuk ringkasan wilayah, penggunaan lahan, lokasi, serta iklim/kondisi geografis.
- [x] Resolusi tahun aman: land-use dan indikator tahunan memakai satu tahun; indikator iklim umum dapat menyertai tahun terpilih/terbaru.
- [x] Source metadata iklim ditampilkan ringkas bila tersedia; notes internal tidak diekspos.
- [x] Tests fitur geografi dan regresi navigasi terfokus.

### Phase 3A — Geografi & Iklim Data Source Audit & Contract

- [x] Tetapkan source-of-truth luas wilayah, penggunaan lahan, jumlah Banjar, koordinat, dan batas GeoJSON.
- [x] Audit gap batas kardinal dan tetapkan sebagai insufficient tanpa memaksa teks bebas menjadi data terstruktur.
- [x] Tetapkan `village_infographic_items` kategori `geografi_iklim` untuk indikator iklim/elevasi scalar dengan metadata tahun, unit, dan sumber.
- [x] Putuskan migration tidak diperlukan untuk Phase 3B.
- [x] Phase 3B — Geografi & Iklim Implementation.

---

## Phase 4 — Infrastruktur

Status: `[x] COMPLETED` — menggunakan `VillageAsset`; next Phase 5 (Ekonomi).

- [x] Audit `VillageAsset` sebagai sumber fasilitas current/published.
- [x] Tambahkan tipe aset terkontrol `tempat_ibadah` tanpa migration baru.
- [x] Batasi validasi admin pada pilihan tipe aset yang terkontrol.
- [x] Tambahkan ringkasan dan daftar publik pendidikan, kesehatan, dan tempat ibadah.
- [x] Verifikasi publication state, isolasi desa, empty state mandiri, dan tanpa heuristik nama.
- [x] Jalankan tests publik, navigasi, serta CRUD klasifikasi aset terfokus.
- [ ] Admin CRUD
- [ ] Aggregator jumlah
- [ ] Public UI
- [ ] Tests

---

## Phase 5 — Ekonomi

Status: `[x] COMPLETED` — Phase 5A dan Phase 5B selesai; next Phase 6 (Pemerintahan Desa).

- [x] Phase 5A audit dan contract sumber data ekonomi.
- [x] Putuskan fasilitas ekonomi current dari `village_assets.type IN (umkm, pasar)`.
- [x] Putuskan JPS per jenis dan koperasi per jenis dari `village_infographic_items` aggregate tahunan dengan kategori terpisah.
- [x] Putuskan migration tidak diperlukan.
- [x] Phase 5B — Ekonomi Implementation.
- [x] Migration/model tidak diperlukan.
- [x] Reuse admin CRUD `VillageInfographicItem` dengan kategori terkontrol dan validasi aggregate tahunan.
- [x] Public UI ekonomi untuk fasilitas current, JPS, dan koperasi.
- [x] Resolusi tahun ekonomi bersama untuk JPS dan koperasi tanpa fallback lintas tahun.
- [x] Tests publik, navigasi, dan CRUD indikator terfokus.

---

## Phase 6 — Pemerintahan Desa

Status: `[x] COMPLETED` — menggunakan sumber Pemerintahan Desa existing; next Phase 7 (Kesehatan).

- [x] Hitung perangkat dari `VillageOfficial` published.
- [x] Integrasi summary APB Desa published per tahun dari item existing.
- [x] Integrasi jumlah produk hukum dari `Announcement::TYPE_PERATURAN` published.
- [x] Public UI dengan empty state mandiri dan daftar aman.
- [x] Filter tahun APB Desa tanpa fallback lintas tahun.
- [x] Tests Pemerintahan dan navigasi terfokus.

---

## Phase 7 — Kesehatan

Status: `[x] COMPLETED` — Phase 7A dan Phase 7B selesai; next Phase 8 (SDGs Desa).

- [x] Phase 7A — audit source dan kontrak agregat penyakit.
- [x] Phase 7B — controlled category, validation, dan implementasi publik.
- [x] Definisi source penyakit
- [x] Jenis penyakit data-driven melalui `title`
- [x] Statistik jumlah penyakit agregat
- [x] Semantik tahun tahunan
- [x] Admin CRUD
- [x] Public UI
- [ ] Chart
- [x] Privacy review
- [x] Tests

---

## Phase 8 — SDGs Desa

Status: `[x] COMPLETED` — Phase 8A–8E dan 8F.1–8F.4 selesai. Implementasi skor baru tetap ditahan dan Phase 9 belum dimulai.

- [x] Phase 8A — audit source dan schema SDGs.
- [x] Phase 8B — SDGs schema/admin.
- [x] Phase 8C — SDGs public UI.
- [x] Phase 8D — audit standar perhitungan SDGs Desa resmi dan pemetaan data Webdesku.
- [x] Definisi source/provenance
- [x] Master tujuan SDGs melalui mapping terkontrol Goal 1–18
- [x] Keputusan model score
- [x] Semantik year snapshot tahunan
- [x] Overall score snapshot
- [x] Per-goal score snapshot
- [x] Admin CRUD
- [x] Public UI
- [x] Grid 18 Goals dan bar chart dari `sdgs.goal_scores`
- [x] Audit methodology/source
- [x] Memisahkan current manual score, calculated score, dan official score dalam kontrak
- [x] Menetapkan bahwa kalkulasi skor resmi belum aman
- [x] Phase 8E — desain versioned standard, indicator value, lineage, dan provenance
- [x] Tests

## Phase 8E — Missing Indicator Data Model

Status: `[x] COMPLETED` — desain data contract selesai; tidak ada schema, formula, skor, atau UI yang diimplementasikan.

- [x] Mendesain `sdgs_standards`, standard-goal catalogue, indicator definitions, semantic source mappings, dan annual indicator values.
- [x] Menetapkan status mapping, status calculation, strict year semantics, lineage snapshot, dan factual completeness rules.
- [x] Memisahkan `OFFICIAL_IMPORT`, `CALCULATED`, dan `LEGACY_UNVERIFIED` tanpa mengubah skor manual historis.
- [x] Mendesain calculation runs yang immutable serta future score-result model yang dapat mendukung standard 17 maupun 18 Goal.
- [x] Menetapkan migration plan Phase 8F tanpa membuat migration.

## Phase 8F — SDGs Versioned Indicator & Provenance Schema

Status: `[x] COMPLETED` — Phase 8F.1 reference schema, 8F.2 mapping/value foundation, 8F.3 calculation-run/provenance, dan 8F.4 legacy/admin workflow selesai; calculation tetap belum diimplementasikan.

### Phase 8F.1 — SDGs Versioned Standard, Goals & Indicators Schema

Status: `[x] COMPLETED`

- [x] Migration additive dan model untuk `sdgs_standards`, `sdgs_standard_goals`, dan `sdgs_indicators`.
- [x] Metadata status terkontrol dengan default `INCOMPLETE`; formula, weight, direction, numerator, dan denominator tetap nullable.
- [x] Menjaga katalog Goal per standard tanpa constraint baru 1–18 dan tanpa seed metadata resmi.
- [x] Menjaga legacy score tables/UI/CRUD tanpa perubahan serta menguji invariant standard Goal-indicator.

### Phase 8F.2 — SDGs Source Mapping & Indicator Values

Status: `[x] COMPLETED`

- [x] Menambahkan mapping source semantik dan annual indicator values tanpa seed crosswalk atau formula.
- [x] Menetapkan registry source key, controlled mapping/value status, canonical unique annual value, lineage JSON non-PII, dan strict year contract.
- [x] Menjaga raw domain source sebagai sumber kebenaran dan tidak membuat calculation service, CRUD, UI, atau skor.

### Phase 8F.3 — SDGs Calculation Run & Score Provenance

Status: `[x] COMPLETED`

- [x] Menambahkan `village_sdgs_calculation_runs` sebagai header teknis village/standard/year dengan status, completeness, snapshot JSON aggregate-only, dan relasi terindeks.
- [x] Menambahkan provenance additive pada `village_sdgs_scores`: `LEGACY_UNVERIFIED`, `OFFICIAL_IMPORT`, dan `CALCULATED`; goal child tetap mewarisi provenance parent.
- [x] Menjaga legacy sebagai default database tanpa automatic official upgrade; manual CRUD lama tetap menghasilkan snapshot legacy.
- [x] Menolak model-level official import tanpa authority/reference dan calculated score tanpa completed run yang cocok desa/tahun/standard; completed run immutable.
- [x] Tidak membuat formula, normalisasi, service perhitungan, import, atau skor baru.

### Phase 8F.4 — Legacy Score Compatibility

Status: `[x] COMPLETED`

- [x] Menambahkan backfill idempotent untuk mode/provenance kosong tanpa mengubah skor atau Goal child dan tanpa menebak status resmi dari `source`.
- [x] Menambahkan mode admin `Data Manual / Belum Terverifikasi` dan `Data Resmi Pemerintah`, validasi conditional authority/reference, serta pembersihan metadata resmi pada downgrade ke legacy.
- [x] Menjadikan calculated system-only/read-only pada CRUD manual dan menampilkan badge provenance netral di admin.
- [x] Menampilkan sumber resmi hanya untuk `OFFICIAL_IMPORT`; legacy tetap netral dan calculated dilabeli sebagai hasil perhitungan data desa.
- [x] Menjalankan test CRUD/provenance/public terfokus, Pint, dan pemeriksaan whitespace Git.

---

## Phase 9 — Unified VillageInformationService

Status: `[x] COMPLETED` — scope terbatas pada orkestrasi payload publik **Data Desa > Infografis**.

- [x] Menambahkan `VillageInformationService::build()` sebagai satu boundary query/resolver untuk delapan tab Infografis.
- [x] Menjaga contract key Blade, fallback tab `penduduk`/unknown ke `kependudukan`, dan semantics tahun domain yang telah ada tanpa fallback lintas tahun eksplisit.
- [x] Memusatkan current-village dan published-only scope, empty state, serta metadata governance tanpa menambah eksposur data kesejahteraan rumah tangga, PII, atau notes internal.
- [x] Menipiskan `HomeController::infografis()` menjadi delegasi request/filter ke service.
- [x] Memisahkan tanggung jawab dari `StatisticsService`; tidak ada perubahan kalkulasi statistik ataupun ekspor pada Phase 9.

## UX-1 — Placeholder Guidance for New/Modified CRUD

Status: `[x] COMPLETED` — scope terbatas pada CRUD yang ditambahkan atau diubah pada Phase 2–8.

- [x] Placeholder adalah contoh saja; tidak menjadi default atau data tersimpan.
- [x] Contoh menggunakan pola `Contoh: ...`; label tetap wajib terlihat.
- [x] Select mempertahankan opsi kosong/pilihan existing dan nilai edit yang telah dipilih.
- [x] SDGs, indikator infografis, demografi, desil, Banjar, dan aset Phase 4 diberi petunjuk domain.

### 2026-09-06 — UX-1 Placeholder Guidance for New/Modified CRUD

**Completed**

- [x] Menambahkan contoh input pada form SDGs, indikator infografis, demografi penduduk, data desil, Banjar, dan aset yang diubah selama Phase 2–8.
- [x] Menjaga nilai `old()`, nilai model, validasi, serta pilihan select existing tanpa data default palsu.
- [x] Menjalankan smoke tests CRUD terfokus dan pemeriksaan whitespace Git.

**Next**

- [ ] Phase 11 — Integrated Testing / QA / Regression.

---

## Phase 10 — Unified Export PDF/Excel

Status: `[x] COMPLETED` — superseded by the complete-report implementation in Phase 10.1.

- [x] Menambahkan export awal PDF dan streamed Excel `.xls` per tab aktif sebagai langkah transisi.
- [x] Menjaga publication/current-village scope, exact-year semantics, empty state, aggregate-only output, dan provenance SDGs tanpa formula baru.
- [x] Menambahkan tombol unduh minimal pada halaman Infografis tanpa mengubah desain domain.
- [x] Menambahkan test route/export terfokus dan regresi Infografis.

## Phase 10.1 — Template-Compatible Infografis Excel & PDF Export

Status: `[x] COMPLETED` — real `.xlsx` dan PDF lengkap memakai struktur laporan bersama.

- [x] Menghapus `maatwebsite/excel` 1.1.5 dan PHPExcel 1.8 yang tidak kompatibel dengan PHP 8.2; memasang `phpoffice/phpspreadsheet` 5.9.
- [x] Memverifikasi writer `Xlsx` menghasilkan ZIP/XLSX valid pada runtime PHP 8.2.12 dengan ekstensi `zip` tersedia.
- [x] Mengganti streamed HTML `.xls` dengan workbook `.xlsx` multi-sheet: `Data`, `I. Geografi dan Iklim`, `II. Kependudukan`, `III. Infrastruktur`, `IV. Ekonomi`, `V. Pemerintah Desa`, `VI. Kesehatan`, dan `SDGs Desa`.
- [x] Menambahkan `InfographicsReportBuilder` tanpa query database; PDF dan XLSX menggunakan payload report yang sama dari `VillageInformationService::buildReportData()`.
- [x] Menjaga filter tahun exact-year untuk domain tahunan, riwayat populasi faktual saat tanpa filter tahun, publication/current-village scope, provenance SDGs, empty state, dan output agregat tanpa PII/catatan internal.

---

## Phase 11 — Integrated Testing / QA / Regression

Status: `[x] COMPLETED` — QA terintegrasi, regresi, dan pemeriksaan export Phase 1–10.1 selesai tanpa blocker kritis.

### Backend

- [x] Unit/service and public-route feature coverage untuk delapan domain.
- [x] Publication/current-village isolation, exact-year, empty-state, dan source-consistency coverage.
- [x] SDGs provenance modes, admin authorization/validation, serta arsitektur metadata tetap regresi-hijau.
- [x] PDF/XLSX lengkap dimuat dan diuji terhadap data faktual, provenance, dan tanpa PII/catatan internal.
- [x] Menutup regresi formula injection XLSX: teks operator berawalan `=`, `+`, `-`, atau `@` ditulis sebagai teks eksplisit; angka tetap numerik.

### Frontend

- [x] Tab/default/legacy/unknown navigation, year controls, chart partial-data, dan no-data state tercakup feature test.
- [x] Blade memakai escaping standar untuk provenance operator; build frontend Vite lulus.
- [x] Layout responsif existing dipertahankan tanpa redesign pada fase QA.

### Regression

- [x] `php artisan test`
- [-] `vendor/bin/pint --test`: QA files lulus, tetapi full-worktree masih melaporkan formatting baseline pada file lama di luar scope Infografis; tidak diubah pada Phase 11.
- [x] `npm.cmd run build` (PowerShell policy mencegah shim `npm.ps1`).

Jangan menandai checklist sebagai selesai sebelum command benar-benar dijalankan.

---

## Phase 12 — Backend Navigation Information Architecture

Status: `[x] COMPLETED` — navigasi backend ditata menurut alur kerja operator dan domain informasi desa, bukan menurut nama tabel/model.

- [x] Menetapkan lima area kanonis: Konten Website, Layanan Desa, Data Desa, Profil Desa, dan Tata Kelola.
- [x] Menempatkan data kependudukan, geografi, aset, ekonomi, kesehatan, pemerintahan/keuangan, kesejahteraan, SDGs, transparansi, dan indikator umum dalam satu dropdown Data Desa yang berbagian.
- [x] Menjaga visibility berdasarkan modul dan peran yang sudah ada; tidak ada route, permission, data domain, atau kalkulasi yang berubah.
- [x] Menjaga satu lokasi CRUD kanonis per domain dan memakai filter kategori indikator yang telah tersedia untuk tautan domain terkait.

---

# 19. Definition of Done

Sebuah tab dianggap **DONE** jika:

- [ ] Data source sudah jelas
- [ ] Tidak ada duplikasi source
- [ ] Migration/model selesai
- [ ] Service selesai
- [ ] Admin CRUD selesai jika diperlukan
- [ ] Authorization selesai
- [ ] Public UI selesai
- [ ] Filter tahun selesai jika relevan
- [ ] Published-only enforcement selesai
- [ ] Empty state selesai
- [ ] Source/methodology ditampilkan jika diperlukan
- [ ] Test selesai
- [ ] Responsive selesai
- [ ] Dokumentasi data governance diperbarui

---

# 20. Rekomendasi Urutan Pengerjaan

Jangan langsung mengerjakan tujuh tab sekaligus.

Urutan paling aman:

```text
1. Audit + Data Dictionary
        ↓
2. Kependudukan
        ↓
3. Pemerintahan Desa
        ↓
4. Geografi & Iklim
        ↓
5. Infrastruktur
        ↓
6. Ekonomi
        ↓
7. Kesehatan
        ↓
8. SDGs Desa
        ↓
9. Unified Service
        ↓
10. Export + QA
```

### Kenapa Kependudukan lebih dulu?

Karena repository sudah memiliki source yang relatif matang:

- `VillagePopulation`
- `VillagePopulationStat`
- `VillageHamlet`

Sehingga kita dapat memperluas fitur tanpa membangun domain dari nol.

### Kenapa Pemerintahan setelahnya?

Karena source perangkat desa, APB Desa, dan produk hukum sudah tersedia sehingga sebagian besar pekerjaan adalah agregasi/penyajian, bukan membangun sistem baru.

---

# 21. Prinsip Penting untuk Codex/Developer

Sebelum coding:

1. Baca `AGENTS.MD`.
2. Baca `docs/BLUEPRINT_WEBDESKU.md`.
3. Baca `docs/PROJECT_REPORT.md`.
4. Baca `docs/data-governance-matrix.md`.
5. Baca `docs/frontend-standardization.md`.
6. Audit migration dan model existing.
7. Audit `HomeController::infografis()`.
8. Audit `StatisticsService`.
9. Audit seluruh admin CRUD yang terkait.
10. Baru membuat migration/model/service/view.

**Jangan:**

- membuat angka dummy;
- meng-copy data population ke tabel baru;
- melakukan query langsung dari Blade;
- membuat controller dengan business logic besar;
- menghapus legacy `village_id` tanpa audit;
- menghidupkan kembali multi-tenancy;
- menampilkan data unpublished;
- mengklaim skor SDGs sebagai skor resmi jika source resminya tidak tersedia;
- menyimpan derived metric yang dapat dihitung dari canonical source;
- menambahkan package baru tanpa kebutuhan nyata.

---

# 22. Target Struktur Akhir

```text
Data Desa
└── Infografis
    ├── Geografi & Iklim
    ├── Kependudukan
    │   ├── Ringkasan
    │   ├── Dusun
    │   ├── Agama/Kepercayaan
    │   ├── Kewarganegaraan
    │   ├── Pendidikan
    │   ├── Pekerjaan
    │   ├── Kelompok Umur
    │   ├── Kepala Keluarga
    │   └── Suku/Etnis
    ├── Infrastruktur
    │   ├── Pendidikan
    │   ├── Kesehatan
    │   └── Tempat Ibadah
    ├── Ekonomi
    │   ├── Lembaga Ekonomi
    │   ├── JPS
    │   └── Koperasi
    ├── Pemerintahan Desa
    │   ├── Perangkat Desa
    │   ├── APB Desa
    │   └── Produk Hukum
    ├── Kesehatan
    │   └── Jenis Penyakit
    ├── SDGs Desa
    └── Aset Desa
```

---

# 23. Status Keseluruhan

### Existing foundation

**Sebagian besar fondasi sudah tersedia.**

### New work

**Mayoritas kebutuhan informasi belum end-to-end selesai.**

Status awal roadmap:

- **Foundation:** 🟢 tersedia
- **Kependudukan:** 🟡 sebagian tersedia
- **Geografi & Iklim:** 🟡 sebagian tersedia
- **Infrastruktur:** 🟡 sebagian dapat menggunakan aset
- **Ekonomi:** 🟠 membutuhkan source tambahan
- **Pemerintahan Desa:** 🟢 source utama tersedia, aggregator belum lengkap
- **Kesehatan:** 🟠 membutuhkan source terstruktur
- **SDGs:** 🔴 belum tersedia sebagai modul khusus

---

# 24. Keputusan Arsitektur yang Disarankan

> **Jangan menjadikan `VillageInfographicItem` sebagai tempat penyimpanan semua data baru.**

`VillageInfographicItem` cocok untuk indikator fleksibel/manual yang tidak mempunyai domain dataset kompleks.

Untuk data dengan dimensi:

- tahun;
- jenis kelamin;
- dusun;
- kategori;
- jenis bantuan;
- jenis penyakit;
- tujuan SDGs;

gunakan source terstruktur.

Kemudian semua source tersebut dikonsolidasikan oleh **service layer** menjadi satu payload untuk frontend.

Dengan pendekatan ini, halaman Infografis dapat berkembang tanpa berubah menjadi satu Blade besar yang sulit dirawat dan tanpa menghasilkan angka yang berbeda antara halaman publik, PDF, Excel, dan dashboard admin.

---

# 25. Next Implementation Task

**Task pertama yang direkomendasikan:**

> **Audit & Data Contract — Infografis Informasi Desa**

Sebelum migration baru dibuat, developer/Codex harus menghasilkan:

1. daftar semua indikator;
2. source existing untuk setiap indikator;
3. indikator yang bisa dihitung;
4. indikator yang membutuhkan tabel baru;
5. field yang diperlukan;
6. year/period strategy;
7. publish strategy;
8. source/methodology strategy;
9. admin CRUD mapping;
10. public rendering mapping.

Setelah audit tersebut disetujui, implementasi dimulai dari **Kependudukan**.

---

## Changelog

### 2026-09-05

- Initial roadmap dibuat.
- Existing repository structure diaudit.
- Tab architecture direkomendasikan.
- Existing population/statistics/assets/government sources dipetakan.
- Single Source of Truth strategy ditetapkan.
- Roadmap implementasi dan Definition of Done ditambahkan.

# Progress Log

## 2026-09-05

### Phase 0 — Audit & Data Contract
- [x] Audit struktur database existing
- [x] Audit model existing
- [x] Audit migration status
- [x] Audit service existing
- [x] Audit controller existing
- [x] Audit route existing
- [x] Audit Blade Infografis existing
- [x] Audit admin CRUD existing
- [x] Audit test existing
- [x] Membuat Data Inventory awal
- [x] Menetapkan Single Source of Truth awal
- [x] Mengidentifikasi data yang membutuhkan migration baru
- [x] Menetapkan data yang hanya membutuhkan calculation
- [x] Menetapkan Data Contract (`INFORMASI_DESA_DATA_CONTRACT.md`)

### 2026-09-05 — Audit Population Baseline

[x] Audit migration village_populations
[x] Audit migration village_population_stats
[x] Audit migration village_hamlets
[x] Audit migration village_household_welfares
[x] Audit StatisticsService

[x] village_populations = sumber populasi tahunan
[x] village_hamlets = master dusun
[x] household_welfares = sumber analisis desil
[x] rasio gender = calculated
[!] population_stats belum terintegrasi ke StatisticsService
[!] availableYears belum membaca population_stats
[!] belum ada unified service untuk seluruh Infografis

[x] Audit HomeController
[x] Audit route /infografis
[x] Audit Blade Infografis
[x] Audit Admin CRUD
[x] Audit tests
[x] Data Inventory final
[x] Data Contract final

### 2026-09-05 — Audit Route, Controller, and Blade Infografis

**Completed**

- [x] Traced `GET /infografis` through `identifyVillage`, module middleware, `HomeController::infografis`, Eloquent queries, and Blade.
- [x] Confirmed public `village_id` and `is_published` filtering for assets, population, population statistics, APBDes, and infographic indicators.
- [x] Mapped every rendered UI section and identified supplied-but-unused APBDes and governance variables.
- [x] Created preliminary inventory and public data contract in `docs/INFORMASI_DESA_DATA_CONTRACT.md`.
- [x] Identified no existing clean source for population multidimensions, disease aggregates, or SDGs scores; no migration created.

**In Progress**

- None. Phase 0 audit is closed; do not start Phase 1 until the completed contract is reviewed.

**Pending**

- [x] Finalized the Phase 0 data contract and inventory; no schema work was authorized.
- [ ] Begin Phase 1 tab navigation only after this completed gate is reviewed.

**Blocked**

- [-] No schema work is authorized until the relevant later-phase dataset contract is approved.

**Findings**

- Controller aggregation and Blade-local population calculations must move to the planned shared service payload in Phase 9; this audit makes no production-code change.
- The current population year selector is based only on `village_populations`, so a published category-only year cannot be selected.
- `VillagePopulationStat` is suitable for one-dimensional categories only. `VillageHouseholdWelfare` remains limited to welfare/desil analysis and cannot become the public population source.
- Legacy subdomain lookup remains in `IdentifyVillage`; it needs a separate dependency audit before removal because the application is single-village by policy.
- Admin population and population-stat CRUD use legacy `Village::first()` and population-stat rows lack business-key duplicate validation; both are documented refactor/validation candidates, not Phase 0 changes.
- No dedicated feature test exercises `/infografis`; related CRUD, desil, and public-statistics tests passed, but direct Infografis coverage is pending implementation work.

### 2026-09-05 — Phase 1 Refactor Tab Navigation

**Completed**

- [x] Normalized `penduduk` to `kependudukan`; `lainnya` and unknown tabs safely fall back to `kependudukan`.
- [x] Replaced the generic tab with eight domain tabs; existing Aset and Kependudukan functionality remains in place.
- [x] Added simple planned states for unimplemented domains without synthetic statistics.
- [x] Added focused navigation coverage in `InfographicsNavigationTest`.

**In Progress**

- None. Phase 1 is complete.

**Pending**

- [ ] Phase 2 — Kependudukan.

**Blocked**

- [-] No new population dataset schema is authorized until its Phase 2 contract is approved.

### 2026-09-05 — Phase 2A Kependudukan Summary & Existing Categories

**Completed**

- [x] Menampilkan snapshot total, laki-laki, perempuan, KK, dan rasio jenis kelamin dari `village_populations`.
- [x] Menampilkan agama, pendidikan, pekerjaan, dan kelompok umur dari `village_population_stats` pada tahun snapshot yang sama.
- [x] Menggabungkan tahun published dari kedua source untuk filter Kependudukan.
- [x] Menambahkan empty state per kategori dan rasio aman saat perempuan bernilai nol.
- [x] Menambahkan `InfographicsPopulationTest` (2 test) dan menjalankan test navigasi terkait.

**In Progress**

- [~] Phase 2 tetap berjalan; hanya sub-phase 2A yang selesai.

**Pending**

- [ ] Phase 2C — implementasi schema dan CRUD data kependudukan multidimensi.

**Blocked**

- [-] Dusun × gender, kewarganegaraan × gender, kepala keluarga × gender, dan suku/etnis masih memerlukan source terstruktur yang disetujui.

### 2026-09-05 — Phase 2B Multidimensional Population Data Contract & Schema

**Completed**

- [x] Memilih satu tabel demografi penduduk terstruktur untuk dusun, kewarganegaraan, dan etnis.
- [x] Menetapkan kepala keluarga menurut gender sebagai kategori satu dimensi pada statistik penduduk existing.
- [x] Mendokumentasikan key unik, metadata publikasi, dan warning kualitas data non-blocking.

**In Progress**

- [~] Phase 2 tetap berjalan; Phase 2C siap diimplementasikan.

**Pending**

- [x] Phase 2C — Schema Implementation & Admin CRUD.

**Blocked**

- [-] Tidak ada.

### 2026-09-05 — Phase 2C Schema Implementation & Admin CRUD

**Completed**

- [x] Menambahkan `village_population_demographics` untuk agregat banjar, kewarganegaraan, dan etnis menurut gender.
- [x] Menetapkan kunci unik `village_id + year + dimension + segment_key + gender`; banjar selalu menggunakan `segment_key=hamlet:{id}`.
- [x] Menambahkan Form Request, resource CRUD admin `admin.village-population-demographics.*`, relasi Village/Banjar, dan navigasi admin.
- [x] Menambahkan kategori `kepala_keluarga_gender` pada `VillagePopulationStat` tanpa memakai data kesejahteraan rumah tangga.
- [x] Menambahkan test CRUD/validasi terfokus.

**In Progress**

- [~] Phase 2 tetap berjalan; public rendering selesai pada Phase 2D, sedangkan chart tambahan, ekspor, dan service tetap di luar scope.

**Pending**

- [ ] Phase 2E — Population QA & Consistency.

**Blocked**

- [-] Tidak ada.

### 2026-09-05 — Phase 2D Public Multidimensional Population UI

**Completed**

- [x] Menampilkan Banjar, kewarganegaraan, kepala keluarga menurut gender, dan suku/etnis dari sumber agregat published pada tahun snapshot yang sama.
- [x] Menambahkan empty state mandiri serta warning netral ketika jumlah sumber belum sama dengan ringkasan penduduk.
- [x] Menambahkan test publik untuk scope desa/tahun/publish, label manusiawi, warning, dan batas metadata internal.

**In Progress**

- [~] Phase 2 tetap berjalan; QA konsistensi lintas sumber menjadi gate berikutnya.

**Pending**

- [ ] Phase 2E — Population QA & Consistency.

**Blocked**

- [-] Tidak ada.

### 2026-09-05 — Phase 2E Population QA & Consistency

**Completed**

- [x] Memverifikasi integrasi sembilan subsection kependudukan pada snapshot year yang sama tanpa fallback lintas tahun.
- [x] Memverifikasi publication state, isolasi desa, isolasi kategori/dimensi, empty state mandiri, dan warning kualitas data non-blocking.
- [x] Menjalankan regresi public navigation, population flow, serta CRUD demografi terfokus.

**In Progress**

- [x] Tidak ada.

**Pending**

- [x] Phase 3 — Geografi & Iklim.

**Blocked**

- [-] Tidak ada.

### 2026-09-05 — Phase 3A Geografi & Iklim Data Source Audit & Contract

**Completed**

- [x] Mengonfirmasi `villages.area_km2` sebagai ringkasan luas current dan `village_land_use_areas` sebagai rincian penggunaan lahan per tahun/unit.
- [x] Mengonfirmasi count Banjar aktif sebagai current master, serta latitude/longitude dan GeoJSON boundary sebagai konfigurasi lokasi terstruktur bila tersedia.
- [x] Menetapkan `village_infographic_items` kategori `geografi_iklim` untuk indikator iklim/elevasi scalar dengan year, unit, source, dan notes.
- [x] Mendokumentasikan gap batas kardinal serta iklim kompleks, dan memutuskan migration tidak diperlukan.

**In Progress**

- [x] Tidak ada.

**Pending**

- [ ] Phase 4 — Infrastruktur.

**Blocked**

- [-] Tidak ada.

### 2026-09-05 — Phase 3B Geografi & Iklim Implementation

**Completed**

- [x] Menambahkan tab publik Geografi & Iklim dengan ringkasan luas wilayah dan jumlah Banjar aktif, rincian penggunaan lahan, lokasi koordinat, serta indikator iklim scalar.
- [x] Menerapkan isolasi desa/publikasi dan resolusi tahun tanpa mencampurkan snapshot tahunan; indikator iklim current/general tetap dapat tampil bersama tahun yang dipilih/terbaru.
- [x] Menjaga empty state per section, tidak merender GeoJSON boundary mentah, dan tidak mengekspos notes internal.
- [x] Menjalankan test fitur geografi serta regresi navigasi terfokus.

**In Progress**

- [x] Tidak ada.

**Pending**

- [ ] Phase 4 — Infrastruktur.

**Blocked**

- [-] Tidak ada.

### 2026-09-05 — Phase 4 Infrastruktur

**Completed**

- [x] Menetapkan `village_assets.type=pendidikan`, `kesehatan`, dan `tempat_ibadah` sebagai klasifikasi eksplisit untuk ringkasan Infrastruktur.
- [x] Menambahkan tipe `tempat_ibadah` pada asset CRUD dan validasi server-side tanpa membuat tabel atau CRUD Infrastruktur baru.
- [x] Menambahkan ringkasan serta detail publik per kategori dengan publication/current-village scope dan empty state mandiri.
- [x] Menjalankan tests Infrastruktur, navigasi, dan klasifikasi asset terfokus.

**In Progress**

- [x] Tidak ada.

**Pending**

- [ ] Phase 5 — Ekonomi.

**Blocked**

- [-] Tidak ada.

### 2026-09-05 — Phase 5A Ekonomi Data Source Audit & Contract

**Completed**

- [x] Menetapkan fasilitas ekonomi current dari aset published desa saat ini dengan tipe eksplisit `umkm` dan `pasar`.
- [x] Menetapkan JPS per jenis dan koperasi per jenis sebagai indikator aggregate tahunan pada `village_infographic_items`, masing-masing dengan kategori planned `ekonomi_jps` dan `ekonomi_koperasi`.
- [x] Menolak penggunaan data desil/kesejahteraan rumah tangga sebagai sumber JPS publik dan mencegah dua primary source untuk koperasi.
- [x] Memutuskan migration tidak diperlukan; Phase 5B cukup menambah controlled category/validation dan implementasi public query/UI.

**In Progress**

- [x] Tidak ada.

**Pending**

- [ ] Phase 6 — Pemerintahan Desa.

**Blocked**

- [-] Tidak ada.

### 2026-09-05 — Phase 5B Ekonomi Implementation

**Completed**

- [x] Menambahkan kategori terkontrol `ekonomi_jps` dan `ekonomi_koperasi`, dengan validasi nilai numerik/tahun dan normalisasi unit `KK`/`unit` pada CRUD indikator existing.
- [x] Menambahkan tab publik Ekonomi untuk aset published `umkm`/`pasar`, JPS tahunan, dan koperasi tahunan dari primary source masing-masing.
- [x] Menerapkan satu resolved economic year bersama; section tanpa data pada tahun tersebut menampilkan empty state tanpa fallback lintas tahun.
- [x] Menjalankan tests Ekonomi, navigasi, dan CRUD indikator terfokus.

**In Progress**

- [x] Tidak ada.

**Pending**

- [ ] Phase 6 — Pemerintahan Desa.

**Blocked**

- [-] Tidak ada.

### 2026-09-05 — Phase 6 Pemerintahan Desa

**Completed**

- [x] Menambahkan ringkasan dan daftar perangkat desa dari master `village_officials` yang dipublikasikan, dengan hanya nama dan jabatan pada payload publik.
- [x] Menambahkan ringkasan APB Desa dari item published pada satu tahun fiskal dengan pendapatan, belanja, pembiayaan, dan surplus/defisit terhitung.
- [x] Menambahkan jumlah serta daftar produk hukum dari regulasi published `Announcement::TYPE_PERATURAN`.
- [x] Menjalankan tests Pemerintahan dan regresi navigasi terfokus.

**In Progress**

- [x] Tidak ada.

**Pending**

- [ ] Phase 7 — Kesehatan.

**Blocked**

- [-] Tidak ada.

### 2026-09-05 — Phase 7A Kesehatan Data Source Audit & Contract

**Completed**

- [x] Mengaudit source kesehatan: tidak ada model/tabel penyakit, penderita, morbiditas, atau statistik kesehatan terdedikasi; aset kesehatan hanya registri fasilitas.
- [x] Menetapkan `village_infographic_items` sebagai primary source agregat per jenis penyakit/tahun dengan planned controlled category `kesehatan_penyakit`.
- [x] Menetapkan `year` wajib per kategori, tanpa pencampuran atau fallback lintas tahun; `kasus` adalah unit canonical kecuali sumber membuktikan hitungan orang unik.
- [x] Mendokumentasikan batas PII, jalur admin CRUD existing untuk Phase 7B, pemisahan dari `kesehatan_sosial`, dan keputusan migration tidak diperlukan.

**In Progress**

- [x] Phase 7A selesai.

**Pending**

- [ ] Phase 7B — Kesehatan Implementation.

**Blocked**

- [-] Tidak ada.

### 2026-09-06 — Phase 7B Kesehatan Implementation

**Completed**

- [x] Menambahkan category terkontrol `kesehatan_penyakit`, validasi agregat tahunan bernilai non-negatif, dan unit default `kasus` dengan opsi `orang` untuk sumber yang menjamin orang unik.
- [x] Menambahkan tab publik Kesehatan dari satu source penyakit published/current-village dengan resolved year tunggal, tanpa fallback atau pencampuran lintas tahun.
- [x] Menambahkan ringkasan aman, tabel jenis penyakit/jumlah/unit, empty state mandiri, dan tanpa notes atau metadata internal pada payload publik.
- [x] Menambahkan tests kesehatan, navigasi, dan CRUD indikator terfokus.

**In Progress**

- [x] Tidak ada.

**Pending**

- [ ] Phase 8 — SDGs Desa.

**Blocked**

- [-] Tidak ada.

### 2026-09-06 — Phase 8A SDGs Desa Data Source & Schema Audit

**Completed**

- [x] Tidak menemukan source/model SDGs dedicated; menolak `VillageInfographicItem` karena tidak dapat menjamin identitas dan uniqueness Goal 1–18.
- [x] Menetapkan proposed parent snapshot `village_sdgs_scores` dan child `village_sdgs_goal_scores`, termasuk unique village/year serta unique snapshot/goal number.
- [x] Menetapkan official overall score tidak boleh ditimpa average Goal; average hanya quality check bila seluruh 18 Goal tersedia.
- [x] Mendokumentasikan source metadata parent, snapshot tahunan published/current-village, partial-data behavior, dan `sdgs.goal_scores` sebagai satu source untuk grid serta bar chart mendatang.
- [x] Memutuskan migration diperlukan dan memecah langkah berikutnya menjadi Phase 8B schema/admin lalu Phase 8C public UI.

**In Progress**

- [x] Phase 8A selesai.

**Pending**

- [ ] Phase 8B — SDGs Schema/Admin.
- [ ] Phase 8C — SDGs Public UI.

**Blocked**

- [-] Tidak ada.

### 2026-09-06 — Phase 8B SDGs Schema/Admin

**Completed**

- [x] Menambahkan schema parent `village_sdgs_scores` dan child `village_sdgs_goal_scores` dengan FK cascade serta unique village/year dan snapshot/goal number.
- [x] Menambahkan mapping terkontrol Goal 1–18, model relationship/casts, dan helper average yang tidak pernah menimpa skor resmi.
- [x] Menambahkan CRUD admin snapshot dengan source, publication gate parent, transaction store/update, serta input Goal partial yang menghapus child saat dikosongkan.
- [x] Menerapkan validation server-side untuk skor numerik non-negatif, Goal 1–18, duplicate year, dan isolasi desa pada edit/update/delete.
- [x] Menjalankan feature test SDGs admin terfokus.

**In Progress**

- [x] Tidak ada.

**Pending**

- [ ] Phase 8C — SDGs Public UI.

**Blocked**

- [-] Tidak ada.

### 2026-09-06 — Phase 8C SDGs Public UI

**Completed**

- [x] Menambahkan resolver snapshot SDGs tahunan published/current-village dengan pilihan tahun dari snapshot published dan tanpa fallback saat tahun eksplisit kosong.
- [x] Menampilkan skor snapshot, tahun, serta sumber opsional dari parent snapshot tanpa menggantinya dengan average Goal.
- [x] Menambahkan grid 18 Goal dan bar chart responsive dari satu normalized `sdgs.goal_scores` dataset; Goal kosong tetap unavailable dan tidak menjadi bar nol.
- [x] Menggunakan ulang Chart.js yang sudah dipakai halaman infografis, dengan skala otomatis dan tooltip nama Goal lengkap.
- [x] Menjalankan tests SDGs publik dan regresi navigasi terfokus.

**In Progress**

- [x] Tidak ada.

**Pending**

- [x] Phase 9 — Unified VillageInformationService (completed in the current Phase 9 entry).

**Blocked**

- [-] Tidak ada.

### 2026-09-06 — Phase 8D Official SDGs Desa Calculation Standard Audit

**Completed**

- [x] Mengaudit SID Kemendesa, JDIH Kemendesa, dan halaman SDGs resmi Denpasar tanpa mencampurkan IDM.
- [x] Mendokumentasikan ketidaksesuaian versi: SID publik/kerangka historis 18 Goal versus Permendesa 13/2025 yang mendefinisikan 17 tujuan dan metadata indikator terkelola.
- [x] Memetakan kandidat sumber Webdesku Phase 2–8 untuk setiap Goal serta gap indikator, denominator, normalisasi, bobot, dan agregasi.
- [x] Mempertahankan skor manual yang ada tanpa perubahan, dan memisahkannya secara kontraktual dari `calculated_score` dan `official_score` yang berprovenance.
- [x] Menetapkan bahwa migration tambahan akan diperlukan setelah kontrak indikator disetujui; tidak ada migration, UI, formula, atau perhitungan yang dibuat pada Phase 8D.

**In Progress**

- [x] Tidak ada.

**Pending**

- [x] Phase 8E — Missing Indicator Data Model (completed in the later Phase 8E entry).

**Blocked**

- [-] Kalkulasi skor resmi sengaja belum dapat dimulai sampai rumus/metadata versi otoritatif dan input formula-ready tersedia.

### 2026-09-06 — Phase 8E SDGs Missing Indicator Data Model & Provenance Design

**Completed**

- [x] Mendesain standard SDGs terversi, catalogue Goal per standard, indicator definition, semantic source mapping, dan annual indicator value tanpa membuat schema fisik.
- [x] Menetapkan strict year semantics, status sumber/perhitungan, lineage snapshot, factual completeness, serta immutability calculation run.
- [x] Memisahkan `OFFICIAL_IMPORT`, `CALCULATED`, dan `LEGACY_UNVERIFIED`; skor SDGs lama dipertahankan sebagai legacy sampai provenance diverifikasi.
- [x] Mendesain compatibility 17 versus 18 Goal melalui standard-goal identity, bukan range `goal_number` global, dan menetapkan migration order Phase 8F.
- [x] Menegaskan tidak ada formula spekulatif, proxy indicator, zero-fill, migration, UI, import, atau calculation pada Phase 8E.

**In Progress**

- [x] Tidak ada.

**Pending**

- [ ] Phase 8F — SDGs Versioned Indicator & Provenance Schema.

**Blocked**

- [-] Kalkulasi skor resmi tetap tidak aman sampai metadata/formula otoritatif dan input formula-ready disetujui.

### 2026-09-06 — Phase 8F.1 SDGs Versioned Standard, Goals & Indicators Schema

**Completed**

- [x] Menambahkan migration additive `sdgs_standards`, `sdgs_standard_goals`, dan `sdgs_indicators` tanpa mengubah tabel atau nilai skor SDGs legacy.
- [x] Menambahkan model/relasi reference metadata, unique key standard/Goal/indicator, dan metadata status default `INCOMPLETE` tanpa seed standar, Goal, indikator, formula, atau bobot.
- [x] Menolak pada model layer indikator yang memasangkan standard dengan Goal dari standard berbeda; tidak menambah trigger atau formula.
- [x] Menjalankan test schema terfokus, regresi admin/public SDGs legacy, Pint terfokus, dan pemeriksaan whitespace Git.

**In Progress**

- [ ] Phase 8F.2 — SDGs Source Mapping & Indicator Values.

**Pending**

- [ ] Phase 8F.3 — SDGs Calculation Run & Score Provenance.
- [ ] Phase 8F.4 — Legacy Score Compatibility.

**Blocked**

- [-] Kalkulasi skor resmi tetap tidak aman sampai formula dan metadata otoritatif tersedia.

### 2026-09-06 — Phase 8F.2 SDGs Source Mapping & Indicator Values

**Completed**

- [x] Menambahkan migration additive mapping indikator-ke-source semantik dan nilai indikator tahunan dengan FK, unique annual value, status, serta lineage JSON.
- [x] Menambahkan registry `SdgsSourceKeys` dari semantic source keys yang sudah didukung Data Contract; tidak ada key, mapping, value, formula, atau metadata resmi yang di-seed.
- [x] Menambahkan model guard untuk source key dan controlled status; nol tetap nilai faktual, sedangkan missing direpresentasikan status dan `NULL`.
- [x] Menjaga domain source mentah, skor legacy, admin/public UI, dan calculation layer tanpa perubahan; lineage hanya aggregate/non-PII.
- [x] Menjalankan test mapping/value terfokus, regresi schema/legacy SDGs, Pint terfokus, dan pemeriksaan whitespace Git.

**In Progress**

- [ ] Phase 8F.3 — SDGs Calculation Runs & Score Provenance.

**Pending**

- [ ] Phase 8F.4 — Legacy Score Compatibility.

**Blocked**

- [-] Kalkulasi skor resmi tetap tidak aman sampai formula dan metadata otoritatif tersedia.

### 2026-09-07 — Phase 8F.3 SDGs Calculation Runs & Score Provenance

**Completed**

- [x] Menambahkan calculation-run header additive dengan status teknis, completeness, relasi village/standard/year, serta snapshot hasil dan sumber yang hanya boleh berisi aggregate non-PII.
- [x] Menambahkan `score_mode` dan field provenance additive pada snapshot skor SDGs lama tanpa mengubah nilai parent atau child Goal; default database mempertahankan legacy sebagai `LEGACY_UNVERIFIED`.
- [x] Menegakkan authority/reference bagi `OFFICIAL_IMPORT`, dan completed run yang cocok desa/tahun/standard bagi `CALCULATED`; tidak ada formula atau pembentukan skor otomatis.
- [x] Membuat completed run immutable, menetralkan label publik/admin yang sebelumnya menyebut semua snapshot sebagai resmi, dan menjalankan test provenance serta regresi SDGs terfokus.

**In Progress**

- [x] Tidak ada.

**Pending**

- [ ] Phase 8F.4 — Legacy Backfill & Admin Provenance Workflow.

**Blocked**

- [-] Kalkulasi skor resmi tetap tidak aman sampai formula dan metadata otoritatif tersedia.

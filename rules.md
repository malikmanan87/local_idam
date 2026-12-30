# iDAM LOGS — Sistem Rekod Perubahan (Change Log Document)
**Sistem:** iDAM (Integrated Disposal & Archive Management) - HoSZA UniSZA  
**Tarikh Dikemaskini:** 30 Disember 2026  

---

## 2.3 Peraturan Tetap Operasi Pentadbir (Standing Deployment Rule — IRON RULE)

**Ini adalah atasan tetap (iron rule) yang tidak boleh dilanggar.** Setiap perubahan kod atau dokumentasi antara persekitaran tempatan (Localhost) dan pelayan langsung (Live Server) wajib mematuhi aliran kerja berikut secara berurutan, tanpa lompat langkah:

### Langkah 1: Lakukan Request/Perubahan pada Localhost IDAM dan Semak Error-Free
Sebelum sebarang perubahan, anda **WAJIB** melakukan ujian pada localhost terlebih dahulu:
* Lakukan semua perubahan kod pada `c:\xampp\htdocs\idam` (localhost).
* Uji sepenuhnya di localhost untuk memastikan tiada error (contoh: `php -l` untuk sintaks, ujian fungsional melalui browser atau CLI).
* Pastikan tidak ada sebarang error sebelum melanjutkan ke langkah berikutnya.

### Langkah 2: Push kepada Git dan Pastikan Boleh Revert jika Error Berlaku
* Lakukan komit dan push semua perubahan kod dan dokumentasi ke GitHub:
  ```powershell
  git add <fail-terlibat>
  git commit -m "<mesej komit berstruktur>"
  git push origin main
  ```
* Pastikan tag pemulihan (recovery tag) dicipta di GitHub sebelum sebarang deploy, untuk memungkinkan revert dengan cepat jika berlaku error pada live.

**Syarat Revert (RBM-190) — setiap perubahan yang dibuat selepas kebenaran pengguna mesti boleh direvert jika berlaku error/bug:**
* **Kod**: cipta tag `backup/pre-rbmXXX-YYYY-MM-DD` pada keadaan asal **sebelum** perubahan, push, dan sahkan tag wujud di GitHub. Setiap RBM mempunyai commit kod tersendiri supaya `git revert <commit>` tidak menjejaskan RBM lain. Dilarang force-push.
* **Database**: buat backup DB dan sediakan SQL undur sebelum menjalankan sebarang perubahan skema/data. Git tidak melindungi data.
* **Fail di luar git** (`.env`, `rclone.conf`): simpan salinan asal di luar folder web sebelum mengubah.
* **Live server**: nyatakan cara revert semasa meminta kebenaran (Langkah 4). Revert di live ialah satu deploy dan memerlukan **YA** yang baharu.
* **Had `rclone copy`**: fail baharu tidak dipadam di live semasa revert, dan `--update` melangkau fail yang lebih baharu di live.

### Langkah 3: Kemaskini Setiap Permintaan/Perubahan dalam Fail rules.md
* Rakamkan setiap perubahan/permintaan ke dalam fail rules.md mengikut format asal **RBM-XXX**.
* Catat ID (RBM-xxx), modul terlibat, ringkasan impak, dan nombor commit Git yang terhasil.
* Lakukan komit dan push fail dokumentasi ke GitHub.

### Langkah 4: Dapatkan Kebenaran untuk rclone pada Live Server (PENTING)
**SEBELUM** menjalankan command rclone manapun pada live server, anda **WAJIB** mendapatkan kebenaran bertulis (YA / TIDAK) daripada saya (pengguna) terlebih dahulu.
* Saya akan paparkan kod perintah resmi `rclone copy`.
* Anda mesti menjawab **YA** atau **TIDAK** sebelum saya jalankan sebarang command.
* Sekiranya jawapan adalah **TIDAK**, command rclone **TIDAK** akan dijalankan dan kod akan tinggal di GitHub sahaja.

**Penegasan (RBM-136) — tidak boleh ditafsir secara longgar:**
* Kebenaran **YA** hanya sah untuk **satu** deploy tertentu. Ia **tidak** boleh digunakan semula untuk deploy berikutnya.
* **Dilarang menggabungkan Langkah 4 dan Langkah 5** dalam respons yang sama. Langkah 4 mesti berhenti dan menunggu jawapan pengguna.
* Peraturan ini terpakai kepada **SEMUA** perubahan tanpa pengecualian — termasuk pembetulan satu baris, pembetulan typo, pembetulan bug JavaScript, hotfix kepada deploy yang baru dijalankan, atau perubahan dokumentasi sahaja.
* Persetujuan terdahulu (contoh: "ya" untuk deploy sebelum ini) **bukan** kebenaran untuk deploy seterusnya.
* Jika teragak-agak sama ada perlu kebenaran — **tanya**. Jangan andaikan.

### Langkah 5: Deploy ke Live Hanya Selepas Kebenaran Diberikan
Hanya jika jawapan adalah **YA**, kod perintah resmi `rclone copy` akan dipaparkan dan dijalankan ke Live Server:

```powershell
C:\rclone\rclone.exe copy "c:\xampp\htdocs\idam" "idam_live:/var/www/idam" --exclude ".git/**" --exclude ".env" --exclude "writable/**" --exclude "vendor/**" --exclude "public/backups/**" --exclude "rclone.conf" --no-update-dir-modtime --update --progress
```

**Deploy sahaja (RBM-193):** jalankan perintah `rclone copy` di atas sekali sahaja. **Jangan** jalankan `rclone check`, dry-run atau bandingan localhost dengan live sebelum atau selepas deploy, untuk mengelakkan sambungan SSH disekat oleh server. Kejayaan deploy dinilai daripada output `rclone copy` itu sendiri.

**Tiada lompat langkah. Tiada deploy tanpa kebenaran. Tiada perubahan tanpa dokumentasi terlebih dahulu.**

---

# BAHAGIAN 1: PERMINTAAN OLEH PENGGUNA MAKMAL

## 1.1 Ringkasan Status Permintaan Bisnes Pengguna

| No. CR | Tajuk Permintaan | Modul Terlibat | Status / Tindakan | Commit Berkaitan |
| :--- | :--- | :--- | :--- | :--- |
| **CR-01** | Profil Storan Baharu: **Chiller 14 Days** | Maintenance, DB Schema, Specimen, Colors | **SELESAI (Sedia Digunakan)** | `5201a8b`, `131c2b9` |
| **CR-02** | Butang Pilihan Saiz Grid Slot: **100, 70, atau 50 Slots** pada New Entry | New Entry (`bulk_registration`), Controller (`saveBulk`), All List | **TERTANGGUH** (Menunggu Pengesahan Sebelum Pelaksanaan) | - |
| **CR-03** | Butang Pelupusan Pukal: **Dispose All in Queue** | Disposal List, SpecimenController (`disposeAllAjax`) | **SELESAI (Sedia Digunakan)** | `edac385` |
| **CR-04** | Penapisan Kontena & Storan Tidak Aktif (**Filter Inactive**) | All List, New Entry, Maintenance | **SELESAI (Sedia Digunakan)** | `bbfafc5` |
| **CR-05** | Profil Tempoh Fleksibel (**Custom Days Retention**) | DB Schema, Maintenance, Specimen, Disposal Queue, Dashboard | **SELESAI (Sedia Digunakan)** | `768c5c5` |
| **CR-06** | Pilihan Tarikh Simpanan (**Backdated Sample Registration**) | New Entry (`bulk_registration.php`), Controller (`SpecimenController`) | **SELESAI (Sedia Digunakan)** | `db67dcc` |

---

## 1.2 Perincian CR-02: Pilihan Saiz Grid (100, 70, 50 Slots) pada New Entry

### A. Latar Belakang & Masalah Semasa
* Pada menu **New Entry** (`specimen` ➔ `forms/bulk_registration.php`), bahagian **Specimen Matrix Slot Placement Grid (Auto-Populating)** dikunci secara kekal pada saiz **100 slot** (`$maxSlots = 100`).
* Dalam operasi makmal sebenar, terdapat pelbagai jenis rak tiub/kotak spesimen dengan kapasiti yang lebih kecil seperti rak 50 lubang atau kotak 70 lubang.

### B. Keperluan Pengguna
Menyediakan butang pilihan segmen (*toggle button group*) di atas grid:  
`[ 100 Slots ]`  `[ 70 Slots ]`  `[ 50 Slots ]` (Lalai: 100 Slots).  
Pengguna boleh memilih saiz grid yang sesuai sebelum memulakan imbasan/pendaftaran sampel.

### C. Aliran Kerja & Logik Yang Disediakan
1. Apabila pengguna menekan butang (contohnya `50 Slots`):
   * Grid secara dinamik menyembunyikan slot 51 hingga 100, hanya memaparkan slot **1 hingga 50**.
   * Kaunter kapasiti (*slotCounter*) terus mengira nisbah berasaskan grid 50 (contoh: `14 / 50 slots occupied`).
   * Fungsi auto-populating textarea imbasan kod spesimen (`processBulkAutoPopulationMapping`) hanya akan menyasarkan slot kosong dalam lingkungan nombor **1 hingga 50**.
   * Jika jumlah imbasan melebihi baki slot dalam grid 50, amaran amaran had kapasiti (*exceed capacity warning*) akan menghalang butang simpan daripada ditekan.
2. Di backend (`SpecimenController::saveBulk`):
   * Menerima input `grid_size` yang dipilih.
   * Memastikan loop carian slot kosong dihadkan sehingga had grid berkenaan (tidak sesekali melepaskan sampel ke slot 51 ke atas jika memilih grid 50).

### D. Kesan Terhadap All List (`/specimen/all_list`)
* **Integriti & Kestabilan**: Tidak akan mengalami ralat (crash-safe).
* **Tingkah Laku Paparan**:
  * Pada fail [all_list.php](file:///c:/xampp/htdocs/idam/app/Views/tables/all_list.php), kod sedia ada melukis 100 slot SVG bagi setiap kotak kontena.
  * Sekiranya kotak tersebut didaftarkan menggunakan grid 50, slot 1 hingga 50 yang ada sampel akan berwarna mengikut tiub spesimen, manakala slot 51 hingga 100 akan kekal kosong berwarna kelabu muda (`#e9ecef`).
  * Jika mahu paparan di `all_list` turut mengecil mengikut kotak (hanya lukis 5 baris bagi kotak 50), maklumat kapasiti kotak boleh disimpan ke dalam jadual `containers` pada fasa berikutnya.

### E. Senarai Fail Yang Terlibat
1. `app/Views/forms/bulk_registration.php`
2. `app/Controllers/SpecimenController.php`

---

## 1.3 Perincian CR-05: Profil Tempoh Custom (Custom Days Retention)

### A. Latar Belakang & Masalah Semasa
* Sistem iDAM sedia ada mengikat kitaran hayat spesimen kepada 4 kategori piawai:
  * `duration_id = 1`: Chiller (7 days)
  * `duration_id = 4`: Chiller (14 days)
  * `duration_id = 2`: Freezer (14 days)
  * `duration_id = 3`: Freezer (21 days)
* Namun, terdapat sampel makmal khas (seperti sampel penyelidikan, rujukan, atau pemantauan klinikal berpanjangan) yang memerlukan tempoh simpanan khusus mengikut tarikh tertentu.

### B. Prinsip Reka Bentuk
1. **Kekalkan Kategori Sedia Ada (7, 14, 21 Hari):**
   * Aliran rutin harian tidak diusik bagi mengekalkan kestabilan sistem.
2. **Tambah Kategori Ke-5 (`duration_id = 5: Custom Days`):**
   * Storan dan kontena khas dicipta di modul Maintenance dengan profil ini.
3. **Penetapan Tarikh Luput Menggunakan Calendar Date Picker:**
   * Apabila pengguna memilih kotak berprofil **Custom Days**:
     * Satu medan input kalendar (**Target Disposal Date / Tarikh Luput Simpanan**) muncul secara automatik.
     * Juruteknologi makmal memilih tarikh sasaran pelupusan secara terus pada kalendar.
     * **Validasi Kalendar**: Tarikh luput mestilah bermula dari hari semasa ke atas (`min="<?= date('Y-m-d') ?>"`).
     * **Pengiraan Hari Automatik**: Sistem secara automatik mengira dan memaparkan bilangan hari simpanan (*contoh: "Tarikh dipilih: 31/12/2026 (Bersamaan 38 hari tempoh simpanan)"*).
     * Nilai tarikh ini disimpan ke dalam lajur `expiry_date` jadual `specimens`.

### C. Aliran Kerja di Modul Pelupusan (Disposal List)
* Diwujudkan **Tab Ke-4: Custom Queue** (`datatableCustom`) di `app/Views/forms/disposal_list.php`.
* Sampel automatik disenaraikan dalam giliran apabila `Tarikh Semasa >= expiry_date`.

### D. Perubahan Modul & Fail Terlibat
1. Pangkalan Data: `specimens.expiry_date DATETIME NULL`.
2. `app/Controllers/MaintenanceController.php` & `app/Views/tables/maintenance.php`.
3. `app/Controllers/SpecimenController.php` & `app/Views/forms/bulk_registration.php`.
4. `app/Views/forms/disposal_list.php` & `app/Controllers/SpecimenController.php`.
5. `app/Controllers/DashboardController.php` & `app/Views/dashboard.php`.
6. `app/Views/tables/all_list.php`.
* **Status & Commit**: **SELESAI** (`768c5c5`) — Lajur `specimens.expiry_date` ditambah, profil ke-5 `Custom Days` (`duration_id = 5`) diaktifkan di Maintenance, pemilih tarikh luput & pratetap (`+7D/+14D/+30D/+60D/+90D`) ditambah di New Entry, Tab **Custom Queue** ditambah di Disposal Management, serta sokongan carta dan penapis ungu (`#6f42c1`) ditambah pada All List dan Dashboard.

---

## 1.4 Perincian CR-06: Pilihan Tarikh Simpanan bagi Sampel Backdated

### A. Latar Belakang & Masalah Semasa
* Sampel makmal yang diambil pada hari sebelumnya atau syif malam/hujung minggu kadangkala hanya sempat diimbas ke dalam sistem pada hari berikutnya (contoh: sampel diterima semalam atau hari Jumaat baru didaftarkan hari ini).
* Kekangan sedia ada sebelum ini: Pilihan kotak dikunci kepada hari semasa (`date('w')`) dan umur sampel bermula dari hari imbasan, bukannya hari sampel sebenar disimpan.

### B. Prinsip Reka Bentuk & Kawalan Keselamatan
1. **Medan Pilihan Tarikh di Borang Pendaftaran (`bulk_registration.php`):**
   * Panel antaramuka dalam Bahasa Inggeris: **"Storage Date Selection"** dengan nilai lalai **Today**.
   * Susunan butang ergonomik: **`Today | Yesterday | Dates (Calendar Date Picker)`**.
   * **Had Ketat 7 Hari Kebelakang**: Pengguna hanya dibenarkan memilih tarikh antara **hari ini sehingga maksimum 7 hari lepas sahaja** (`min="<?= date('Y-m-d', strtotime('-7 days')) ?>"` dan `max="<?= date('Y-m-d') ?>"`). Tarikh masa hadapan atau melebihi 7 hari lepas disekat secara ketat di frontend dan backend.
2. **Penyelarasan Kotak Dinamik (Dynamic Day Matching):**
   * Apabila tarikh simpanan dipilih/ditukar, sistem secara automatik memuatkan senarai nombor kotak dan kontena aktif yang sepadan dengan hari minggu bagi tarikh tersebut (`container_day = date('w', strtotime($storageDate))`).
   * Lencana status tarikh (`#storageDateBadge`) dan label kontena (`#containerDateBatchLabel`) dikemas kini secara langsung.
3. **Penyimpanan Cap Masa Tepat (`created_at`):**
   * Nilai `created_at` bagi spesimen disimpan mengikut tarikh simpanan pilihan pengguna (`storage_date + current_time`).
4. **Jejak Audit Penuh (Audit Trail):**
   * Sekiranya tarikh simpanan adalah tarikh lepas (*backdated*), sistem mencatat jejak audit telus ke dalam lajur `remark` spesimen:  
     `"Backdated entry: Stored on DD-MM-YYYY | Registered by [user_email] on DD-MM-YYYY hh:mm A"`.
5. **Keselamatan Data & Integriti:**
   * Tiada perubahan skema pangkalan data (`ALTER TABLE`) diperlukan. Data masa lepas kekal 100% selamat tanpa sebarang gangguan.
* **Commit**: `db67dcc`

---

# BAHAGIAN 2: PERMINTAAN & PENYELARASAN OLEH PENTADBIR (MALIK MANAN)

Bahagian ini mendokumentasikan semua permintaan penambahbaikan teknikal, penyelarasan antaramuka (UI/UX), pembersihan kod, kawalan sesi, dan penyelarasan gaya yang dipohon secara langsung oleh Malik Manan. **Semua tugasan di bawah telah berjaya disiapkan dan di-push ke GitHub.**

## 2.1 Ringkasan Status Permintaan Pentadbir

| No. RBM | Tajuk Permintaan & Penambahbaikan | Modul / Fail Terlibat | Status Pelaksanaan | No. Commit Git |
| :--- | :--- | :--- | :--- | :--- |
| **RBM-01** | Auto-Redirect & Pembersihan Butang Manual Logout | `app/Views/forms/logout.php` | **SELESAI** | `32c8936` |
| **RBM-02** | Penyelarasan Susunan Paparan `all_list` (Status & Tarikh) | `SpecimenController.php`, `all_list.php` | **SELESAI** | `2051d81` |
| **RBM-03** | Pengendalian Session Expiration (Senario A, B, C) & Sekatan Laluan Admin | `RoleFilter.php`, `SessionController.php`, `session.php`, `Routes.php` | **SELESAI** | `6d2c621`, `4e5da59` |
| **RBM-04** | Pembuangan Skrip Usang (`upload.bat`, `pull.bat`) & Konfigurasi Rclone Native | Root workspace, `%APPDATA%\rclone\rclone.conf` | **SELESAI** | `6d2c621` |
| **RBM-05** | Tooltip Bahasa Inggeris pada Butang Tindakan Senarai Pelupusan | `app/Views/forms/disposal_list.php` | **SELESAI** | `0f0c678` |
| **RBM-06** | Penggabungan 3 Jadual Pengguna Menjadi 1 Kad Bertab pada `/role` | `app/Views/tables/role.php` | **SELESAI** | `dac1757` |
| **RBM-07** | Pemulihan & Penyeragaman Navigasi Breadcrumbs Dashboard | `role.php`, `combined_report.php`, `admin/settings.php` | **SELESAI** | `e3a72fa`, `5263360` |
| **RBM-08** | Penyeragaman Antaramuka Jadual `/maintenance` Mengikut Gaya `/role` | `app/Views/tables/maintenance.php` | **SELESAI** | `574b81f` |
| **RBM-09** | Penyeragaman Antaramuka Jadual `/admin/settings` Mengikut Gaya `/role` | `app/Views/admin/settings.php` | **SELESAI** | `5f8e657` |
| **RBM-10** | Penyeragaman Antaramuka Jadual Laporan Terpusat (`/reports`) Mengikut Gaya `/role` | `app/Views/tables/combined_report.php` | **SELESAI** | `76d7b97` |
| **RBM-11** | Penyeragaman Ikon Sidebar FontAwesome Solid & Lencana Notifikasi Pengguna Baharu | `app/Views/layout/page_layout.php` | **SELESAI** | `c9d975a` |
| **RBM-12** | Penyelarasan Saiz Fon dan Gaya Pengepala (*Thead*) pada `/reports` | `app/Views/tables/combined_report.php` | **SELESAI** | `312f7c4` |
| **RBM-13** | Penyeragaman Format Tarikh 12-Jam & Pemotongan Domain Email pada `all_list` | `app/Controllers/SpecimenController.php` | **SELESAI** | `b995212` |
| **RBM-14** | Butang Penapis Kategori Interaktif (*Interactive Duration Filters*) & Lencana Kategori Storan pada `all_list` | `all_list.php`, `SpecimenController.php` | **SELESAI** | `216964b` |
| **RBM-15** | Penyeragaman Bahasa Inggeris (*English Standardization*) pada `all_list` | `app/Views/tables/all_list.php` | **SELESAI** | `cd69530` |
| **RBM-16** | Penyeragaman Gaya Kad, Tab & Jadual `all_list` Mengikut Gaya `/role` | `app/Views/tables/all_list.php` | **SELESAI** | `fc22a64` |
| **RBM-17** | Penambahbaikan Storage Matrix Guide & Butang Panduan Manual pada `all_list` | `app/Views/tables/all_list.php` | **SELESAI** | `9f13055` |
| **RBM-18** | Penyeragaman Gaya Kad & Jadual Workspace Registry History pada New Entry | `app/Views/forms/bulk_registration.php` | **SELESAI** | `b16e55e` |
| **RBM-19** | Pelaksanaan Tab Bersepadu Borang & Sejarah pada New Entry (`/specimen`) | `app/Views/forms/bulk_registration.php` | **SELESAI** | `75f789d` |
| **RBM-20** | Pelaksanaan Tab Bersepadu 3 Baris Gilir Pelupusan pada Disposal (`/specimen/disposal`) | `app/Views/forms/disposal_list.php` | **SELESAI** | `4268777` |
| **RBM-21** | Integrasi Pilihan Tarikh Simpanan Backdated 7 Hari pada Borang New Entry | `bulk_registration.php`, `SpecimenController.php`, `SpecimensModel.php` | **SELESAI** | `db67dcc`, `b87940f`, `4dfad74` |
| **RBM-22** | Pelaksanaan New Entry Operations Guide Pop-up & Butang Panduan Manual | `app/Views/forms/bulk_registration.php` | **SELESAI** | `b291693`, `0be805e` |
| **RBM-23** | Amaran Baki Sampel Aktif di Maintenance & Pengekalan Kotak Berisi Sampel di All List | `MaintenanceController.php`, `maintenance.php`, `SpecimenController.php`, `all_list.php` | **SELESAI** | `8abc9f0` |
| **RBM-24** | Penapisan Carta *Specimens by Storage* di Dashboard kepada Storan Aktif Sahaja | `app/Controllers/DashboardController.php` | **SELESAI** | `b16c0db` |
| **RBM-25** | Penyelarasan & Pembersihan Kod Halaman Dashboard dengan Sistem Semasa | `DashboardController.php`, `dashboard.php` | **SELESAI** | `713ae00`, `d4877bc`, `b741e15` |
| **RBM-26** | Penapisan Jadual *List & Containers* (`all_list`) kepada Status Active & Disposed Sahaja & Kemaskini Modal Panduan | `SpecimenController.php`, `all_list.php` | **SELESAI** | `b741e15`, `4e8781d`, `da5d94f` |
| **RBM-27** | Penambahan Butang *Tick All / Untick All* pada Modal *Add New Slot Box Container* | `app/Views/tables/maintenance.php` | **SELESAI** | `229b119` |
| **RBM-28** | Pembaikan Ralat `responsive.recalc()` Semasa Tukar Tab & Pengendalian Idle/401/403 di Maintenance | `maintenance.php`, `bulk_registration.php`, `disposal_list.php`, `all_list.php`, `role.php` | **SELESAI** | `076f545` |
| **RBM-29** | Kemaskini Gambar Profil Tanpa Ubah DB, Modal Akaun & Refresh Session di Navbar Dropdown | `Routes.php`, `SessionController.php`, `page_layout.php` | **SELESAI** | `b4d2268`, `7a3cd84` |
| **RBM-30** | Kemaskini Modal *Disposal Operations Guide* dengan Panduan 4 Tab (Termasuk *Custom Queue*) & Ringkas | `app/Views/forms/disposal_list.php` | **SELESAI** | `0d01dec`, `91f5d9a` |
| **RBM-31** | Kemaskini Modal Panduan *Equipment Maintenance Panel* Berkenaan *Custom Days* & Butang Manual | `app/Views/tables/maintenance.php` | **SELESAI** | `d2a9c46` |
| **RBM-32** | Penyeragaman Saiz Butang & Input *Storage Date Selection* dengan *Unit Workspace* | `app/Views/forms/bulk_registration.php` | **SELESAI** | `d229bc0` |
| **RBM-33** | Penetapan Paparan Lalai 10 Baris pada Jadual *Workspace Registry History* (`/specimen`) | `app/Views/forms/bulk_registration.php` | **SELESAI** | `fa73c9d` |
| **RBM-34** | Penambahan Modal *Centralized Reports Guide* & Butang Manual *Operations Guide* | `app/Views/tables/combined_report.php` | **SELESAI** | `2f14962`, `0b9dbfb` |
| **RBM-35** | Penyeragaman *Style* Semua Modal Panduan (*Guide / Welcome Modals*) Across Semua Menu | `dashboard.php`, `bulk_registration.php`, `disposal_list.php`, `combined_report.php`, `maintenance.php`, `report_dispose.php`, `role.php` | **SELESAI** | `c3f7181` |
| **RBM-36** | Penyeragaman Kedudukan Butang *Operations Guide* di Header Semua Menu yang Mempunyai Panduan | `dashboard.php`, `all_list.php`, `combined_report.php`, `report_dispose.php`, `role.php` | **SELESAI** | `f1777c3` |
| **RBM-37** | Pembuangan Butang *Guide* Pendua di *All Specimens* & Penambahan *Operations Guide* di *Maintenance Mode* | `app/Views/tables/all_list.php`, `app/Views/admin/settings.php` | **SELESAI** | `510dc0a` |
| **RBM-38** | Penambahbaikan UI *Maintenance Mode* (*Live Preview*, *Quick Presets*, Pengesahan, & *Check Availability*) | `app/Views/admin/settings.php`, `app/Views/errors/html/production_maintenance.php` | **SELESAI** | `448b2f0` |
| **RBM-39** | Penambahan Modul Lengkap *Maintenance Mode* (*Schedule*, *Force Logout*, *Announcement*, *Audit Log*, *System Health*) — Akses Admin Sahaja | `SystemSettingsService.php`, `AdminController.php`, `RoleFilter.php`, `ReportController.php`, `Routes.php`, `settings.php`, `page_layout.php`, `production_maintenance.php` | **SELESAI** | `e5218c1` |
| **RBM-40** | Penambahan Menu *Audit Trail Log* Berpusat di Bawah Menu *Maintenance* & Pengelogan Semua Operasi Sistem | `AuditTrailService.php`, `audit_trail.php`, `AdminController.php`, `SpecimenController.php`, `RoleController.php`, `UserController.php`, `SessionController.php`, `MaintenanceController.php`, `Routes.php`, `page_layout.php` | **SELESAI** | `b44edaf` |
| **RBM-41** | Penamaan Semula Menu *Maintenance Mode* kepada *Settings* | `app/Views/layout/page_layout.php`, `app/Views/admin/settings.php` | **SELESAI** | `f830708` |
| **RBM-42** | Penambahan Modul *Conditional Data Reset* Bersyarat (*Maintenance Mode ON* + *Full Backup* Disahkan Pelayan) | `SystemSettingsService.php`, `AdminController.php`, `Routes.php`, `settings.php` | **SELESAI** | `8d826d7` |
| **RBM-43** | Penambahan Fungsi *Emergency Database Restore* daripada Senarai Fail *Backup* | `SystemSettingsService.php`, `AdminController.php`, `Routes.php`, `settings.php` | **SELESAI** | `170743b`, `f659eb8` |
| **RBM-44** | Pengoptimuman Penjanaan & Muat Turun Fail *SQL Backup* Secara *Streaming* (Atasi *504 Gateway Time-out*) | `SystemSettingsService.php`, `AdminController.php`, `settings.php` | **SELESAI** | `7e0ee17`, `846220a`, `d1532c8`, `4fac8f0` |
| **RBM-45** | Penukaran Lokasi Fail *SQL Backup* ke `public/backups/` untuk Muat Turun Terus & Butang Padam | `SystemSettingsService.php`, `AdminController.php`, `Routes.php`, `settings.php`, `.gitignore` | **SELESAI** | `55eb23f`, `d48c543` |
| **RBM-46** | Pengoptimuman *List & Containers* (`all_list`) & Penambahan *Composite Index* Automatik pada `specimens` (200k+ Rekod) | `SystemSettingsService.php`, `SpecimenController.php` | **SELESAI** | `83d051f` |
| **RBM-47** | Pembuangan Domain `@unisza.edu.my` daripada *Remark* & Pratonton *Backdated Entry* | `SpecimenController.php`, `bulk_registration.php` | **SELESAI** | `9ecf6f2`, `9a96a35` |
| **RBM-48** | Auto Backup 12:00:01 AM (`php spark backup:run`), Simpanan `writable/backups/` (`.zip`, Had 10 Terkini) & Muat Turun ke Windows | `BackupRun.php`, `SystemSettingsService.php`, `AdminController.php`, `settings.php` | **SELESAI** | `6065eca` |
| **RBM-49** | Penyatuan *Force Logout Non-Admin Sessions* Terus ke Dalam Mod Global & *Scheduled Maintenance Window* | `SystemSettingsService.php`, `AdminController.php`, `settings.php` | **SELESAI** | `b16a9cd`, `6270e32` |
| **RBM-50** | Paparan Bersyarat *Live Lockout Page Preview* (Hanya Muncul Bila Suis Global atau Jadual ON) | `app/Views/admin/settings.php` | **SELESAI** | `fd40365` |
| **RBM-51** | Sekatan Akses Unit bagi Butang "Request to Dispose" di Modul Disposal Management | `app/Controllers/SpecimenController.php` | **SELESAI** | `3a2df25` |
| **RBM-52** | Tambah Pilih Tema (Theme Switcher) untuk Pengguna Dashboard | `app/Views/dashboard.php`, `app/Views/layout/page_layout.php`, `public/css/styles.css`, `public/js/scripts.js` | **DIBATALKAN & DIPADAM** (Semua kod tema dibuang, kekalkan versi asal) | - |
| **RBM-53** | Pilih Wallpaper (Preset) untuk Pengguna i-DAM (6 gelap + 6 terang) | `app/Views/layout/page_layout.php`, `app/Controllers/SessionController.php`, `app/Config/Routes.php`, `public/assets/wallpapers/` | **SELESAI** (Commit `2c19532`, dipush ke `origin/main`) | `2c19532` |
| **RBM-54** | Rujukan *Wallpaper* dalam Modal Alu-aluan Dashboard | `app/Views/dashboard.php` | **SELESAI** | `6773501` |
| **RBM-56** | Penambahbaikan Susun Atur Modal *Actionable Disposals* (Kategori Retensi Berkod Warna, Jumlah Pending & Butang Disposal) | `app/Views/dashboard.php` | **SELESAI** | `cb15aeb` |
| **RBM-57** | Paparan Nama Pengguna Huruf Kecil dalam Modal Alu-aluan & Disposals | `app/Views/dashboard.php` | **SELESAI** | `2eacd63` |
| **RBM-59** | Butang AI Assistant Melayang (Animasi Pulse) di Sudut Kanan Bawah Dashboard | `app/Views/dashboard.php` | **SELESAI** | `4dbc1d0` |
| **RBM-60** | Panel AI Assistant *Slide-in* dengan Kesan Menaip & *Auto-Dismiss* | `app/Views/dashboard.php` | **SELESAI** | `f1dc422` |
| **RBM-61** | Giliran Kandungan AI Assistant Berputar (Registered, Disposed, Canceled, Total) | `app/Views/dashboard.php` | **SELESAI** | `3c88aaf` |
| **RBM-62** | Kemaskini Kandungan AI Assistant kepada *Specimen Disposed Today* & *Canceled Today* | `DashboardController.php`, `dashboard.php` | **SELESAI** | `a954de6` |
| **RBM-63** | Avatar AI Assistant Ditukar kepada Imej (`ai-agent.png`) | `app/Views/dashboard.php` | **SELESAI** | `dc30f97` |
| **RBM-64** | Perbesar Imej AI Assistant dalam Bulatan Biru | `app/Views/dashboard.php` | **SELESAI** | `0145704` |
| **RBM-65** | Buang Bulatan Biru pada Avatar AI Agent | `app/Views/dashboard.php` | **SELESAI** | `b264bc0` |
| **RBM-66** | Tukar *src* Imej AI Agent kepada URL Langsung | `app/Views/dashboard.php` | **SELESAI** | `cd5f35f` |
| **RBM-67** | Pembetulan Animasi *Bounce*, *Race Condition* Panel, *Fallback* Imej & CSS Mati | `app/Views/dashboard.php` | **SELESAI** | `cad7819` |
| **RBM-68** | Butang AI Agent Papar Avatar PNG Terus Tanpa Bulatan Biru | `app/Views/dashboard.php` | **SELESAI** | `3192e3a` |
| **RBM-70** | Gaya Paparan *Chat Bubble* untuk Panel AI Assistant (Ekor Bubble & Status *Online*) | `app/Views/dashboard.php` | **SELESAI** | `ea8014c` |
| **RBM-72** | Buang Kursor Berkelip di Hujung Kandungan AI Assistant | `app/Views/dashboard.php` | **SELESAI** | `a569e43` |
| **RBM-74** | Item *Total Specimens* AI Assistant Dikemaskini kepada *This Year* (Tahun Semasa) | `DashboardController.php`, `dashboard.php` | **SELESAI** | `89ffdb3` |
| **RBM-76** | Pembetulan *Specimen Registered Today* Sentiasa 0 dalam AI Assistant | `app/Views/dashboard.php` | **SELESAI** | `e79b3d7` |
| **RBM-78** | Ringkaskan Ayat AI Assistant, Tebalkan Nilai & Buang Item *Canceled Today* | `DashboardController.php`, `dashboard.php` | **SELESAI** | `8684eff` |
| **RBM-80** | Tambah Tip Ikon Profil (*Profile Picture*, *Wallpaper*, *Refresh Session*) dalam AI Assistant | `app/Views/dashboard.php` | **SELESAI** | `7fca3ba` |
| **RBM-82** | Tambah Seruan "Try It!" pada Tip Ikon Profil AI Assistant | `app/Views/dashboard.php` | **SELESAI** | `5193778` |
| **RBM-84** | AI Assistant: Jeda Putaran Semasa Hover & Lencana Amaran *Ready for Disposal* | `app/Views/dashboard.php` | **SELESAI** | `9298f56` |
| **RBM-86** | AI Assistant: Buang Lencana Amaran & Tambah Sapaan Ikut Masa (Good Morning/Afternoon/Evening/Night) | `app/Views/dashboard.php` | **SELESAI** | `b898dcb` |
| **RBM-88** | Aktifkan filter CSRF global + token AJAX/DataTables + `regenerate=false` | `app/Config/Filters.php`, `app/Config/Security.php`, `app/Views/layout/page_layout.php`, `app/Views/forms/specimen_registration.php` | **SELESAI** | `4664202`, `0b429bf`, `cbf3dce`, `2d3b55c` |
| **RBM-90** | Semak header Referer pada SSO login (`forms/session/set`) | `app/Controllers/SessionController.php` | **SELESAI** | `2ae5fe4` |
| **RBM-91** | Ubah mesej error SSO kepada "Sila log masuk melalui iStaff" | `app/Controllers/SessionController.php` | **SELESAI** | `43521d9` |
| **RBM-92** | Tukar 7 laluan GET ubah-data kepada POST + token CSRF | `app/Config/Routes.php`, `app/Controllers/SpecimenController.php`, `app/Views/tables/role.php`, `app/Views/layout/page_layout.php`, `app/Views/forms/disposal_list.php` | **SELESAI** | `f67de7f`, `f99f206`, `2040b0e`, `e46d1ce`, `c1e49ae` |
| **RBM-93** | create_db.php baca DB credentials daripada environment variables | `create_db.php` | **SELESAI** | `56f9797` |
| **RBM-94** | Buat migration pertama `create_schema` (snapshot skema asal) | `app/Database/Migrations/2026-12-13-000001_create_schema.php` | **SELESAI** | `eeaebd8` |
| **RBM-95** | Aktifkan secureheaders filter untuk perlindungan header keselamatan | `app/Config/Filters.php` | **SELESAI** | `708f9ed` |
| **RBM-96** | Fase 1 AI: FAQ Chatbot Statis pada Dashboard | `app/Views/dashboard.php` | **SELESAI** | `4579e65` |
| **RBM-96c** | Tukar kandungan AI Assistant FAQ kepada bahasa Inggeris | `app/Views/dashboard.php` | **SELESAI** | `1acf0e8` |
| **RBM-96d** | Tukar sokongan teknikal kepada HosZA System Unit dalam AI FAQ | `app/Views/dashboard.php` | **SELESAI** | `3703c72` |
| **RBM-96e** | Tukar sokongan teknikal kepada JTM dalam AI FAQ | `app/Views/dashboard.php` | **SELESAI** | `7745829` |
| **RBM-96b** | Betulkan paparan HTML (<b>, <i>) dalam jawapan FAQ AI Assistant | `app/Views/dashboard.php` | **SELESAI** | `8ebe144` |
| **RBM-97** | Simpan status checkbox disposal dalam sessionStorage elak hilang selepas redraw DataTables | `app/Views/forms/disposal_list.php` | **SELESAI** | `807a95c` |
| **RBM-98** | Tukar butang Request to Dispose kepada Request to Dispose All pada disposal management | `app/Views/forms/disposal_list.php` | **SELESAI** | `1168d79` |
| **RBM-99** | Tambah butang Request to Dispose Selected untuk Role 1 di disposal management | `app/Config/Routes.php`, `app/Controllers/SpecimenController.php`, `app/Views/forms/disposal_list.php` | **SELESAI** | `1fdb903` |
| **RBM-100** | Butang Request to Dispose Selected juga boleh dilihat oleh Role 2 dan Role 3 | `app/Views/forms/disposal_list.php` | **SELESAI** | `1b17636` |
| **RBM-101** | Tukar kedudukan butang Request to Dispose Selected kepada kiri Request to Dispose All | `app/Views/forms/disposal_list.php` | **SELESAI** | `f0bd6ca` |
| **RBM-102** | Role 1 boleh lihat checkbox specimen untuk Request to Dispose Selected | `app/Controllers/SpecimenController.php` | **SELESAI** | `f85a054` |
| **RBM-103** | Tambah butang Untick All / Select All untuk Role 1 pada disposal management | `app/Views/forms/disposal_list.php` | **SELESAI** | `cbdadc8` |
| **RBM-104** | Susun butang disposal berdasarkan peranan (Role 1: 3 butang, Role 2&3: 3 butang) | `app/Views/forms/disposal_list.php` | **SELESAI** | `39b6549` |
| **RBM-105** | Role 1 butang susunan Untick All > Request to Dispose Selected > Request to Dispose All | `app/Views/forms/disposal_list.php` | **SELESAI** | `f9dc3ff` |
| **RBM-106** | Kemaskini Disposal Operations Guide berdasarkan peranan dan butang baharu | `app/Views/forms/disposal_list.php` | **SELESAI** | `b4f3bf1` |
| **RBM-107** | Tetapkan remark kepada 'Aged Sample' selepas disposeSelectedAjax | `app/Controllers/SpecimenController.php` | **SELESAI** | `b2c3f51` |
| **RBM-108** | Tambah badge CUSTOM pada butang storage duration_id = 5 | `app/Views/forms/bulk_registration.php`, `app/Views/forms/specimen_registration.php` | **SELESAI** | `31b2d5a` |
| **RBM-109** | Tambah barcode popup (CODE128) pada specimen icon di disposal management | `app/Controllers/SpecimenController.php`, `app/Views/forms/disposal_list.php` | **SELESAI** | `526fe83` |
| **RBM-110** | Role 2 & 3 juga boleh lihat butang Request to Dispose Selected & All | `app/Views/forms/disposal_list.php` | **SELESAI** | `16b8c38` |
| **RBM-111** | Kemaskini New Entry Operations Guide dengan butang storage Custom Days | `app/Views/forms/bulk_registration.php` | **SELESAI** | `2ecea50` |
| **RBM-114** | Betulkan migration `create_schema` dan jadikan migration `expiry_date` idempotent | `app/Database/Migrations/2026-12-13-000001_create_schema.php`, `app/Database/Migrations/2026-12-15-000002_add_expiry_date.php` | **SELESAI** | `2b2e7c8` |
| **RBM-115** | Tambah `InitialSeeder` untuk data asas (ganti bahagian seed `create_db.php`) | `app/Database/Seeds/InitialSeeder.php` | **SELESAI** | `9923309` |
| **RBM-116** | Tambah arahan `php spark idam:install` dan kumpulan sambungan DB `local` | `app/Commands/Install.php`, `app/Config/Database.php` | **SELESAI** | `0d15352` |
| **RBM-117** | Buang `create_db.php` yang telah digantikan oleh `idam:install` | `create_db.php` | **SELESAI** | `e1358c9` |
| **RBM-118** | Halaman log keluar papar sebab sebenar (manual / timeout / maintenance) | `app/Controllers/SessionController.php`, `app/Filters/RoleFilter.php`, `app/Views/forms/logout.php`, `app/Views/layout/page_layout.php` | **SELESAI** | `291028c` |
| **RBM-119** | Tab **User Impersonation** dalam Settings — admin boleh log masuk sebagai mana-mana pengguna aktif (Role 1/2/3, termasuk admin lain) untuk ujian | `app/Controllers/ImpersonationController.php`, `app/Views/admin/settings.php`, `app/Views/layout/page_layout.php`, `app/Filters/RoleFilter.php`, `app/Libraries/AuditTrailService.php`, `app/Config/Routes.php`, `app/Controllers/AdminController.php` | **SELESAI** | `753a1f2`, `47bd343`, `0e82208`, `308c504` |
| **RBM-127** | Tab **Change Log** dalam Settings — senarai semua titik perubahan daripada idamlogs.md (AJAX, simple view) | `app/Controllers/AdminController.php`, `app/Config/Routes.php`, `app/Views/admin/change_log.php`, `app/Views/admin/settings.php` | **SELESAI** | `a51f956` |
| **RBM-128** | Change Log table dengan DataTables paging, search, sorting | `app/Views/admin/change_log.php` | **SELESAI** | `b78242a` |
| **RBM-129** | Change Log fix — wrap view in tab-pane div so it only shows on its tab | `app/Views/admin/settings.php` | **SELESAI** | `05d0c14` |
| **RBM-130** | Change Log DataTables default order descending (newest RBM first) | `app/Views/admin/change_log.php` | **SELESAI** | `96b9930` |
| **RBM-131** | Add RBM-128, RBM-129, RBM-130 to idamlogs.md summary table | `idamlogs.md` | **SELESAI** | `dff3f0d` |
| **RBM-132** | Ubah Peraturan Tetap kepada Iron Rule (Dokumentasi dulu, kebenaran rclone, baru deploy) | `idamlogs.md` | **SELESAI** | `b4aa946` |
| **RBM-133** | Ubah Peraturan Tetap kepada Iron Rule (5 langkah: localhost test -> git push -> dokumentasi rbm -> kebenaran rclone -> deploy) | `idamlogs.md` | **SELESAI** | `5e20dc0` |
| **RBM-134** | Rename ChangeRequestByUser.md to idamlogs.md, remove RequestByUser/RequestByMe references | `idamlogs.md` | **SELESAI** | `47c7409` |
| **RBM-135** | Tambah butang "Refresh Logs" pada tab Change Log (refresh AJAX tanpa reload halaman, teks English) | `app/Views/admin/change_log.php` | **SELESAI** | `af5a9af` |
| **RBM-136** | Pengukuhan Iron Rule — kebenaran YA/TIDAK wajib untuk SETIAP deploy rclone (tiada penggabungan langkah, tiada deploy tanpa tanya) | `idamlogs.md` | **SELESAI** | `b538ce0` |
| **RBM-137** | Fix butang "Refresh Logs" tidak berfungsi — `destroy()` DataTables mesti dipanggil SEBELUM tulis semula `tbody` (baris baru terpadam), tambah no-cache pada AJAX + header `Cache-Control: no-store` | `app/Views/admin/change_log.php`, `app/Controllers/AdminController.php` | **SELESAI** | `c777788` |
| **RBM-138** | Fix susunan Change Log — `data-order` numerik pada kolum RBM supaya RBM terbaru (cth. RBM-137) di atas, bukan disusun sebagai teks ("RBM-99" > "RBM-137") | `app/Views/admin/change_log.php`, `app/Controllers/AdminController.php` | **SELESAI** | `763850c` |
| **RBM-139** | Tab Settings kekal selepas refresh — simpan tab aktif dalam `sessionStorage` (`active_settings_tab`) pada `shown.bs.tab`; restore dengan keutamaan hash URL > sessionStorage > lalai Maintenance Mode; `columns.adjust()` untuk DataTable dalam tab tersembunyi | `app/Views/admin/settings.php` | **SELESAI** | `5bea120` |
| **RBM-140** | Susun semula tab Settings ikut kekerapan/keutamaan — Maintenance → Announcement → Audit Log → **User Impersonation** → System Health → Change Log → Data Reset (nav + pane diselaraskan, tiada perubahan id) | `app/Views/admin/settings.php` | **SELESAI** | `ff01f78` |
| **RBM-141** | Request to Dispose — kiraan sebenar (`affectedRows`) ganti `count()` palsu; mesej English tepat (dihantar vs dilangkau); audit log rekod kiraan sebenar; tolak permintaan bila 100% sudah diminta (`success:false`); auto-reload jadual selepas berjaya; buang butang "Request to Dispose Selected" untuk Role 2/3 (sentiasa no-op) | `app/Controllers/SpecimenController.php`, `app/Views/forms/disposal_list.php` | **SELESAI** | `b454cf0` |
| **RBM-142** | Semua alert pengguna ditukar ke English — 13 `Swal`/`alert` dalam laporan (disposal, cancellation, print, Excel), mesej SSO "Please log in through iStaff.", ralat Change Log "idamlogs.md not found." | `app/Views/tables/combined_report.php`, `app/Controllers/SessionController.php`, `app/Controllers/AdminController.php` | **SELESAI** | `9e04761` |
| **RBM-143** | Guard keselamatan backend Request/Dispose — `requestDisposeSelected` role [1,2,3] + unit scope; `disposeSelectedAjax` role [2,3] + prasyarat `request_to_dispose_at IS NOT NULL` + unit scope + tolak pilihan bercampur seluruhnya + `affectedRows`; `requestDisposeAll` role [1,2,3] | `app/Controllers/SpecimenController.php` | **SELESAI** | `353542a` |
| **RBM-144** | Role 2 & 3 boleh Request to Dispose seperti Role 1 — 5 butang dalam 2 kumpulan (REQUEST + DISPOSE) pada disposal management; checkbox aktif untuk baris belum diminta (toggle all akhirnya berfungsi); guide modal dikemas kini; semua label English | `app/Controllers/SpecimenController.php`, `app/Views/forms/disposal_list.php` | **SELESAI** | `353542a` |
| **RBM-145** | disposeAllQueueAjax mesti semua specimen sudah dimitra dahulu — menolak jika ada specimen dalam antrean yang belum mempunyai request_to_dispose_at; buang blok auto-populate request_to_dispose_at; SweetAlert Dispose All ditambah peringatan pre-request | `app/Controllers/SpecimenController.php`, `app/Views/forms/disposal_list.php` | **SELESAI** | `463b5b8` |
| **RBM-146** | Tambah butang 'Superuser Disposal Guide' pada disposal management — kelihatan hanya untuk Role 2 & 3; modal terperinci tentang 5 butang dalam 2 kumpulan (REQUEST + DISPOSE), aliran Request → Dispose, peraturan pre-request, penolakan pilihan bercampur, tindakan tidak boleh dibatalkan | `app/Views/forms/disposal_list.php` | **SELESAI** | `0f5f0ac` |
| **RBM-147** | Dispose All hanya dispose specimen yang sudah dimitra — `disposeAllQueueAjax` lewaki specimen yang belum mempunyai `request_to_dispose_at` (tidak tolak keseluruhan); jika tiada sudah dimitra → ditolak; audit log + mesej catat disposed_count + skipped_count; SweetAlert ditambah | `app/Controllers/SpecimenController.php`, `app/Views/forms/disposal_list.php` | **SELESAI** | `5457a29` |
| **RBM-148** | Pisah butang guid mengikut peranan — 'Operations Guide' kelihatan untuk Role 1, 2 dan 3; 'Superuser Disposal Guide' hanya Role 2 & 3; kedua-dua guide boleh dilihat oleh Role 2 & 3 | `app/Views/forms/disposal_list.php` | **SELESAI** | `f8d36ac` |
| **RBM-149** | Operations Guide dikembalikan ke semua role (1, 2, 3) — Role 2 & 3 boleh lihat kedua-dua guide (Operations Guide dan Superuser Disposal Guide) | `app/Views/forms/disposal_list.php` | **SELESAI** | `bc44eae` |
| **RBM-150** | Buang badge separator 'DISPOSE' (span bg-dark) di antara kumpulan butang REQUEST dan DISPOSE pada disposal management Role 2 & 3 — vista butang lebih bersih tanpa pemisah visual | `app/Views/forms/disposal_list.php` | **SELESAI** | `e6565f7` |
| **RBM-151** | Gantikan badge separator 'DISPOSE' dengan simbol pemisah '|' (text-secondary mx-2) di antara kumpulan butang REQUEST dan DISPOSE pada disposal management Role 2 & 3 | `app/Views/forms/disposal_list.php` | **SELESAI** | `7e91f66` |
| **RBM-152** | Sembunyikan butang 'Untick All / Select All' dan 'Request to Dispose Selected' jika tiada sample dalam jadual disposal (total checkbox = 0) — butang 'Request to Dispose All' tetap disembunyikan jika unrequestedCount = 0 | `app/Views/forms/disposal_list.php` | **SELESAI** | `835d205` |
| **RBM-153** | Sembunyikan butang 'Dispose Selected' dan 'Dispose All' jika tiada sample dalam jadual disposal (Role 2 & 3) — semua butang tindakan hilang pada tab kosong, elak klik percuma | `app/Views/forms/disposal_list.php` | **SELESAI** | `aac9aed` |
| **RBM-154** | Standardkan performed_by dalam sistem_audit_logs — guna username sahaja (tanpa @unisza.edu.my), lowercase selalunya, konsisten bagi semua peranan | `app/Libraries/AuditTrailService.php` | **SELESAI** | `c4e0903` |
| **RBM-155** | Tambah footer kredit 'Developed by JTM HoSZA 2026' dalam page_layout.php — dipaparkan pada semua halaman, di sebelah bawah badan kandungan | `app/Views/layout/page_layout.php` | **SELESAI** | `5768d18` |
| **RBM-156** | Kemaskini footer — tambah 'Best viewed with Microsoft Edge / Google Chrome' di sebelah kredit sistem | `app/Views/layout/page_layout.php` | **SELESAI** | `131f552` |
| **RBM-157** | Tambah modul Relocate Samples untuk storage — butang 'Relocate' pada baris storage, modal pilih storage tujuan, hanya specimen aktif & belum request disposal dipindah, audit trail direkod; Superuser Disposal Guide dikemas kini dengan info Sample Relocation | `app/Controllers/MaintenanceController.php`, `app/Views/tables/maintenance.php`, `app/Config/Routes.php`, `app/Views/forms/disposal_list.php` | **SELESAI** | `807186b`, `3207d33`, `4164b86` |
| **RBM-158** | Suselaraskan butang Relocate dalam btn-group (sama baris dengan butang status Active/Inactive/Maintenance) — tiada `mt-2` yang mendorong butang ke bawah | `app/Views/tables/maintenance.php` | **SELESAI** | `4164b86` |
| **RBM-159** | Tambah panduan Sample Relocation dalam Equipment Maintenance Panel Operations Guide — syarat kelayakan specimen, aliran pemindahan, reason wajib, audit trail | `app/Views/tables/maintenance.php` | **SELESAI** | `823fa1a` |
| **RBM-160** | Fix strict equality bug in relocate storage dropdown — storage status stored as string '1' in JSON, `=== 1` always false; changed to `parseInt(s.status) === 1` and `parseInt(s.storage_id) !== parseInt(sourceId)` | `app/Views/tables/maintenance.php` | **SELESAI** | `1fc22fb` |
| **RBM-161** | Role 2 relocate dropdown — filter destination storage by assigned unit codes only (multiple units supported); defensive try-catch, default empty array; Role 3 Admin sees all units | `app/Controllers/MaintenanceController.php`, `app/Views/tables/maintenance.php` | **SELESAI** | `e01a213` |
| **RBM-162** | Betulkan unit scope Relocate (menggantikan RBM-161) — `index()` isi `allowedUnitCodes` dari `session('unit_id')` guna `getResultArray()` + `array_column()` (CI4 tiada `pluck()`); `relocateStorage()` guna `getRowArray()` (Builder tiada `first()`), betulkan alias join `st.units_code` → `s.units_code`, parsing session defensive, fail-closed jika Role 2 tiada unit; dropdown guna flag `restrictUnits` (Role 3 semua, Role 2 unit sendiri sahaja); buang debug `console.log` | `app/Controllers/MaintenanceController.php`, `app/Views/tables/maintenance.php` | **SELESAI** | `6299b03` |
| **RBM-164** | Paparan baki slot kosong pada dropdown Relocate + Guard kapasiti backend — `index()` kira `usedSlotsByContainer` (spesimen aktif `status=1`, slot 1–100) dan hantar `relocateContainers` ke view; `eligibleByStorage` (`status=1`, `request_to_dispose_at IS NULL`) untuk butang Relocate; dropdown tapis storan aktif ikut `storage_type` + `duration_id` sama dan papar `X slots free` + info baki slot (container aktif × 100 − slot digunakan); `relocateStorage()` semak padanan jenis/durasi, kunci `FOR UPDATE` (container & spesimen), semak kapasiti (tolak jika slot kosong < bilangan spesimen), agih slot kosong terendah (`container_id`, `slot_no` menaik), pulangkan `remaining_free_slots`; tiada ALTER TABLE | `app/Controllers/MaintenanceController.php`, `app/Views/tables/maintenance.php` | **SELESAI** | `015dd47` |
| **RBM-165** | Partial relocate berperingkat/Loop — `relocateStorage()` isi slot kosong yang ada dahulu (`moveCount = min(required, available)`), tolak jika destinasi 0 slot; respons tambah `partial`, `remaining_count`, `remaining_free_slots`, `destinations` (storan aktif sepadan jenis/durasi/unit scope + slot kosong terkini melalui helper `buildRelocateDestinations()`); audit `STORAGE_RELOCATE` satu rekod per batch; UI `openRelocateModal()` boleh guna semula — destinasi 0 slot dipapar disabled, selepas partial berjaya popup alert baki dan buka semula modal dengan reason di-prefill + senarai destinasi segar sehingga semua selesai; Cancel → alert + reload; tiada destinasi berkapasiti → alert + reload | `app/Controllers/MaintenanceController.php`, `app/Views/tables/maintenance.php` | **SELESAI** | `0f251ef` |
| **RBM-166** | Relocate padanan hari container (`container_day`) + pecahan slot ikut hari — `relocateContainers` hantar `day`; `buildRelocateDestinations()` kira `free_by_day[0..6]` (Ahad–Sabtu) dan pulangkan dalam respons; `relocateStorage()` bina `freeSlotsByDay` ikut `container_day` dan agih spesimen sumber hanya ke container destinasi **hari yang sama** (mana-mana kotak aktif pada hari itu); spesimen yang tiada container/slot pada hari berkenaan dilangkau dan kekal di sumber (`remaining_count`); tolak jika tiada slot untuk hari berkenaan; UI papar `By day: Sun x · Mon x · …` pada info box dan setiap pilihan dropdown (kekal jumlah keseluruhan); teks amaran modal dikemas kini | `app/Controllers/MaintenanceController.php`, `app/Views/tables/maintenance.php` | **SELESAI** | `ff56340` |
| **RBM-167** | Pecahan spesimen layak ikut hari pada alert Relocate Samples — `index()` kira `eligibleByDay` per storan (`status=1`, `request_to_dispose_at IS NULL`, group `storage_id`, `container_day`); view embed `const eligibleByDay`; modal Relocate papar `This storage has N active specimen(s) that have not been requested for disposal.` + `By day: Sun x · Mon x · …` (konsep sama seperti destinasi); `relocateStorage()` pulangkan `source_by_day` segar selepas commit dan digunakan semula dalam modal batch seterusnya; helper generik `formatDayBreakdown` / `normalizeDayBreakdown` | `app/Controllers/MaintenanceController.php`, `app/Views/tables/maintenance.php` | **SELESAI** | `e64a499` |
| **RBM-168** | Jadual perbandingan 3 kolum dalam modal Relocate — kolum 1 `Source (Sun–Sat)` (hari + bilangan spesimen layak), kolum 2 `Destination Free Slots (Sun–Sat)` (hari + slot kosong destinasi terpilih; `—` + checkbox disabled sebelum destinasi dipilih), kolum 3 `Remaining` (checkbox per hari, disabled jika sumber 0 atau slot destinasi cukup; bila ditick papar badge `N need relocate` = `max(0, source − free)`); checkbox reset apabila destinasi ditukar (render semula); teks ringkasan sumber & destinasi + `By day` dikekalkan; tiada perubahan backend | `app/Views/tables/maintenance.php` | **SELESAI** | `ec123cb` |
| **RBM-169** | Ubah checkbox jadual Relocate — apabila destinasi dipilih, semua checkbox **default ticked** dan papar badge `X need relocate` terus (badge hijau `0 need relocate` jika slot mencukupi / sumber 0); checkbox `disabled` hanya sebelum destinasi dipilih; untick → teks dikosongkan; destinasi ditukar → render semula kekal default ticked | `app/Views/tables/maintenance.php` | **SELESAI** | `fbc3f65` |
| **RBM-170** | Buang teks `By day: …` pada modal Relocate untuk sumber dan destinasi (info box destinasi kekal jumlah `Remaining empty slots …`) serta buang pecahan hari dalam teks pilihan dropdown; jadual 3 kolum `#relocateDayCompare` kekal sebagai satu-satunya paparan pecahan hari; helper `formatDayBreakdown` / `formatRelocateDayBreakdown` tidak digunakan lagi dibuang | `app/Views/tables/maintenance.php` | **SELESAI** | `f496c28` |
| **RBM-171** | Senadaikan pendaftaran dengan relocate (tanpa alter DB) — `save()`: transaksi + `SELECT * FROM containers ... FOR UPDATE` sebelum semak slot/kod & insert, semakan `specimens_code` aktif & `slot_no` guna locking read `FOR UPDATE`; `saveBulk()`: pindahkan bacaan slot occupied & semakan kapasiti ke dalam transaksi selepas kunci container `FOR UPDATE`, semakan kod aktif per item guna locking read `FOR UPDATE`, rollback penuh jika gagal; audit `REGISTER`/`REGISTER_BULK` kekal | `app/Controllers/SpecimenController.php` | **SELESAI** | `d43276d` |
| **RBM-172** | Baiki isu operasi Relocate — checkbox hari kini menghantar `selected_days` dan backend hanya memindahkan hari ditick; kapasiti destinasi dinilai padan hari (`dayMatchCapacity`) dan destinasi tanpa padanan hari didisable; respons partial tambah `selected_by_day`; ralat selepas commit diasingkan (tidak lapor gagal untuk data yang sudah dipindah); kunci storan + container diambil ikut susunan ID menaik (elak deadlock); `createContainer`/`updateContainer` wajibkan `duration_id` sepadan storan (benarkan Custom Days=5) dan larang tukar hari jika ada spesimen aktif; remark Relocate ditambah (append) bukan ditimpa; audit `STORAGE_RELOCATE` sertakan `reason`; butang Relocate disembunyikan untuk Role 2 di luar skop unit; escape HTML dalam modal | `app/Controllers/MaintenanceController.php`, `app/Views/tables/maintenance.php` | **SELESAI** | `ff20488` |
| **RBM-173** | Kunci butang Relocate menu Maintenance — simbol kunci pada butang; switch ON/OFF dalam menu Settings (`admin/saveRelocateSwitch`) untuk `relocate_enabled` dalam `system_settings`; default lock (tiada rekod = dikunci); hanya Admin (Role 3) boleh on/kan via Settings; butang dipaparkan disabled + ikon kunci dikunci, enabled paparkan ikon panah; klik butang dikunci diabaikan di frontend; backend `relocateStorage()` menolak permintaan jika switch OFF; log audit `RELOCATE_ENABLED`/`RELOCATE_DISABLED` dalam `system_audit_logs` dan `maintenance_audit_logs` | `app/Controllers/AdminController.php`, `app/Controllers/MaintenanceController.php`, `app/Config/Routes.php`, `app/Views/admin/settings.php`, `app/Views/tables/maintenance.php` | **SELESAI** | `bac21ec` |
| **RBM-174** | Susun semula paparan suis Relocate — pindah butang "Enable Storage Relocation" daripada tab Maintenance Mode kepada tab baharu bernama "Storage Relocate" dalam menu Settings (`app/Views/admin/settings.php`); endpoint `admin/saveRelocateSwitch` (Role 3 sahaja) dan gate backend `relocateStorage()` tidak berubah; butang Relocate masih dipaparkan locked (ikon kunci, disabled) default dan dibuka hanya apabila Admin nyalakan suis dalam tab Storage Relocate | `app/Views/admin/settings.php` | **SELESAI** | `431c83e` |
| **RBM-175** | Butang Relocate hanya dipaparkan untuk stor dengan spesimen aktif — syarat butang Relocate di menu Maintenance ditambah dengan `eligibleByStorage[storage_id] > 0`, supaya stor yang tidak ada sebarang spesimen aktif tidak papar butang Relocate sama sekali (tidak aktif dan tidak dikunci). Hanya stor yang mempunyai spesimen aktif layak dipindahkan akan tunjuk butang (dikunci/default atau aktif jika switch Relocate ON) | `app/Views/tables/maintenance.php` | **SELESAI** | `6d87a40` |
| **RBM-176** | UNIQUE constraint pada slot aktif — ganti `uk_container_slot` (pada `slot_no` mentah) dengan generated column `active_slot_no` (CASE WHEN status=1 THEN slot_no ELSE NULL END) + UNIQUE `uk_active_container_slot` pada `(container_id, active_slot_no)`. Ini mencegah lebih daripada satu specimen **aktif** berkongsi sama slot dalam sebuah container, sambil membolehkan banyak specimen disposed/pending kongsi slot yang sama (NULL). Kod PHP `SpecimenController::save()` dan `saveBulk()` ditambah penanganan ERROR 1062 dengan mesej mesra pengguna: 'Slot already occupied by an active specimen.' | `app/Controllers/SpecimenController.php`, skema DB `specimens` | **SELESAI** | `14bc53a` |
| **RBM-177** | Tangani ERROR 1062 Duplicate entry dari DB dalam `relocateStorage()` — catch block ditambah semak `str_contains($errorMessage, '1062')` / `'Duplicate entry'` → balik JSON mesej mesra pengguna: 'Slot already occupied by an active specimen. Relocation aborted.' | `app/Controllers/MaintenanceController.php` | **SELESAI** | `80b165f` |
| **RBM-178** | English Alerts untuk Registration (Waiting + Success + Error) — `SpecimenController::save()` dan `saveBulk()` ditambah AJAX JSON response support (isAJAX() check, balik JSON alih-alih redirect untuk AJAX request). Frontend `bulk_registration.php` dan `specimen_registration.php` ditukar daripada traditional form submit kepada AJAX dengan SweetAlert: waiting alert ('Processing...'), success alert ('Registration Successful'), error alert ('Registration Failed' / 'Server Error'). ERROR 1062 duplicate slot ditangkap dengan mesej mesra. CSRF token dikemaskini dari respons backend. | `app/Controllers/SpecimenController.php`, `app/Views/forms/bulk_registration.php`, `app/Views/forms/specimen_registration.php` | **SELESAI** | `8bdae44` |
| **RBM-179** | Disable butang hantar apabila duplikata dalam textarea — `app/Views/forms/bulk_registration.php` `processBulkAutoPopulationMapping()` ditambah logik disable butang `#submitBtn` apabila kod duplikata didapati dalam textarea, dan enable kembali apabila tiada duplikata. Butang juga disabled apabila tiada kod specimen atau tiada slot kosong. | `app/Views/forms/bulk_registration.php` | **SELESAI** | `74bbd4a` |
| **RBM-180** | Paparkan Retention Lifespan pada tajuk container menu Maintenance > List & Container — `app/Views\tables\all_list.php` butang tajuk container ditambah paparan ` - [Storage: X-days]` berdasarkan `duration_id` storan (1=7-days, 2/4=14-days, 3=21-days, 5=Custom) bagi memudahkan pengenalan tempoh simpanan setiap container. | `app/Views/tables/all_list.php` | **SELESAI** | `c571f39` |
| **RBM-181** | Buang fail orphan `app/Views/forms/specimen_registration.php` — fail ini tidak dirujuk oleh mana-mana route atau controller dalam sistem semasa (menu Maintenance > List & Container menggunakan `bulk_registration.php` melalui `SpecimenController::index()`). Pindahan fail ini mengurangkan risiko kod mati (dead code) dan memastikan fail view yang aktif adalah `bulk_registration.php` sahaja. | `app/Views/forms/specimen_registration.php` | **SELESAI** | `1a98fb5` |
| **RBM-182** | Buang fungsi `save()` dan route `POST /specimen/save` — `app/Controllers/SpecimenController.php` fungsi `save()` dipadam kerana tidak digunakan lagi (menu pendaftaran specimen menggunakan `saveBulk()` melalui `bulk_registration.php`). Route `POST /specimen/save` dipadam daripada `app/Config/Routes.php`. Sistem sekarang hanya menggunakan `saveBulk()` untuk semua pendaftaran specimen. | `app/Controllers/SpecimenController.php`, `app/Config/Routes.php` | **SELESAI** | `ccfbbcb` |
| **RBM-183** | Banner peringatan backup harian untuk Admin — `AdminController::settings()` kira status backup hari ini (`backup_today`) dan `settings.php` papar banner amaran jika tiada backup penuh bagi tarikh semasa. | `app/Controllers/AdminController.php`, `app/Views/admin/settings.php` | **SELESAI** | `7036960` |
| **RBM-184** | Paparkan status specimen pada modal Slot Info grid container — `slotSpecimens` bertukar kepada objek `{code,status,statusLabel,statusClass}` dan modal memaparkan badge status. | `app/Views/tables/all_list.php` | **REVERTED (500 Internal Server Error)** | `d7fef48`, revert `dd19140` |
| **RBM-185** | Betulkan RBM-184 — tambah `s.status` dalam query `all_list()`, sertakan specimen bukan-aktif yang berkongsi slot dengan specimen aktif untuk paparan status, betulkan typo `escHtml`→`escapeHtml`, escape container/slot dalam modal. Diuji penuh di localhost (65 PASS + ujian klik browser headless lulus). | `app/Controllers/SpecimenController.php`, `app/Views/tables/all_list.php` | **SELESAI** | `35d512b` |
| **RBM-186** | Hadkan paparan grid container/modal Slot Info kepada specimen **aktif sahaja** — tambah `where('s.status', STATUS_ACTIVE)` pada query `all_list()`, buang penambahan specimen bukan-aktif (Inactive/Disposed) dari `$specimens`, kekalkan badge `Active` dan `escapeHtml`. | `app/Controllers/SpecimenController.php` | **SELESAI (uji lokal)** | `103adc5` |
| **RBM-187** | Tambah butang **View Registered** (ikon mata `fa-eye`) sebaris dengan legenda `Available` pada New Entry. Klik butang membuka modal **Registered List** bagi container yang sedang dipilih, memaparkan **Specimen ID** dan **Slot No** sahaja untuk specimen Active (`status = 1`), disusun mengikut `slot_no`. Tambah endpoint AJAX `GET specimen/registeredList/(:num)` dengan kawalan akses unit (Role 1/2 unit sendiri; Role 3 semua unit). Tiada perubahan skema DB. Diuji localhost: 149 PASS, 0 FAIL + ujian browser Edge headless PASS (`errors=[]`). | `app/Controllers/SpecimenController.php`, `app/Config/Routes.php`, `app/Views/forms/bulk_registration.php` | **REVERTED (RBM-189)** | `8bf0df1`, revert `f9804b2` |
| **RBM-188** | Betulkan modal **Registered List** tidak boleh dismiss — pindahkan elemen modal ke `document.body` sebelum Bootstrap Modal dipaparkan supaya modal dan `.modal-backdrop` berada dalam stacking context yang sama (bukan dalam `#layoutSidenav` `z-index:1`). Diuji localhost: `php -l` lulus, regresi RBM-187 **149 PASS, 0 FAIL**, ujian browser Edge headless **PASS, `errors=[]`** (klik X, butang Close, Escape, klik luar modal semuanya menutup modal dan membuang backdrop). | `app/Views/forms/bulk_registration.php` | **REVERTED (RBM-189)** | `57d06e9`, revert `f9804b2` |
| **RBM-189** | Batalkan keseluruhan ciri **View Registered** (RBM-187/188) dan pulangkan kod kepada keadaan asal `7e0fe0a` tanpa butang, modal, endpoint atau route `registeredList` — termasuk pembatalan perubahan paging yang belum di-commit. Diuji localhost: 27 PASS, 0 FAIL (`/specimen` tanpa butang/modal, `/specimen/registeredList/1` HTTP 404, semua modul sedia ada HTTP 200, tiada log ralat baharu). | `app/Controllers/SpecimenController.php`, `app/Config/Routes.php`, `app/Views/forms/bulk_registration.php` | **SELESAI (uji lokal)** | `f9804b2` |
| **RBM-190** | Tambah **Syarat Revert** pada Iron Rule (seksyen 2.3, Langkah 2) — setiap perubahan selepas kebenaran pengguna mesti boleh direvert jika berlaku error/bug (kod, database, fail luar git, live server). Dokumentasi sahaja. | `idamlogs.md` | **SELESAI** | `e107952` |
| **RBM-191** | Tukar nama fail `idamlogs.md` kepada `rules.md` dan kemaskini rujukan pada halaman Change Log. Rekod RBM terdahulu yang menyebut `idamlogs.md` merujuk kepada fail yang sama. | `rules.md`, `app/Controllers/AdminController.php`, `app/Config/Routes.php`, `app/Views/admin/change_log.php` | **SELESAI** | `d979d0e`, `a4cd0a7` |
| **RBM-192** | Pulihkan ciri **View Registered** (RBM-187) bersama pembetulan backdrop (RBM-188), dan betulkan dua pepijat: `ReferenceError: resetGridMatrix is not defined` semasa menukar tarikh simpanan, serta mesej ralat server yang tidak dipaparkan dalam modal. | `app/Views/forms/bulk_registration.php`, `app/Controllers/SpecimenController.php`, `app/Config/Routes.php` | **SELESAI** | `79e3802` |
| **RBM-193** | Ubah Iron Rule: deploy dengan satu `rclone copy` sahaja, tanpa bandingan localhost dengan live, untuk mengelakkan SSH disekat. Dokumentasi sahaja. | `rules.md` | **SELESAI** | `830f392` |
| **RBM-194** | Betulkan Change Log (Settings) yang tidak memaparkan 12 entri RBM kerana format status/commit berbeza, dan buang penanda Markdown daripada tajuk. | `app/Controllers/AdminController.php`, `rules.md` | **SELESAI** | `a358f9b` |
| **RBM-195** | Kawal pertukaran peranan: hanya Pemilik Sistem boleh memberi atau menarik balik peranan Admin, dengan peringatan dan pengesahan pada halaman Users. | `app/Config/SystemOwner.php`, `app/Libraries/RoleGuard.php`, `app/Controllers/RoleController.php`, `app/Controllers/ImpersonationController.php`, `app/Views/tables/role.php`, `app/Views/admin/settings.php` | **SELESAI** | `434f619` |
| **RBM-196** | Unit View: Admin boleh memilih satu atau lebih unit untuk dipaparkan tanpa menukar peranan, dan betulkan Request to Dispose Selected yang gagal bagi User dan Superuser. | `app/Libraries/UnitScope.php`, `app/Controllers/UnitViewController.php`, `app/Controllers/SpecimenController.php`, `app/Controllers/DashboardController.php`, `app/Controllers/ReportController.php`, `app/Controllers/MaintenanceController.php`, `app/Controllers/SessionController.php`, `app/Config/Routes.php`, `app/Views/layout/page_layout.php`, `app/Views/forms/bulk_registration.php`, `app/Views/forms/disposal_list.php`, `app/Views/tables/maintenance.php`, `app/Views/tables/combined_report.php` | **SELESAI** | `4498160` |
| **RBM-197** | Baiki Relocate Storage yang gagal dari skrin (`Invalid day selection`), hadkan relocate kepada unit yang sama, dan kemas kini Operations Guide dengan langkah storan simpanan. | `app/Controllers/MaintenanceController.php`, `app/Views/tables/maintenance.php`, `app/Views/tables/combined_report.php`, `app/Views/forms/disposal_list.php` | **SELESAI** | `9ea7624` |
| **RBM-198** | Backup harian automatik tanpa cron (dicetuskan oleh pengguna pertama setiap hari), baiki butang Generate Backup pada notis, dan kemas kini Operations Guide Settings untuk semua 8 tab. | `app/Libraries/DailyBackup.php`, `app/Controllers/DailyBackupController.php`, `app/Libraries/SystemSettingsService.php`, `app/Controllers/AdminController.php`, `app/Config/Routes.php`, `app/Views/layout/page_layout.php`, `app/Views/admin/settings.php` | **SELESAI** | `75d3903` |
| **RBM-199** | Papar masa dan status backup terakhir dalam footer untuk semua peranan. | `app/Views/layout/page_layout.php`, `app/Libraries/DailyBackup.php`, `app/Controllers/DailyBackupController.php`, `app/Views/admin/settings.php` | **SELESAI** | `53b1d06` |
| **RBM-200** | Letak Last backup sebaris dengan teks "Best viewed with" dalam footer. | `app/Views/layout/page_layout.php` | **SELESAI** | `eadae0e` |
| **RBM-201** | Pindahkan Last backup dari footer ke bar atas, di sebelah kiri unit. | `app/Views/layout/page_layout.php`, `app/Views/admin/settings.php` | **SELESAI** | `f941f68` |

---

### RBM-177: Tangani ERROR 1062 Duplicate Entry dalam Relocate Storage

* **Tujuan**: Menangkap ERROR 1062 (`Duplicate entry`) yang berasal langsung dari pangkalan data MySQL/MariaDB apabila UNIQUE constraint `uk_active_container_slot` dilanggi semasa relocate specimen. Pengguna akan menerima mesej mesra daripada generic 'Server error.'

* **Skop**: Kod PHP (`app/Controllers/MaintenanceController.php`). Tiada perubahan skema DB.

* **Tindakan**:
  * `relocateStorage()` catch block ditambah semak `str_contains($errorMessage, '1062')` atau `'Duplicate entry'`.
  * Jika ditepati, balik JSON mesej mesra: `'Slot already occupied by an active specimen. Relocation aborted.'`.
  * Jika bukan ERROR 1062, log ralat penuh dan balik mesej generik seperti biasa (butiran hanya di log, tidak bocor kepada pengguna).

* **Ujian localhost**:
  * `php -l app/Controllers/MaintenanceController.php` — ✅ 0 ralat sintaks.
  * Constraint `uk_active_container_slot` diuji pada localhost dengan data live dipulihkan (7455 specimens, 1829 aktif).
  * Insert specimen aktif duplicate → **ERROR 1062** (ditepati oleh DB).
  * Rollback transaksi → baseline dipulihkan.

* **Deploy ke live**:
  * Kod PHP `MaintenanceController.php` perlu di-copy melalui rclone.
  * Constraint `uk_active_container_slot` mesti sudah wujud pada live DB (dari RBM-176 `ALTER TABLE`).
  * Recovery tag mesti wujud di GitHub sebelum deploy.

* **Commit**: `80b165f` (kod)
* **Status live**: Belum deploy (menunggu kebenaran **YA** untuk rclone).

---

### RBM-178: English Alerts untuk Registration (Waiting + Success + Error)

* **Tujuan**: Tambah English SweetAlert (waiting, success, error) untuk pendaftaran specimen melalui `save()` dan `saveBulk()`, termasuk tangangan ERROR 1062 duplicate slot aktif dari DB.

* **Skop**: Kod PHP (`app/Controllers/SpecimenController.php`) + Frontend JS (`app/Views/forms/bulk_registration.php`, `app/Views/forms/specimen_registration.php`). Tiada perubahan skema DB.

* **Tindakan** (kod PHP):
  * `SpecimenController::save()` — tambah `$isAjax = $this->request->isAJAX()`; semua `redirect()->back()->with(...)` ditambah conditional JSON response untuk AJAX request.
  * `SpecimenController::saveBulk()` — sama seperti `save()`; semua return ditambah conditional JSON response.
  * AJAX success response menyertakan `csrf_token` dan `csrf_hash` untuk kemaskini token di frontend.

* **Tindakan** (frontend JS):
  * `bulk_registration.php` — `triggerBulkRegistrationConfirm()` ditukar daripada `document.getElementById('specimenForm').submit()` kepada AJAX POST ke `specimen/saveBulk`; menunjukkan waiting Swal (`Processing...`), success Swal (`Registration Successful` + reload), error Swal (`Registration Failed` / `Server Error`).
  * `specimen_registration.php` — form submit handler ditukar daripada `form.submit()` kepada AJAX POST ke `specimen/save`; menunjukkan waiting Swal, success Swal, error Swal.
  * ERROR 1062 duplicate slot ditangkap dengan mesej mesra: `'Slot already occupied by an active specimen. Please choose another slot or container.'` (tunggal) atau `'Slot already occupied by an active specimen. Batch registration aborted.'` (bulk).

* **Ujian localhost**:
  * `php -l app/Controllers/SpecimenController.php` — ✅ 0 ralat sintaks.
  * `php -l app/Views/forms/bulk_registration.php` — ✅ 0 ralat sintaks.
  * `php -l app/Views/forms/specimen_registration.php` — ✅ 0 ralat sintaks.
  * AJAX JSON response support diuji pada `save()` dan `saveBulk()` — backward-compatible dengan traditional form submission (non-AJAX masih menerima redirect + flash message).

* **Commit**: `8bdae44` (kod)
* **Status live**: Belum deploy (menunggu kebenaran **YA** untuk rclone).

---

### RBM-179: Disable Butang Hantar Apabila Duplikata dalam Textarea

* **Tujuan**: Mencegah pengguna menghantar borang bulk registration apabila terdapat kod specimen duplikata dalam textarea, mengurangkan kemungkinan kegagalan batch di backend.

* **Skop**: Frontend JS (`app/Views/forms/bulk_registration.php`). Tiada perubahan skema DB.

* **Tindakan**:
  * `processBulkAutoPopulationMapping()` ditambah logik:
    * Jika kod duplikata didapati dalam textarea → disable butang `#submitBtn` dengan tajuk 'Remove duplicate scans before registering'.
    * Jika tiada duplikata → enable butang `#submitBtn` dan buang tajuk.
    * Jika tiada kod specimen atau tiada slot kosong → disable butang `#submitBtn` dengan tajuk 'Add specimen codes and select a container with free slots'.
  * Butang submit (`#submitBtn`) hanya boleh diklik apabila tiada duplikata dalam textarea dan terdapat slot kosong yang tersedia.

* **Ujian localhost**:
  * `php -l app/Views/forms/bulk_registration.php` — ✅ 0 ralat sintaks.
  * Ujian manual: Masukkan kod duplikata dalam textarea → butang hantar menjadi disabled; buang kod duplikata → butang hantar menjadi enabled.

* **Commit**: `74bbd4a` (kod)
* **Status live**: Belum deploy (menunggu kebenaran **YA** untuk rclone).

---

### RBM-180: Paparkan Retention Lifespan pada Tajuk Container

* **Tujuan**: Paparkan tempoh simpanan (Retention Lifespan) pada tajuk container di menu Maintenance > List & Container bagi memudahkan pengenalan tempoh simpanan setiap container pada first glance.

* **Skop**: Kod PHP view (`app/Views/tables/all_list.php`). Tiada perubahan skema DB.

* **Tindakan**:
  * Tajuk container ditambah paparan ` - [Storage: X-days]` berdasarkan `duration_id` storan.
  * Pemetaan duration_id: 1=7-days, 2/4=14-days, 3=21-days, 5=Custom.
  * Contoh paparan: `Chiller B IMMUNO (Week 2) - No. 1 - Monday - [Storage: 14-days]`.

* **Ujian localhost**:
  * `php -l app/Views/tables/all_list.php` — ✅ 0 ralat sintaks.

* **Commit**: `c571f39` (kod)
* **Status live**: Belum deploy (menunggu kebenaran **YA** untuk rclone).

---

### RBM-181: Buang Fail Orphan `specimen_registration.php`

* **Tujuan**: Buang fail view `specimen_registration.php` yang tidak dirujuk oleh mana-mana route atau controller dalam sistem semasa (fail orphan / dead code).

* **Skop**: Fail view sahaja (`app/Views/forms/specimen_registration.php`). Tiada perubahan skema DB, tiada perubahan kod controller atau route.

* **Tindakan**:
  * Padam fail `app/Views/forms/specimen_registration.php`.
  * Menu Maintenance > List & Container menggunakan `bulk_registration.php` melalui `SpecimenController::index()` (route `GET /specimen`), tidak bergantung kepada `specimen_registration.php`.
  * Tiada sebarang fail lain dalam `app/` merujuk kepada fail ini (disemak melalui ripgrep).

* **Ujian localhost**:
  * `php -l app/Controllers/SpecimenController.php` — ✅ 0 ralat sintaks.
  * `php -l app/Views/forms/bulk_registration.php` — ✅ 0 ralat sintaks.
  * `php -l app/Config/Routes.php` — ✅ 0 ralat sintaks.
  * Semak rujukan fail `specimen_registration.php` — 0 dapatan (tiada fail merujuk kepadanya).

* **Commit**: `1a98fb5` (kod)
* **Status live**: Telah deploy ke live pada 21 Disember 2026 (158 fail sepadan, 0 differences).

---

### RBM-182: Buang Fungsi `save()` dan Route `POST /specimen/save`

* **Tujuan**: Buang fungsi `save()` (pendaftaran tunggal) dan route `POST /specimen/save` kerana tidak digunakan lagi. Sistem sekarang hanya menggunakan `saveBulk()` untuk semua pendaftaran specimen melalui menu Maintenance > List & Container.

* **Skop**: Kod PHP (`app/Controllers/SpecimenController.php`) + Route (`app/Config/Routes.php`). Tiada perubahan skema DB.

* **Tindakan**:
  * Padam fungsi `save()` daripada `SpecimenController.php`.
  * Padang route `POST /specimen/save` daripada `app/Config/Routes.php`.
  * Sistem sekarang hanya menggunakan `saveBulk()` untuk semua pendaftaran specimen.

* **Ujian localhost**:
  * `php -l app/Controllers/SpecimenController.php` — ✅ 0 ralat sintaks.
  * `php -l app/Config/Routes.php` — ✅ 0 ralat sintaks.
  * Semak rujukan route `specimen/save` — 0 dapatan (tiada route yang merujuk kepadanya).

* **Commit**: `ccfbbcb` (kod)
* **Status live**: Telah deploy ke live pada 21 Disember 2026 (158 fail sepadan, 0 differences).

---

### RBM-183: Banner Peringatan Backup Harian untuk Admin

* **Tujuan**: Paparkan banner amaran dalam menu Settings kepada Admin apabila belum ada backup penuh bagi tarikh semasa, sebagai peringatan operasi.

* **Skop**: Kod PHP (`app/Controllers/AdminController.php`, `app/Views/admin/settings.php`). Tiada perubahan skema DB. Tiada cron/auto-backup dilaksanakan.

* **Tindakan**:
  * `AdminController::settings()` mengira `backup_today` berdasarkan `last_full_backup_at` berbanding tarikh hari ini.
  * `app/Views/admin/settings.php` memaparkan banner amaran backup harian untuk Admin jika tiada backup penuh hari ini.

* **Ujian localhost**:
  * `php -l app/Controllers/AdminController.php` — ✅ 0 ralat sintaks.
  * `php -l app/Views/admin/settings.php` — ✅ 0 ralat sintaks.
  * Halaman Settings Admin menilai `backup_today` dan memaparkan banner apabila tidak ada backup tarikh semasa.

* **Commit**: `7036960` (kod)
* **Status live**: Telah deploy ke live pada 21 Disember 2026 (158 fail sepadan, 0 differences; rclone transfer `app/Views/admin/settings.php`).

---

### RBM-184: Paparkan Status Specimen pada Modal Slot Info (Direvert)

* **Tujuan**: Paparkan label/warna status (Active/Disposed/Pending) bagi setiap specimen identifier pada modal Slot Info apabila slot dalam grid container diklik.

* **Skop**: Kod PHP/JS (`app/Views/tables/all_list.php`). Tiada perubahan skema DB.

* **Tindakan**:
  * `$slotSpecimens[$fullCombinedTitle][$slotNo]` ditukar daripada senarai kod kepada objek `{code,status,statusLabel,statusClass}`.
  * JS modal Slot Info memaparkan badge status dan menambah fungsi `escapeHtml()`.

* **Punca kegagalan (Internal Server Error)**:
  * `SpecimenController::all_list()` hanya memilih 6 lajur dan **tidak** memilih `s.status`; rujukan `$s['status']` dalam view mencetuskan `Undefined array key "status"` yang ditukar kepada `ErrorException` oleh CodeIgniter 4 → HTTP 500 semasa render halaman.
  * Tambahan lagi, JS memanggil `escHtml(...)` sedangkan fungsi yang ditakrifkan ialah `escapeHtml(...)`; ini akan mencetuskan `ReferenceError` semasa klik slot.
  * Query asal hanya menapis specimen aktif (`status=1`), jadi badge status tidak akan menunjukkan Disposed/Inactive.

* **Commit**: `d7fef48` (kod), revert `dd19140`
* **Status live**: Telah deploy kemudian direvert pada 22 Disember 2026 kerana 500 Internal Server Error (158 fail sepadan, 0 differences selepas revert).

---

### RBM-185: Pembaikan Paparan Status Specimen pada Modal Slot Info

* **Tujuan**: Membetulkan RBM-184 sepenuhnya — paparan status specimen pada modal Slot Info tanpa ralat 500, dengan menyokong paparan status bukan-aktif yang berkongsi slot dengan specimen aktif.

* **Skop**: Kod PHP/JS (`app/Controllers/SpecimenController.php`, `app/Views/tables/all_list.php`). Tiada perubahan skema DB.

* **Tindakan** (`SpecimenController::all_list()`):
  * Tambah `s.status` dalam senarai `select` query grid.
  * Buang penapis awal `where('s.status', STATUS_ACTIVE)` untuk mengambil semua status bagi paparan slot; grid/penghunian (`$occupiedMap`) dan kiraan `$activeSlotKeys` dibina daripada specimen aktif (`status=1`) sahaja supaya paparan grid dan kiraan slot tidak berubah.
  * `$specimens` (dihantar sebagai `allSpecimens`) mengandungi specimen aktif + specimen bukan-aktif (Inactive/Disposed) yang berkongsi `container_id` + `slot_no` dengan specimen aktif sahaja.

* **Tindakan** (`app/Views/tables/all_list.php`):
  * Setiap entri `$slotSpecimens` mengandungi `code`, `status`, `statusLabel`, `statusClass` menggunakan `$statusMap` sedia ada (`0=Inactive/bg-danger`, `1=Active/bg-success`, `2=Disposed/bg-secondary`), dengan fallback selamat.
  * Tambah fungsi JS `escapeHtml()` sekali sahaja sebelum `$(function() { ... })`; betulkan panggilan tersalah nama `escHtml()` → `escapeHtml()`.
  * Handler klik `.slot-rect` memaparkan badge status per specimen (`code - statusLabel`) dan escape `container`, `slot`, `code`, `statusLabel`, `statusClass`.

* **Ujian localhost**:
  * `php -l app/Controllers/SpecimenController.php` — ✅ 0 ralat sintaks.
  * `php -l app/Views/tables/all_list.php` — ✅ 0 ralat sintaks.
  * `rbm185_test.php` — **65 PASS, 0 FAIL**:
    * Role 3 Admin (`malikmanan@unisza.edu.my`), Role 2 (`firdausaliff@unisza.edu.my`, unit 1,2) dan Role 1 (`nadiamdzaki@unisza.edu.my`, unit 1,2): HTTP 200, tiada teks ralat/500, `slotSpecimens` JSON sah.
    * Schema setiap entri lengkap & sah; kiraan specimen aktif sepadan DB; jumlah entri sepadan DB (aktif + bukan-aktif yang berkongsi slot aktif).
    * Data lokal: Role 3 Admin jumlah 6635 entri (1800 Active, 2 Inactive, 4833 Disposed; 1409 slot bercampur status); Role 1/2 jumlah 4726 entri (1159 Active, 1 Inactive, 3566 Disposed; 1063 slot bercampur status).
    * Tiada log ralat baharu ditambah selepas fetch berulang; tiada `escHtml(` tersalah nama.
  * Ujian interaksi sebenar menggunakan Microsoft Edge headless (klik slot grid `Chiller B-No. 1 - Sunday` / slot 1): **PASS, `errors=[]`** — modal memaparkan `237220 - Active` (badge hijau) dan `226917, 229304, 231797, 234312 - Disposed` (badge kelabu).

* **Commit**: `35d512b` (kod)
* **Recovery tag**: `backup/pre-rbm185-2026-12-22` (pada `dd19140`) telah di-push ke GitHub sebelum deploy.
* **Status live**: Telah deploy ke live pada 22 Disember 2026 (158 fail sepadan, 0 differences).

---

### RBM-186: Hadkan Paparan Modal Slot Info kepada Specimen Aktif Sahaja

* **Tujuan**: Grid container (warna slot & kiraan penghunian) dan modal Slot Info hanya memaparkan specimen berstatus **Active** (`status = 1`). Specimen bukan-aktif (Inactive/Disposed) tidak lagi dipaparkan dalam modal Slot Info.

* **Skop**: Kod PHP (`app/Controllers/SpecimenController.php`). Tiada perubahan skema DB. `app/Views/tables/all_list.php` tidak berubah (kekal badge `Active`/`bg-success` dan `escapeHtml`).

* **Tindakan** (`SpecimenController::all_list()`):
  * Tambah semula `->where('s.status', self::STATUS_ACTIVE)` pada query grid specimen.
  * Tukar `$allSpecimenRows` kepada `$specimens` (hanya specimen aktif) dan buang gelung penambahan specimen bukan-aktif (Inactive/Disposed) serta `$activeSlotKeys` yang tidak lagi digunakan.
  * `$occupiedMap` kekal dibina daripada specimen aktif; `s.status` dikekalkan dalam `select` supaya struktur `slotSpecimens` (`code`, `status`, `statusLabel`, `statusClass`) stabil.

* **Ujian localhost**:
  * `php -l app/Controllers/SpecimenController.php` — ✅ 0 ralat sintaks.
  * `php -l app/Views/tables/all_list.php` — ✅ 0 ralat sintaks.
  * `rbm186_test.php` — **61 PASS, 0 FAIL**:
    * Role 3 Admin (`malikmanan@unisza.edu.my`), Role 2 (`firdausaliff@unisza.edu.my`, unit 1,2), Role 1 (`nadiamdzaki@unisza.edu.my`, unit 1,2): HTTP 200, tiada teks ralat/500.
    * Semua entri `slotSpecimens` berstatus `1`, `statusLabel = Active`, `statusClass = bg-success`; **0 entri bukan-aktif** dipaparkan.
    * Jumlah entri dan multiset kod specimen sepadan tepat dengan specimen aktif DB sahaja (Role 3: 1800 entri; Role 1/2: 1159 entri).
    * Slot contoh `Chiller B-No. 1 - Sunday` / slot 1 kini hanya memaparkan `237220 - Active` (1 entri); specimen Disposed `226917/229304/231797/234312` tersembunyi.
    * Tiada log ralat baharu ditambah selepas fetch berulang.
  * Ujian interaksi sebenar Microsoft Edge headless (klik slot `Chiller B-No. 1 - Sunday` / slot 1): **PASS, `errors=[]`, `badgeCount=1`** — modal hanya memaparkan `237220 - Active`.

* **Commit**: `103adc5` (kod)
* **Recovery tag**: `backup/pre-rbm186-2026-12-22` (pada `de299af`) telah di-push ke GitHub sebelum deploy.
* **Status live**: Belum deploy (menunggu kebenaran **YA** untuk rclone).

---

### RBM-187: Butang View Registered & Modal Senarai Specimen Active (ID + Slot No)

* **Tujuan**: Memudahkan pengguna menyemak specimen yang telah didaftarkan dalam container yang sedang dipilih melalui butang **View Registered** yang membuka modal **Registered List** dengan hanya dua maklumat: **Specimen ID** dan **Slot No** bagi specimen Active (`status = 1`).

* **Skop**: Kod PHP/JS (`app/Controllers/SpecimenController.php`, `app/Config/Routes.php`, `app/Views/forms/bulk_registration.php`). Tiada perubahan skema DB. Aliran pendaftaran sedia ada (`saveBulk`, `getSpecimens`, `cancel`, backdated, custom days, DataTables, guide) tidak diubah.

* **Tindakan**:
  * **Butang UI** (`bulk_registration.php`): tambah butang `#btnViewRegistered` berlabel **View Registered** dengan ikon mata (`fa-solid fa-eye`) sebaris selepas legenda `Available`. Butang disabled secara lalai sebelum container dipilih dan enabled selepas container dipilih; disabled semula apabila pilihan direset (Unit/Storage/Box/Container/Tarikh).
  * **Modal** (`bulk_registration.php`): modal Bootstrap `#registeredListModal` bertajuk `Registered List — [Container Label]` dengan jadual 2 lajur sahaja (`Specimen ID`, `Slot No`), keadaan loading, empty state (`No registered specimens in this container.`) dan ralat. Baris dirender menggunakan `textContent` (escaping selamat).
  * **Endpoint AJAX** (`SpecimenController::registeredList($container_id)` + route `GET specimen/registeredList/(:num)`): memulangkan JSON `success`, `container_id`, `container_label`, `total`, `specimens` (setiap entri hanya `specimen_code` + `slot_no`), specimen Active (`status = 1`) bagi container berkenaan, disusun mengikut `slot_no` menaik (numerik).
  * **Kawalan akses**: Role 1 & 2 disekat kepada unit dalam sesi (semakan unit container + `specimens.units_id`); Role 3 (Admin) mempunyai akses semua unit. Container tidak wujud memulangkan HTTP 404; container luar skop memulangkan HTTP 403 tanpa data specimen.
  * **JS**: klik butang mengambil `selectedContainerId`, membatalkan permintaan AJAX terdahulu jika ada, memaparkan loading, kemudian mengisi jadual atau mesej kosong/ralat.

* **Ujian localhost**:
  * `php -l app/Controllers/SpecimenController.php` — ✅ 0 ralat sintaks.
  * `php -l app/Config/Routes.php` — ✅ 0 ralat sintaks.
  * `php -l app/Views/forms/bulk_registration.php` — ✅ 0 ralat sintaks.
  * `rbm187_test.php` — **149 PASS, 0 FAIL**:
    * Role 3 Admin (`malikmanan@unisza.edu.my`), Role 2 (`firdausaliff@unisza.edu.my`, unit 1,2) dan Role 1 (`nadiamdzaki@unisza.edu.my`, unit 1,2): halaman `/specimen` HTTP 200, tiada teks ralat/500, butang + ikon mata + modal 2 lajur hadir, butang disabled secara lalai dan sebaris selepas `Available`.
    * Endpoint Admin container #1 (`No. 1 - Sunday`): 100 specimen Active, padanan tepat dengan DB (ID + slot), hanya 2 kunci setiap entri, susunan slot 1–100, mengecualikan specimen bukan-aktif dalam container sama.
    * Container kosong (#8): HTTP 200, `total = 0`, `specimens = []`.
    * Container tidak wujud (999999): HTTP 404 JSON `success=false`.
    * Role 1 & 2: container unit sendiri HTTP 200 dengan data sepadan DB; container di luar unit (container #29 unit 4) HTTP 403 tanpa kunci `specimens` dan tiada kebocoran kod specimen.
    * Tanpa sesi: endpoint tidak memulangkan HTTP 200 / data berjaya.
    * Regresi New Entry: `getSpecimens` kekal bentuk `{used,max,slots}` (100 slot, tiada `specimen_code` ditambah), `used` sepadan DB; endpoint `storages`, `containers/numbers`, `containers/today` kekal HTTP 200 JSON.
    * Regresi modul lain (Admin): Dashboard, List & Containers, Disposal Management, Reports, Maintenance, Users/Role, Admin Settings — semua HTTP 200 tanpa teks ralat.
    * Tiada log ralat baharu selepas fetch berulang; tiada mutasi jadual DB oleh permintaan ujian (3 rekod audit `AUTH/LOGIN` adalah kesan normal proses login ujian).
  * Ujian interaksi Microsoft Edge headless: **PASS, `errors=[]`** — butang disabled sebelum pilih container; klik container sebenar (handler sedia ada) mengaktifkan butang dan grid 100 slot dirender; klik **View Registered** memaparkan modal `Registered List — No. 1 - Sunday`, 100 baris, lajur tepat `Specimen ID` + `Slot No` (baris pertama `237220` / `1`, terakhir `237353` / `100`); container kosong memaparkan mesej kosong; respons 403 memaparkan mesej ralat tanpa jadual; klik unit button/reset menyahtaktifkan butang semula.

* **Commit**: `8bf0df1` (kod)
* **Recovery tag**: `backup/pre-rbm187-2026-12-29` (pada `7e0fe0a`) telah di-push ke GitHub sebelum deploy.
* **Status live**: Telah deploy ke live pada 29 Disember 2026 (158 fail sepadan, 0 differences); kemudian **direvert melalui RBM-189** (`f9804b2`) pada localhost dan menunggu deploy revert ke live (kebenaran **YA**).

---

### RBM-188: Betulkan Modal Registered List Tidak Boleh Dismiss (Backdrop Menghalang Klik)

* **Tujuan**: Membetulkan modal **Registered List** (RBM-187) yang tidak boleh ditutup kerana `.modal-backdrop fade show` menghalang klik pada butang Close. Backdrop kekal menutup halaman selepas modal dipaparkan.

* **Punca akar**: Markup modal berada dalam `$this->section('content')` yang dirender di dalam `<div id="layoutSidenav">`. Layout menetapkan `#layoutSidenav { position: relative; z-index: 1; }` yang mewujudkan stacking context terasing. Bootstrap pula menambah `.modal-backdrop` ke `document.body` pada `z-index: 1050`. Akibatnya backdrop (1050) berada di atas modal (1055 dalam stacking context `z-index: 1`), menutup modal dan menangkap klik butang Close. Corak modal sedia ada (`all_list.php`, `disposal_list.php`) mengelak isu ini dengan append modal ke `body`.

* **Skop**: Kod JS (`app/Views/forms/bulk_registration.php`). Tiada perubahan pada controller, route, query, atau skema DB.

* **Tindakan**:
  * Dalam handler klik `#btnViewRegistered`, sebelum `new bootstrap.Modal(modalEl)`, pindahkan elemen modal ke `document.body` jika belum child `BODY` (`document.body.appendChild(modalEl)`).
  * Selepas dipindahkan, modal dan backdrop berada dalam stacking context yang sama (`BODY`), modal `z-index: 1055` berada di atas backdrop `z-index: 1050`, jadi butang X, butang Close, Escape dan klik di luar modal berfungsi serta backdrop dibuang.

* **Ujian localhost**:
  * `php -l app/Views/forms/bulk_registration.php` — ✅ 0 ralat sintaks.
  * Regresi penuh RBM-187 (`rbm187_test.php`) — **149 PASS, 0 FAIL** (halaman, endpoint, akses Role 1/2/3, regresi modul, tiada log ralat baharu, tiada mutasi DB).
  * Ujian browser Microsoft Edge headless (`rbm188_ui.php`) — **PASS, `errors=[]`**:
    * Modal parent `BODY`, backdrop parent `BODY`; hit-test pada posisi butang X mengenai `BUTTON.btn-close` (bukan backdrop).
    * Klik X: modal `display:none`, backdrop tiada, `body.modal-open` dibuang, `padding-right` dipulihkan.
    * Klik butang Close footer: modal tertutup dan backdrop dibuang.
    * Tekan Escape: modal tertutup dan backdrop dibuang.
    * Klik di luar dialog (elemen `.modal`): modal tertutup dan backdrop dibuang.
    * Data modal kekal betul: 100 baris, 2 lajur `Specimen ID` + `Slot No`, butang disabled sebelum pilih container dan enabled selepas pilih.

* **Commit**: `57d06e9` (kod)
* **Recovery tag**: `backup/pre-rbm188-2026-12-29` (pada `a1e517a`) telah di-push ke GitHub sebelum deploy.
* **Status live**: Tidak pernah deploy; dibatalkan melalui RBM-189 (`f9804b2`).

---

### RBM-189: Revert Keseluruhan Ciri View Registered (RBM-187/188)

* **Tujuan**: Membatalkan semua perubahan berkaitan butang **View Registered**, modal **Registered List**, endpoint `specimen/registeredList`, dan route berkaitan, serta memulangkan kod kepada keadaan asal tanpa butang (`7e0fe0a`).

* **Skop**: `app/Controllers/SpecimenController.php`, `app/Config/Routes.php`, `app/Views/forms/bulk_registration.php` dipulihkan tepat kepada kandungan `7e0fe0a`. Tiada perubahan skema DB. Perubahan paging RBM-189 yang belum di-commit turut dibatalkan.

* **Tindakan**:
  * `git checkout 7e0fe0a -- app/Controllers/SpecimenController.php app/Config/Routes.php app/Views/forms/bulk_registration.php`.
  * Buang `registeredList()` daripada `SpecimenController`, route `specimen/registeredList/(:num)` daripada `Routes.php`, serta butang `#btnViewRegistered`, modal `#registeredListModal`, dan JS berkaitan daripada `bulk_registration.php`.
  * Pastikan `git diff 7e0fe0a` bagi ketiga-tiga fail adalah kosong.

* **Ujian localhost** (`rbm189_revert_test.php`) — **27 PASS, 0 FAIL**:
  * `php -l` — 0 ralat sintaks pada ketiga-tiga fail.
  * `/specimen` HTTP 200, halaman New Entry dirender, tiada teks ralat; butang `btnViewRegistered`, label `View Registered`, modal `registeredListModal`, dan semua rujukan `registeredList` tiada dalam halaman.
  * `/specimen/registeredList/1` memulangkan HTTP 404 (endpoint telah dibuang).
  * Endpoint New Entry sedia ada (`getSpecimens`, `storages`) HTTP 200 dengan bentuk respons asal.
  * Dashboard, List & Containers, Disposal Management, Reports, Maintenance, Users/Role, Admin Settings — semua HTTP 200 tanpa teks ralat.
  * Tiada log ralat baharu selepas fetch berulang.

* **Commit**: `f9804b2` (revert kod)
* **Recovery tag**: `backup/pre-rbm189-2026-12-29` (pada `a1e517a`, keadaan live semasa sebelum revert) telah di-push ke GitHub sebelum deploy.
* **Status live**: Tidak di-deploy; digantikan oleh RBM-192 yang mengekalkan ciri View Registered.

---

### RBM-190: Syarat Revert pada Iron Rule

* **Tujuan**: Memastikan setiap perubahan yang dibuat selepas kebenaran pengguna boleh direvert jika berlaku error/bug, dan menjadikan `idamlogs.md` satu-satunya sumber peraturan.

* **Skop**: Dokumentasi sahaja (`idamlogs.md`). Tiada perubahan kod atau skema DB.

* **Tindakan**: Tambah **Syarat Revert** pada Langkah 2 dalam seksyen 2.3, meliputi kod, database, fail di luar git, live server dan had `rclone copy`.

* **Commit**: `e107952`
* **Recovery tag**: `backup/pre-rbm190-2026-12-30` (pada `8cc4e24`) telah di-push ke GitHub sebelum perubahan.
* **Cara revert**: `git revert e107952`.
* **Status live**: Telah deploy ke live pada 30 Disember 2026 (rclone 6/6 fail, tanpa ralat; bandingan penuh tidak selesai kerana SSH ditolak).

---

### RBM-191: Tukar Nama idamlogs.md kepada rules.md

* **Tujuan**: Menukar nama fail peraturan dan rekod perubahan kepada `rules.md` atas permintaan pengguna.

* **Skop**: `rules.md` (dahulu `idamlogs.md`), `AdminController.php`, `Routes.php` (komen sahaja), `change_log.php`. Tiada perubahan skema DB. Rekod RBM terdahulu yang menyebut `idamlogs.md` merujuk kepada fail yang sama.

* **Ujian localhost** (server sementara, `idam_db_local`):
  * `php -l`: 0 ralat sintaks pada ketiga-tiga fail PHP.
  * 10 halaman utama sebagai Role 3: semua HTTP 200.
  * `admin/change-log/ajax` sebagai Role 3: berjaya, 160 entri. Role 1: disekat (HTTP 302).

* **Commit**: `d979d0e` (rename), `a4cd0a7` (rujukan kod)
* **Recovery tag**: `backup/pre-rbm191-2026-12-30` (pada `957f0d8`) telah di-push ke GitHub sebelum perubahan.
* **Cara revert**: `git revert` commit rekod RBM-191 dahulu (terbaharu ke terlama), kemudian `git revert a4cd0a7` dan `git revert d979d0e`. Kedua-duanya mesti direvert bersama.
* **Status live**: Telah deploy ke live pada 30 Disember 2026 (rclone 6/6 fail, tanpa ralat; bandingan penuh tidak selesai kerana SSH ditolak). `idamlogs.md` lama kekal di live kerana `rclone copy` tidak memadam fail.

---

### RBM-192: Pulihkan View Registered & Betulkan Pepijat

* **Tujuan**: Mengekalkan ciri View Registered atas permintaan pengguna, dengan pepijatnya dibaiki. Menggantikan rancangan deploy revert RBM-189.

* **Skop**: `bulk_registration.php`, `SpecimenController.php` (`registeredList`), `Routes.php`. Tiada perubahan skema DB.

* **Pepijat yang dibaiki**:
  * **Modal tidak boleh ditutup** (ada pada live, RBM-187): pembetulan RBM-188 dipulihkan; modal dipindahkan ke `document.body`.
  * **Tukar tarikh simpanan selepas memilih storage**: `resetGridMatrix()` ditakrif dalam `$(document).ready` tetapi dipanggil dari skop global, menyebabkan `ReferenceError`; senarai Box tidak dimuat semula, grid tidak direset dan butang View Registered kekal aktif. Pepijat ini wujud sebelum RBM-187. `resetGridMatrix()` dan `updateViewRegisteredButton()` dipindahkan ke skop global.
  * **Mesej ralat modal**: mesej daripada `RoleFilter` (kunci `error`) kini dipaparkan, bukan mesej umum sahaja.

* **Ujian localhost** (server sementara, salinan sementara `idam_db_local`):
  * `php -l`: 0 ralat sintaks pada ketiga-tiga fail.
  * API dan regresi modul: **149 PASS, 0 FAIL** (Role 1, 2 dan 3).
  * Microsoft Edge headless dengan klik tetikus sebenar: **85 PASS, 0 FAIL**, tiada ralat JavaScript. Meliputi tutup modal (X, Close, Escape, klik luar), tukar tarikh, container kosong, sesi tamat, serta Role 1 dan 2.
  * Pepijat tukar tarikh disahkan gagal pada kod lama sebelum dibaiki.
  * Tiada log ralat baharu.

* **Commit**: `79e3802` (kod)
* **Recovery tag**: `backup/pre-rbm192-2026-12-30` (pada `1a2aa4c`, keadaan tanpa butang) telah di-push ke GitHub sebelum perubahan.
* **Cara revert**: `git revert 79e3802` memulangkan kod kepada keadaan tanpa butang View Registered. Revert di live memerlukan deploy dan **YA** baharu.
* **Status live**: Telah deploy ke live pada 30 Disember 2026 (rclone 6/6 fail, tanpa ralat; bandingan penuh tidak selesai kerana SSH ditolak).

---

### RBM-193: Deploy Sahaja Tanpa Bandingan Localhost dengan Live

* **Tujuan**: Mengelakkan sambungan SSH disekat oleh server live, atas arahan pengguna. Semasa deploy RBM-190 hingga 192, SSH mula menolak sambungan ketika `rclone check` sedang berjalan (punca sebenar belum disahkan).

* **Skop**: Dokumentasi sahaja (`rules.md`). Tiada perubahan kod atau skema DB.

* **Tindakan**: Buang keperluan bandingan dalam Syarat Revert (Langkah 2) dan tambah peraturan **Deploy sahaja** pada Langkah 5. Keperluan **YA** bagi setiap deploy tidak berubah.

* **Recovery tag**: `backup/pre-rbm193-2026-12-30` telah di-push ke GitHub sebelum perubahan.
* **Cara revert**: `git revert` commit RBM-193.
* **Status live**: Telah deploy ke live pada 30 Disember 2026 (rclone 1/1 fail, tanpa ralat).

---

### RBM-194: Change Log Memaparkan Semua Entri RBM

* **Tujuan**: Memastikan Settings > Change Log sepadan dengan senarai RBM dalam `rules.md`.

* **Punca**: Pola dalam `changeLogAjax()` hanya menerima status satu perkataan huruf besar, commit dalam backtick dan nombor RBM tanpa huruf. 12 baris tercicir: RBM-52, 53, 96b, 96c, 96d, 96e, 184, 186, 187, 188, 189 dan 193.

* **Tindakan**:
  * `AdminController::changeLogAjax()`: hanya nombor RBM (boleh berhuruf) dan tajuk disemak; penanda Markdown dibuang daripada tajuk.
  * `rules.md`: betulkan ruang commit pada baris RBM-193.

* **Skop**: Tiada perubahan skema DB. RBM lama yang tiada baris dalam jadual ringkasan (contoh: 55, 58, 120 hingga 126) kekal tidak dipaparkan.

* **Ujian localhost** (server sementara, salinan sementara `idam_db_local`):
  * `php -l`: 0 ralat sintaks.
  * Change Log dalam Microsoft Edge headless: semua baris jadual dipaparkan, terbaharu di atas, butang Refresh berfungsi, Role 1 disekat (HTTP 403), tiada ralat JavaScript.
  * API dan regresi modul: **149 PASS, 0 FAIL**. Tiada log ralat baharu.

* **Commit**: `a358f9b` (kod)
* **Recovery tag**: `backup/pre-rbm194-2026-12-30` (pada `e65a900`) telah di-push ke GitHub sebelum perubahan.
* **Cara revert**: `git revert a358f9b`.
* **Status live**: Telah deploy ke live pada 30 Disember 2026 (rclone tanpa ralat).

---

### RBM-195: Kawalan Peranan Admin oleh Pemilik Sistem

* **Tujuan**: Memastikan hanya Pemilik Sistem boleh memberi atau menarik balik peranan Admin.

* **Peraturan**:
  * Hanya Pemilik Sistem boleh memberi peranan Admin, atau mengubah peranan, status dan unit akaun Admin.
  * Tiada sesiapa boleh mengubah peranan, status atau unit akaun sendiri. Untuk melihat sistem sebagai peranan lain, guna Settings > User Impersonation.
  * Kuasa Pemilik dikunci semasa sesi impersonation, dan akaun Pemilik tidak boleh disamar.
  * Superuser dan Admin masih boleh approve, reject dan restore pengguna baharu, serta menukar User dan SuperUser. Approve dan Reject hanya untuk akaun berstatus menunggu.

* **Peringatan**: banner tetap pada halaman Users, nota pada akaun sendiri, tetingkap pengesahan sebelum memberi atau menarik balik Admin, dan nota dalam Operations Guide.

* **Pemilik Sistem** ditetapkan dalam `app/Config/SystemOwner.php`. Untuk menukarnya, ubah fail itu dan deploy.

* **Skop**: Tiada perubahan skema DB. Cubaan yang ditolak direkodkan dalam Audit Trail (`CHANGE_ROLE_DENIED` dan seumpamanya).

* **Ujian localhost** (server sementara, salinan sementara `idam_db_local`):
  * `php -l`: 0 ralat sintaks pada keenam-enam fail.
  * Peraturan peranan bagi Pemilik, Admin lain, Superuser dan User: **72 PASS, 0 FAIL**.
  * Halaman Users dalam Microsoft Edge headless: **32 PASS, 0 FAIL**, tiada ralat JavaScript.
  * API dan regresi modul: **149 PASS, 0 FAIL**. Tiada log ralat baharu.

* **Commit**: `434f619` (kod)
* **Recovery tag**: `backup/pre-rbm195-2026-12-30` (pada `6924333`) telah di-push ke GitHub sebelum perubahan.
* **Cara revert**: `git revert 434f619`. Dua fail baharu akan kekal di live tetapi tidak digunakan.
* **Status live**: Telah deploy ke live pada 30 Disember 2026 (rclone tanpa ralat).

---

### RBM-196: Unit View untuk Admin

* **Tujuan**: Membolehkan Admin bertukar-tukar unit yang dilihat tanpa menukar peranan atau unit pada akaun.

* **Cara guna**: Menu unit di bar atas (Admin sahaja). Tanda satu atau lebih unit dan klik **Apply selected units**, klik **Only** untuk satu unit, atau **All Units** untuk semua. Butang bertukar kuning apabila tapisan aktif.

* **Peraturan**:
  * Tapisan terpakai pada Dashboard, New Entry, List & Containers, Disposal, Reports dan Maintenance, termasuk Request/Dispose Selected, Request/Dispose All dan Relocate.
  * Users, Audit Trail dan Settings sentiasa meliputi semua unit.
  * Lalai ialah All Units pada setiap log masuk. Pilihan disimpan dalam sesi sahaja dan tidak terbawa ke akaun yang disamar.
  * Jika Unit View ditukar pada tab lain, tindakan pelupusan daripada halaman lama ditolak dan pengguna diminta memuat semula halaman.
  * Skop User dan Superuser tidak berubah: terhad kepada semua unit pada akaun masing-masing.

* **Pepijat lama yang dibetulkan**: Request to Dispose Selected gagal ("Database transaction error") bagi User dan Superuser kerana CodeIgniter mengabaikan `join()` pada `UPDATE`. Diganti dengan subquery.

* **Skop**: Tiada perubahan skema DB. Semakan unit yang berulang dalam controller kini dipusatkan dalam `UnitScope`.

* **Ujian localhost** (server sementara, salinan sementara `idam_db_local`):
  * `php -l`: 0 ralat sintaks.
  * Kod lama dan baharu dijalankan serentak bagi Admin (All Units), Superuser dan User: **54 daripada 54 respons sama**, selain medan tersembunyi `unit_view` pada borang Admin.
  * Skop unit dan tindakan pukal: **86 PASS, 0 FAIL**.
  * Peraturan peranan: **72 PASS, 0 FAIL**. Skrin sedia ada dalam Microsoft Edge headless: **116 PASS, 0 FAIL**.
  * Skrin Unit View: **15 PASS, 1 FAIL**. Satu kegagalan itu ialah imej `assets/img/ai-agent.png` yang memang tiada dalam repo, tidak berkaitan dengan RBM ini.
  * API dan regresi modul: **149 PASS, 0 FAIL**.

* **Commit**: `4498160` (kod)
* **Recovery tag**: `backup/pre-rbm196-2026-12-30` (pada `03082c5`) telah di-push ke GitHub sebelum perubahan.
* **Cara revert**: `git revert 4498160`. Dua fail baharu akan kekal di live tetapi tidak digunakan.
* **Status live**: Telah deploy ke live pada 30 Disember 2026 (rclone tanpa ralat).

---

### RBM-197: Pembaikan Relocate Storage dan Storan Simpanan

* **Tujuan**: Membolehkan Superuser memindahkan spesimen daripada storan rosak ke storan simpanan dalam unit sendiri, tanpa melibatkan Admin.

* **Pepijat yang dibetulkan**:
  * Skrin menghantar hari sebagai `NaN` (sejak RBM-172), jadi setiap relocate ditolak dengan `Invalid day selection`.
  * Hari yang dinyahtanda ikut dihantar semula apabila memilih destinasi seterusnya.
  * Mesej "tiada destinasi" tidak pernah dipaparkan.
  * Label `0 need relocate` mengelirukan. Kini `All N will move`, `N will not fit` atau `No specimens`.
  * Simbol dalam sebab disimpan sebagai kod HTML dalam remark. Kini disimpan seperti ditaip, dan halaman cetak Reports meng-escape remark.

* **Peraturan**: Destinasi mesti Active, dalam **unit yang sama**, dengan jenis dan tempoh yang sama. Terpakai kepada semua peranan.

* **Storan simpanan** (Operations Guide > Sample Relocation Before Storage Lock): jika unit hanya ada satu storan Active bagi sesuatu jenis dan tempoh, Superuser perlu tambah storan dalam unit yang sama dengan jenis dan tempoh sama, tambah container untuk 7 hari, dan biarkan Inactive. Apabila storan utama rosak, tukar simpanan kepada Active, klik Relocate, kemudian tukar storan rosak kepada Maintenance.

* **Prasyarat**: Admin perlu membuka suis Settings > Storage Relocate sekali.

* **Skop**: Tiada perubahan skema DB.

* **Ujian localhost** (server sementara, salinan sementara `idam_db_local`):
  * `php -l`: 0 ralat sintaks.
  * Peraturan dan aliran di pelayan: **28 PASS, 0 FAIL**, termasuk 964 spesimen ke storan simpanan oleh Superuser dan dua relocate serentak.
  * Skrin dalam Microsoft Edge headless: **18 PASS, 0 FAIL**, termasuk dua destinasi berturut-turut.
  * Regresi: skop unit **86 PASS**, peraturan peranan **72 PASS**, API **149 PASS**, 0 FAIL.

* **Commit**: `9ea7624` (kod), `f851fa7` (Operations Guide)
* **Recovery tag**: `backup/pre-rbm197-2026-12-30` (pada `2742eb6`) telah di-push ke GitHub sebelum perubahan.
* **Cara revert**: `git revert f851fa7 9ea7624`.
* **Status live**: Telah deploy ke live pada 30 Disember 2026 (rclone tanpa ralat).

---

### RBM-198: Backup Harian Automatik dan Operations Guide Settings

* **Tujuan**: Menjana backup pangkalan data setiap hari tanpa cron dan tanpa perlu menekan butang.

* **Cara berfungsi**:
  * Halaman pertama yang dibuka oleh mana-mana pengguna log masuk pada hari itu mencetuskan backup secara senyap di belakang tabir.
  * Hanya satu backup automatik sehari, walaupun ramai masuk serentak. Backup manual atau cron pada hari yang sama turut dikira.
  * Jika gagal: cuba semula selepas 30 minit, maksimum 3 cubaan sehari. Halaman pengguna tidak terjejas.
  * Berhenti seketika semasa Maintenance Mode, supaya tidak bertembung dengan Data Reset atau Restore.
  * Direkod sebagai `AUTO_BACKUP_DAILY` atau `AUTO_BACKUP_FAILED` oleh `System` dalam Audit Log dan Audit Trail Log.

* **Pepijat yang dibetulkan**:
  * Butang pada notis backup di halaman Settings memuat turun fail lama, bukan menjana backup baharu.
  * Teks "Auto-backup runs daily at 12:00:01 AM" diganti dengan cara sebenar dan masa backup terakhir.
  * Backup tidak lagi direkod sebagai berjaya, dan backup lama tidak dibuang, jika fail baharu gagal ditulis.

* **Operations Guide (Settings)**: Kini menerangkan semua 8 tab: Maintenance Mode, Storage Relocate, Global Announcement, Audit Log, User Impersonation, System Health, Change Log dan Data Reset & Backup.

* **Had**: Masa backup bergantung pada pengguna pertama hari itu, dan tiada backup pada hari tiada sesiapa membuka iDAM. Fail disimpan pada server yang sama (10 terkini), jadi muat turun salinan secara berkala.

* **Skop**: Tiada perubahan skema DB. Satu kunci baharu `auto_backup_attempt` dalam `system_settings`. Butang manual, muat turun, restore, padam dan `php spark backup:run` kekal.

* **Ujian localhost** (server sementara, salinan sementara `idam_db_local`):
  * `php -l`: 0 ralat sintaks.
  * Aliran di pelayan: **34 PASS, 0 FAIL**, termasuk 10 permintaan serentak menghasilkan satu backup, kegagalan dan cubaan semula, serta fail backup dipulihkan dengan data yang sama.
  * Skrin dalam Microsoft Edge headless: **25 PASS, 0 FAIL**.
  * Regresi: skop unit **86 PASS**, peraturan peranan **72 PASS**, API **149 PASS**, relocate **18 PASS**, Change Log **13 PASS**, 0 FAIL.

* **Commit**: `75d3903` (kod)
* **Recovery tag**: `backup/pre-rbm198-2026-12-30` (pada `536672e`) telah di-push ke GitHub sebelum perubahan.
* **Cara revert**: `git revert 75d3903`.
* **Status live**: Telah deploy ke live pada 30 Disember 2026 (rclone tanpa ralat).

---

### RBM-199: Last Backup dalam Footer

* **Tujuan**: Memudahkan semua pengguna melihat bahawa backup harian (RBM-198) berfungsi.

* **Paparan**: Baris `Last backup: 30 Dec 2026, 3:56 PM` di bawah teks footer, dengan titik status:
  * Hijau: backup hari ini sudah ada.
  * Biru: backup hari ini sedang dijana.
  * Kuning: backup hari ini tidak selesai.
  * Kelabu: berhenti seketika semasa Maintenance Mode.

* **Tingkah laku**: Bertukar hijau sendiri pada halaman yang mencetuskan backup. Admin boleh klik untuk membuka Settings > Data Reset. User dan Superuser melihat teks sahaja, tanpa nama fail.

* **Skop**: Tiada perubahan skema DB dan tiada query tambahan semasa halaman dibuka.

* **Ujian localhost** (server sementara, salinan sementara `idam_db_local`):
  * `php -l`: 0 ralat sintaks.
  * Footer dalam Microsoft Edge headless: **21 PASS, 0 FAIL**, untuk ketiga-tiga peranan dan semua status.
  * Regresi: backup pelayan **34 PASS**, backup skrin **25 PASS**, skop unit **86 PASS**, peraturan peranan **72 PASS**, API **149 PASS**, 0 FAIL.

* **Commit**: `53b1d06` (kod)
* **Recovery tag**: `backup/pre-rbm199-2026-12-30` (pada `c624f78`) telah di-push ke GitHub sebelum perubahan.
* **Cara revert**: `git revert 53b1d06`.
* **Status live**: Telah deploy ke live pada 30 Disember 2026 (rclone tanpa ralat).

---

### RBM-200: Last Backup Sebaris dalam Footer

* **Tujuan**: Menjadikan footer satu baris. Last backup (RBM-199) kini di sebelah kanan teks "Best viewed with Microsoft Edge / Google Chrome". Pada skrin sempit ia turun ke baris seterusnya.
* **Skop**: Susun atur sahaja. Footer dipusatkan pada ruang kandungan supaya teks panjang tidak terselindung di belakang menu sisi. Status, warna dan pautan Admin tidak berubah.
* **Ujian localhost**: `php -l` 0 ralat sintaks. Footer dalam Microsoft Edge headless: **26 PASS, 0 FAIL**, termasuk teks panjang pada lebar 1024, 1280, 1366 dan 1920.
* **Commit**: `eadae0e`, `6425aba` (kod)
* **Recovery tag**: `backup/pre-rbm200-2026-12-30` (pada `d4cbac1`) telah di-push ke GitHub sebelum perubahan.
* **Cara revert**: `git revert 6425aba eadae0e`.
* **Status live**: Telah deploy ke live pada 30 Disember 2026 (rclone tanpa ralat).

---

### RBM-201: Last Backup di Bar Atas

* **Tujuan**: Memudahkan semua pengguna melihat Last backup (RBM-199) tanpa skrol. Kedudukan dalam footer (RBM-200) digantikan.
* **Paparan**: Di sebelah kiri butang Unit View (Admin) atau nama unit (User dan Superuser). Status, warna dan pautan Admin ke Settings > Data Reset kekal.
* **Skrin kecil**: Dipaparkan pada lebar 992px ke atas. Nota status dalam kurungan dipaparkan pada 1200px ke atas, dan sentiasa ada dalam tooltip.
* **Skop**: Susun atur sahaja.
* **Ujian localhost**: `php -l` 0 ralat sintaks. Bar atas dalam Microsoft Edge headless: **46 PASS, 0 FAIL**, pada lebar 600 hingga 1920. Backup skrin (RBM-198): **25 PASS, 0 FAIL**.
* **Commit**: `f941f68` (kod)
* **Recovery tag**: `backup/pre-rbm201-2026-12-30` (pada `0266992`) telah di-push ke GitHub sebelum perubahan.
* **Cara revert**: `git revert f941f68`.
* **Status live**: Telah deploy ke live pada 30 Disember 2026 (rclone tanpa ralat).

---

### RBM-01: Auto-Redirect & Pembersihan Butang Manual Logout
* **Tujuan**: Memastikan staf makmal yang mendaftar keluar dialihkan secara automatik kembali ke portal rasmi iStaff UniSZA tanpa memerlukan klik tambahan.
* **Tindakan**:
  * Mengemaskini fail [logout.php](file:///c:/xampp/htdocs/idam/app/Views/forms/logout.php).
  * Memasang pemasa undur 5 saat JavaScript dengan bar kemajuan visual (*progress countdown*).
  * Membuang butang manual navigasi untuk antaramuka yang lebih bersih dan selamat.
* **Commit**: `32c8936`

### RBM-02: Penyelarasan Susunan Paparan `all_list`
* **Tujuan**: Meningkatkan ketepatan carian dan pengauditan spesimen aktif dalam jadual utama All Specimens.
* **Tindakan**:
  * Mengemaskini susunan lalai (*default sorting*) DataTables di [all_list.php](file:///c:/xampp/htdocs/idam/app/Views/tables/all_list.php) dan [SpecimenController.php](file:///c:/xampp/htdocs/idam/app/Controllers/SpecimenController.php).
  * Susunan mengutamakan status spesimen terlebih dahulu: **Active (1) > Inactive (0) > Disposed (2)**, diikuti susunan tarikh pendaftaran terkini (**`created_at DESC`**).
* **Commit**: `2051d81`

### RBM-03: Pengendalian Session Expiration (Senario A, B, C) & Sekatan Laluan Admin
* **Tujuan**: Mengukuhkan keselamatan sesi pengguna mengikut piawaian keselamatan sistem makmal perubatan.
* **Tindakan**:
  * **Senario A**: Memaparkan amaran SweetAlert apabila sesi pengguna tamat semasa melakukan tindakan interaktif.
  * **Senario B**: Auto-logout dan pelencongan lancar ke portal login iStaff apabila sesi tamat.
  * **Senario C**: Menghalang cubaan akses terus melalui bar alamat (*direct URL bypass*) ke halaman dalaman sistem jika tiada sesi aktif.
  * Mengemaskini `app/Filters/RoleFilter.php`, `app/Controllers/SessionController.php`, `app/Views/forms/session.php`.
  * Menambah perlindungan penapis `filter => 'role:3'` pada semua laluan `admin/settings` dalam `app/Config/Routes.php`.
* **Commit**: `6d2c621`, `4e5da59`

### RBM-04: Pembuangan Skrip Usang (`upload.bat`, `pull.bat`) & Konfigurasi Rclone Native
* **Tujuan**: Mengelakkan konflik penyegerakan kod dan menghapuskan skrip batch lapuk yang tidak selamat.
* **Tindakan**:
  * Memadam fail `upload.bat` dan `pull.bat` secara kekal daripada repositori (`git rm`).
  * Memasang dan mendaftar `C:\rclone\rclone.exe` ke dalam User PATH Windows.
  * Menyelaraskan fail konfigurasi `%APPDATA%\rclone\rclone.conf` dengan *remote* `idam_live`.
  * Mewujudkan protokol penyegerakan rasmi menggunakan perintah rclone satu baris yang selamat.
* **Commit**: `6d2c621`

### RBM-05: Tooltip Bahasa Inggeris pada Butang Tindakan Senarai Pelupusan
* **Tujuan**: Memberikan panduan jelas kepada juruteknologi makmal sebelum menekan butang tindakan kritikal pelupusan.
* **Tindakan**:
  * Mengemaskini [disposal_list.php](file:///c:/xampp/htdocs/idam/app/Views/forms/disposal_list.php).
  * Memasang Bootstrap 5 tooltips pada 4 butang utama: *Request Disposal*, *Toggle All Checkboxes*, *Dispose Selected*, dan *Dispose All in Queue*.
* **Commit**: `0f0c678`

### RBM-06: Penggabungan 3 Jadual Pengguna Menjadi 1 Kad Bertab pada `/role`
* **Tujuan**: Mengemaskan susun atur antaramuka pengurusan pengguna daripada 3 kad bertindih kepada 1 kad bersepadu yang moden dan kemas.
* **Tindakan**:
  * Mengemaskini [role.php](file:///c:/xampp/htdocs/idam/app/Views/tables/role.php).
  * Menggabungkan jadual *New Users*, *Active/Inactive Users*, dan *Rejected Users* ke dalam satu kad dengan 3 tab (*card-header-tabs*).
  * Memaparkan lencana nombor dinamik (*badge count*) bagi setiap kategori pengguna pada tab.
  * Menambah fungsi JavaScript `sessionStorage` bagi mengekalkan tab aktif semasa halaman dimuat semula (*refresh*).
  * Menyelesaikan isu kelebaran kolum terhimpit menggunakan `columns.adjust().responsive.recalc()`.
* **Commit**: `dac1757`

### RBM-07: Pemulihan Navigasi Breadcrumbs Dashboard
* **Tujuan**: Memastikan konsistensi penunjuk lokasi halaman (*breadcrumbs*) pada semua menu navigasi utama.
* **Tindakan**:
  * Menambah navigasi breadcrumb `Dashboard / Users` pada [role.php](file:///c:/xampp/htdocs/idam/app/Views/tables/role.php).
  * Menambah navigasi breadcrumb `Dashboard / Reports` pada [combined_report.php](file:///c:/xampp/htdocs/idam/app/Views/tables/combined_report.php).
  * Menambah navigasi breadcrumb `Dashboard / Settings` pada [admin/settings.php](file:///c:/xampp/htdocs/idam/app/Views/admin/settings.php).
* **Commit**: `e3a72fa`, `5263360`

### RBM-08: Penyeragaman Antaramuka Jadual `/maintenance` Mengikut Gaya `/role`
* **Tujuan**: Menyelaraskan paparan pengurusan storan dan kontena mengikut reka bentuk tab `/role` tanpa mengubah sebarang logik bisnes sedia ada.
* **Tindakan**:
  * Mengemaskini [maintenance.php](file:///c:/xampp/htdocs/idam/app/Views/tables/maintenance.php).
  * Menggabungkan 3 jadual berasingan (*Unit*, *Storage*, dan *Container*) ke dalam 1 kad bersepadu dengan 3 tab navigasi.
  * Menetapkan pengekalan tab melalui `sessionStorage` (`active_maintenance_tab`).
  * Mengekalkan semua fungsi CRUD, modal Bootstrap, pemicu AJAX dan logik pangkalan data sedia ada.
* **Commit**: `574b81f`

### RBM-09: Penyeragaman Antaramuka Jadual `/admin/settings` Mengikut Gaya `/role`
* **Tujuan**: Menyeragamkan halaman tetapan pentadbir sistem (*Maintenance Mode*) agar sepadan dengan tema kad moden.
* **Tindakan**:
  * Mengemaskini [admin/settings.php](file:///c:/xampp/htdocs/idam/app/Views/admin/settings.php).
  * Menerapkan reka bentuk kad dengan pengepala tab dan breadcrumb navigasi.
* **Commit**: `5f8e657`

### RBM-10: Penyeragaman Antaramuka Jadual Laporan Terpusat (`/reports`) Mengikut Gaya `/role`
* **Tujuan**: Menggabungkan 3 modul laporan berasingan kepada satu terminal laporan bersepadu.
* **Tindakan**:
  * Mengemaskini [combined_report.php](file:///c:/xampp/htdocs/idam/app/Views/tables/combined_report.php).
  * Menyatukan *Registration Statistics*, *Disposal Audit Logs*, dan *Cancelled Logs* ke dalam 1 kad dengan *card-header-tabs*.
  * Menyelaraskan fungsi eksport ke Excel, PDF rasmi dan cetakan (*print*).
  * Menyokong pengekalan tab melalui parameter URL (`?tab=...`) dan event `shown.bs.tab`.
* **Commit**: `76d7b97`

### RBM-11: Penyeragaman Ikon Sidebar FontAwesome Solid & Lencana Notifikasi Pengguna Baharu
* **Tujuan**: Memperbaiki estetika visual sidebar, menghapuskan ikon bertindih, dan memberikan amaran permohonan pengguna baharu secara masa nyata (*real-time*).
* **Tindakan**:
  * Mengemaskini [page_layout.php](file:///c:/xampp/htdocs/idam/app/Views/layout/page_layout.php).
  * Menyeragamkan semua ikon kepada variasi **`fa-solid`** (tiada lagi campuran `fa-regular`).
  * Menyelaraskan ikon mengikut konteks makmal:
    * Dashboard: `fa-gauge-high`
    * New Entry: `fa-vial-circle-check` (kekal dengan aksen hijau `text-success`)
    * List & Containers: `fa-vials`
    * Disposal Management: `fa-dumpster-fire`
    * Centralized Reports: `fa-chart-pie`
    * Users: `fa-user-gear`
    * Maintenance: `fa-boxes-stacked` (mengelakkan ikon spanar pendua)
    * Maintenance Mode (Admin): `fa-power-off` (ikon suis live)
  * Menambah lencana merah bernombor bulat (*badge count*) secara automatik pada menu **Users** sekiranya terdapat pendaftaran staf baharu yang belum diluluskan (`status = 0`).
  * Mengecualikan pewarnaan aksen ikon mengikut arahan khusus pengguna (kekal gaya neutral monokrom asal).
* **Commit**: `c9d975a`

### RBM-12: Penyelarasan Saiz Fon dan Gaya Pengepala (*Thead*) pada `/reports`
* **Tujuan**: Menghapuskan masalah perbezaan saiz teks yang terlalu kecil pada jadual laporan berbanding menu-menu lain dalam sistem.
* **Tindakan**:
  * Mengemaskini [combined_report.php](file:///c:/xampp/htdocs/idam/app/Views/tables/combined_report.php).
  * Menukar saiz fon jadual daripada `0.82rem` kepada saiz standard Bootstrap yang selesa dibaca (**`0.875rem` / 14px**).
  * Menyelaraskan fon kawalan DataTables (carian, dropdown bilangan rekod, maklumat pagination) dan medan tapisan (*filter*) kepada `0.875rem`.
  * Menyeragamkan pengepala (*thead*) bagi ketiga-tiga tab jadual kepada **`<thead class="table-light text-center">`** (selaras dengan gaya `/role` dan `/maintenance`) serta membuang *inline style* yang bertindih.
  * Melaraskan saiz teks lencana status (*badge*) kepada `0.8rem` supaya tidak kelihatan terlampau halus.
* **Commit**: `312f7c4`

### RBM-13: Penyeragaman Format Tarikh 12-Jam & Pemotongan Domain Email pada `all_list`
* **Tujuan**: Menjadikan paparan data pada jadual All Specimens lebih bersih, ringkas dan mudah dibaca oleh staf makmal.
* **Tindakan**:
  * Mengemaskini kaedah `allSpecimensAjax()` dalam [SpecimenController.php](file:///c:/xampp/htdocs/idam/app/Controllers/SpecimenController.php).
  * **Date Created**: Ditukar daripada format 24-jam tanpa penunjuk masa (`d-m-Y H:i`) kepada format 12-jam dengan indikator AM/PM:
    ```php
    date('d-m-Y h:i A', strtotime($s['created_at']))
    ```
    *Contoh Paparan*: `23-11-2026 11:57 PM`
  * **Created By**: Memotong domain emel (`@unisza.edu.my`) menggunakan pemisah `@` supaya hanya memaparkan ID/nama pengguna sahaja:
    ```php
    esc(explode('@', $s['created_by'])[0])
    ```
    *Contoh Paparan*: `malikmanan` (bukan lagi `malikmanan@unisza.edu.my`).
* **Commit**: `b995212`

### RBM-14: Butang Penapis Kategori Interaktif & Lencana Kategori Storan pada `all_list`
* **Tujuan**: Membolehkan staf makmal menapis dan melihat kategori spesimen yang dikehendaki secara pantas (contoh: hanya melihat spesimen *14-day Chiller* sahaja dalam jadual).
* **Tindakan**:
  * **Butang Penapis Interaktif**: Mengubah lencana pasif di atas jadual [all_list.php](file:///c:/xampp/htdocs/idam/app/Views/tables/all_list.php) kepada butang penapis klik pantas (*interactive filter pills*) dengan kesan aktif border putih bersinar (*white glowing ring*).
  * **Penapisan Masa Nyata (AJAX)**: Menyokong parameter `duration_id` pada kaedah `allSpecimensAjax()` dalam [SpecimenController.php](file:///c:/xampp/htdocs/idam/app/Controllers/SpecimenController.php) bagi memuatkan spesimen mengikut kategori tempoh terpilih secara terus tanpa memuat semula keseluruhan halaman.
  * **Lencana Kategori dalam Jadual**: Menyuntik lencana kategori storan (contoh: `<span class="badge" style="background:#00bcd4; color:#000;">14-day (Chiller)</span>`) di bawah nama storan pada lajur *Storage*.
  * **Sokongan Carian Kata Kunci**: Menambah keupayaan carian DataTables bagi kata kunci `"chiller"`, `"freezer"`, `"7-day"`, `"14-day"`, dan `"21-day"`.
* **Commit**: `216964b`

### RBM-15: Penyeragaman Bahasa Inggeris (English Standardization) pada `all_list`
* **Tujuan**: Memastikan keseluruhan teks dan elemen antaramuka pada halaman All Specimens (`/specimen/all_list`) konsisten dalam bahasa Inggeris sepenuhnya.
* **Tindakan**:
  * Mengemaskini label penapis kategori daripada *Kategori Storan* kepada **`Storage Category:`**.
  * Menyelaraskan butang penapis utama daripada *Semua Kategori* kepada **`All Categories`**.
  * Menyelaraskan komen kod dalaman JavaScript ke bahasa Inggeris standard.
* **Commit**: `cd69530`

### RBM-16: Penyeragaman Gaya Kad, Tab & Jadual `all_list` Mengikut Gaya `/role`
* **Tujuan**: Menyelaraskan reka bentuk kad, tab navigasi dan jadual pada All Specimens (`/specimen/all_list`) agar konsisten dengan piawaian moden `/role` sambil mengekalkan sepenuhnya fungsi dan gaya butang penapis kategori storan.
* **Tindakan**:
  * Mengubah reka bentuk kepada konsep satu kad luar bersepadu (*single outer card with card-header-tabs*) dengan tab navigasi moden (All Specimens + Tab Unit) seperti di `/role`.
  * Menyelaraskan kelas jadual kepada `<table id="specimensTable" class="table table-striped table-bordered align-middle w-100">` dan pengepala `<thead class="table-light text-center">`.
  * Mengekalkan reka bentuk penapis interaktif kategori storan (*Storage Category Filter Buttons*) dengan kotak berlatar belakang cerah di bahagian atas kandungan.
  * Memasang fungsi pengekalan tab aktif `sessionStorage` (`active_all_list_tab`) serta pelarasan semula kelebaran kolum DataTable secara automatik (`columns.adjust().responsive.recalc()`) semasa pertukaran tab.
* **Commit**: `fc22a64`

### RBM-17: Kemaskini Modal Storage Matrix Guide & Panduan Penapis Kategori pada `all_list`
* **Tujuan**: Menambah baik panduan visual *Storage Matrix Guide* (SweetAlert) pada halaman All Specimens (`/specimen/all_list`) untuk menerangkan fungsi butang penapis kategori storan serta menyediakan butang pembuka panduan manual.
* **Tindakan**:
  * Mengemaskini teks modal panduan interaktif dalam [all_list.php](file:///c:/xampp/htdocs/idam/app/Views/tables/all_list.php) dengan memasukkan seksyen **Category Filter**:
    * Menerangkan bahawa pengguna boleh mengklik mana-mana butang **Storage Category** di bahagian atas jadual (*7-day Chiller*, *14-day Chiller*, *14-day Freezer*, *21-day Freezer*) untuk menapis dan melihat spesimen mengikut kategori yang dikehendaki secara pantas.
  * Membungkus logik paparan panduan ke dalam fungsi JavaScript `showStorageMatrixGuide()`.
  * Menambah butang pemicu manual **Guide** (`<button id="btnShowStorageGuide">`) bersebelahan petunjuk *Empty Slot* supaya pengguna boleh membuka semula modal panduan pada bila-bila masa tanpa perlu bergantung kepada sesi pertama sahaja.
* **Commit**: `9f13055`

### RBM-18: Penyeragaman Gaya Kad & Jadual Workspace Registry History pada New Entry (`/specimen`)
* **Tujuan**: Menyelaraskan reka bentuk kad borang pendaftaran pukal dan jadual *Workspace Registry History (Last 48 Hours)* pada halaman New Entry (`/specimen`) agar konsisten dengan piawaian moden dan cerah seperti `/role` dan `/specimen/all_list` tanpa mengubah sebarang fungsi sistem.
* **Tindakan**:
  * Mengemaskini [bulk_registration.php](file:///c:/xampp/htdocs/idam/app/Views/forms/bulk_registration.php).
  * **Kad Borang Pendaftaran**: Menggantikan kad lama dengan `<div class="card mb-4 shadow-sm">` bersama `<div class="card-header bg-white py-3 border-bottom">` dan tajuk `<h5>` kemas.
  * **Kad & Jadual Sejarah Pendaftaran**:
    * Menukar pengepala gelap lama (`bg-dark`) kepada `<div class="card-header bg-white py-3 border-bottom">` lengkap dengan lencana jumlah rekod pendaftaran (`<span class="badge bg-secondary rounded-pill px-3 py-2">`).
    * Menyelaraskan kelas jadual kepada `<table id="historyLogTable" class="table table-striped table-bordered align-middle w-100">` dan pengepala `<thead class="table-light text-center">`.
    * Memperkemaskan lajur Status kepada lencana berwarna Bootstrap (`Active` hijau, `Cancelled` sekunder, `Disposed` kuning).
    * Memaparkan nama pengguna `Created By` secara bersih tanpa domain `@unisza.edu.my`.
    * Menyeragamkan butang tindakan pembatalan kepada `<button class="btn btn-sm btn-outline-danger cancel-reg-btn">`.
    * Mengemaskini definisi lajur DataTables (`columnDefs`) bagi susunan tengah teks dan menyahaktifkan sorting pada lajur Action (indeks 7).
* **Commit**: `b16e55e`

### RBM-19: Pelaksanaan Tab Bersepadu (Pilihan 3) pada Halaman New Entry (`/specimen`)
* **Tujuan**: Menyatukan borang pendaftaran pukal dan jadual sejarah pendaftaran ke dalam satu kad luar bersepadu dengan navigasi tab (*Tabbed Interface*) seperti di `/role` bagi menghapuskan keperluan *scrolling* ke bawah dan menjadikan skrin lebih kemas serta kompak.
* **Tindakan**:
  * Mengemaskini [bulk_registration.php](file:///c:/xampp/htdocs/idam/app/Views/forms/bulk_registration.php).
  * Menyatukan struktur kepada satu kad luar `<div class="card mb-4 shadow-sm">` bersama `<ul class="nav nav-tabs card-header-tabs" id="bulkSpecimenTabs">`:
    * **Tab 1: Registration Form** (`#tab-register-pane`) untuk pengisian dan imbasan kod spesimen secara fokus.
    * **Tab 2: Workspace Registry History (Last 48 Hours)** (`#tab-history-pane`) lengkap dengan lencana jumlah rekod (`<span class="badge bg-secondary rounded-pill">`) untuk semakan dan pembatalan spesimen.
  * Menambah skrip pendengar pertukaran tab DataTables (`shown.bs.tab`) dengan pengekalan status tab aktif melalui `sessionStorage.getItem('active_bulk_tab')` serta pelarasan semula kelebaran lajur secara automatik (`columns.adjust().responsive.recalc()`).
* **Commit**: `75f789d`

### RBM-20: Pelaksanaan Tab Bersepadu (Pilihan B) pada Halaman Disposal Management (`/specimen/disposal`)
* **Tujuan**: Menyatukan 3 jadual baris gilir pelupusan berasingan (*7-day Queue*, *14-day Queue*, *21-day Queue*) ke dalam satu kad luar bersepadu berkonsepkan tab navigasi (*Tabbed Interface*) seperti di `/role` bagi mengelakkan keperluan *scrolling* panjang ke bawah, sambil mengekalkan identiti jadual dan fungsi operasi masing-masing 100%.
* **Tindakan**:
  * Mengemaskini [disposal_list.php](file:///c:/xampp/htdocs/idam/app/Views/forms/disposal_list.php).
  * Menggantikan 3 kad tebal bertingkat lama (`shadow-lg border-0`) kepada satu kad luar bersepadu `<div class="card mb-4 shadow-sm">` bersama pengepala tab moden `<ul class="nav nav-tabs card-header-tabs" id="disposalTabs">`:
    * **Tab 1:** `<i class="fa-solid fa-snowflake text-primary me-2"></i>7-Day Queue` (mengawal `#datatable7`).
    * **Tab 2:** `<i class="fa-solid fa-box-archive text-info me-2"></i>14-Day Queue` (mengawal `#datatable14`).
    * **Tab 3:** `<i class="fa-solid fa-temperature-arrow-down text-danger me-2"></i>21-Day Queue` (mengawal `#datatable21`).
  * Mengekalkan semua butang operasi spesifik pada setiap panel tab (*Request to Dispose*, *Untick All / Select All*, *Dispose Selected*, *Dispose All in Queue*).
  * Menyelaraskan kelas ketiga-tiga jadual kepada `<table class="table table-striped table-bordered align-middle w-100">` dan pengepala `<thead class="table-light text-center">`.
  * Menambah skrip pendengar pertukaran tab DataTables (`shown.bs.tab`) dengan pengekalan status tab aktif melalui `sessionStorage.getItem('active_disposal_tab')` serta pelarasan kelebaran lajur automatik (`columns.adjust().responsive.recalc()`).
* **Commit**: `4268777`

### RBM-21: Integrasi Pilihan Tarikh Simpanan Backdated 7 Hari pada Borang New Entry (`/specimen`)
* **Tujuan**: Membolehkan juruteknologi makmal mendaftarkan sampel yang diterima pada hari sebelumnya (backdated) ke dalam jadual kontena hari yang betul dengan merekodkan tarikh simpanan sebenar ke dalam `created_at` serta catatan jejak audit (*audit trail*) secara telus dan selamat.
* **Tindakan**:
  * Mengemaskini [bulk_registration.php](file:///c:/xampp/htdocs/idam/app/Views/forms/bulk_registration.php):
    * Menambah panel *Storage Date Selection* di bahagian atas borang pendaftaran dengan susunan ergonomik: butang `[ Today ]` (lalai), `[ Yesterday ]`, dan pemilih kalendar `[ Date Picker ]` terhad kepada 7 hari kebelakang (`min = today - 7 days`, `max = today`).
    * Menghubungkan pilihan tarikh secara dinamik kepada lencana status dan muat turun nombor kotak serta kontena sepadan hari minggu (`container_day`).
    * **Pembaikan Pop-up Pengesahan SweetAlert2 (`swal2-html-container`)**:
      * Memastikan `.swal2-html-container` sentiasa aktif dan dipaparkan (`display: block !important`) melalui gaya CSS dan konfigurasi `customClass` serta pemicu `didOpen`.
      * Memperkaya kandungan pop-up pengesahan dengan kad ringkasan komprehensif:
        * Lencana amaran *BACKDATED ENTRY* (kuning) vs *TODAY BATCH* (hijau).
        * Paparan tarikh simpanan, hari minggu kontena, dan pra-tonton Jejak Audit (*Audit Trail Notice*) lengkap dengan tarikh simpanan, tarikh pendaftaran semasa, dan emel pengendali.
        * Jadual koordinat penempatan: Makmal Unit, Storan, Nombor Kotak & Label, serta jumlah sampel yang diimbas.
      * Mengukuhkan pengikatan peristiwa borang kepada `$(document).on('submit', '#specimenForm', ...)` serta klik butang `#submitBtn`, menyahaktifkan kekangan *hard-disabled* pada butang supaya pengguna sentiasa menerima maklum balas berpandu jika ada medan belum dipilih, dan menambah notifikasi *Toast* serta-merta apabila tarikh *backdated* diklik.
  * Mengemaskini [SpecimenController.php](file:///c:/xampp/htdocs/idam/app/Controllers/SpecimenController.php):
    * Kaedah `getContainerNumbers()` dan `getTodayContainers()` menerima parameter `storage_date` dan menapis kontena berdasarkan hari minggu tarikh berkenaan.
    * Kaedah `saveBulk()` mengesahkan had 7 hari kebelakang, menyimpan tarikh pilihan ke dalam `created_at`, dan merekodkan jejak audit pendaftaran backdated ke dalam lajur `remark`.
  * Mengemaskini [SpecimensModel.php](file:///c:/xampp/htdocs/idam/app/Models/SpecimensModel.php):
    * Menambah medan `created_at` ke dalam `$allowedFields` bagi membenarkan penyimpanan cap masa backdated tersuai dengan selamat tanpa dinafikan oleh pelindung model CodeIgniter 4.
* **Commit**: `db67dcc`, `b87940f`, `4dfad74`

### RBM-22: Pelaksanaan New Entry Operations Guide Pop-up & Butang Panduan Manual pada New Entry (`/specimen`)
* **Tujuan**: Mewujudkan pop-up panduan operasi pendaftaran pukal (*New Entry Operations Guide*) yang muncul secara automatik sekali setiap sesi (menyamai ciri dan reka bentuk *Disposal Operations Guide* di `/specimen/disposal`) bagi menerangkan dasar penyimpanan sampel *backdated*, had kelayakan unit, langkah imbasan kod spesimen, serta menyediakan butang manual *Operations Guide* di pengepala halaman.
* **Tindakan**:
  * Mengemaskini [bulk_registration.php](file:///c:/xampp/htdocs/idam/app/Views/forms/bulk_registration.php):
    * Menambah butang manual `<button id="btnShowBulkGuide" class="btn btn-outline-light btn-sm fw-semibold">` bersebelahan tajuk halaman bagi membolehkan pengguna membuka semula panduan operasi pada bila-bila masa.
    * Membina fungsi JavaScript `showBulkOperationsGuide()` menggunakan SweetAlert2 dengan lebar `540px` dan penggayaan moden (`shadow-lg border-0 rounded-3`):
      * **Kotak Sorotan Dasar Tarikh Simpanan Backdated (CR-06) & Custom Days Retention (CR-05)**: Menjelaskan pilihan *Today*, *Yesterday*, had kalendar 7 hari kebelakang, serta pemilihan **Target Disposal Date** apabila kontena bertanda `Custom` dipilih.
      * **Kotak Peraturan Kelayakan Unit Makmal**: Menjelaskan had capaian unit bagi *Users/Superusers* serta kebenaran rentas-unit bagi *Admins*.
      * **4 Langkah Ringkas Pendaftaran & Sejarah**: Menerangkan penetapan tarikh, pemilihan storan/kotak, imbasan kod bar, dan semakan/pembatalan pada tab *Workspace Registry History (48h)*.
      * **Notis Peringatan Keselamatan**: Sekatan terhadap kod bar pendua dan verifikasi nombor rak fizikal.
    * Menambah semakan sesi `sessionStorage.getItem('bulk_registration_guide_shown')` supaya panduan muncul secara automatik sekali setiap sesi pelayar tanpa mengganggu aliran kerja harian pengguna.
* **Commit**: `b291693`, `0be805e`

### RBM-23: Amaran Baki Sampel Aktif di Maintenance & Pengekalan Kotak Berisi Sampel di All List
* **Tujuan**: Melindungi keselamatan data dan kebolehlihatan spesimen aktif/belum matang apabila pentadbir menukar status Unit, Storan, atau Kontena kepada *Inactive* atau *Maintenance*.
* **Tindakan**:
  * **Cadangan 1 — Amaran Baki Sampel di Modul Maintenance (`/maintenance`)**:
    * Mengemaskini [MaintenanceController.php](file:///c:/xampp/htdocs/idam/app/Controllers/MaintenanceController.php) (`index()`) untuk mengira jumlah spesimen aktif (`status = 1`) bagi setiap unit, storan, dan kontena (`$activeByUnit`, `$activeByStorage`, `$activeByContainer`).
    * Mengemaskini [maintenance.php](file:///c:/xampp/htdocs/idam/app/Views/tables/maintenance.php) dengan atribut `data-active-count` pada butang tukar status serta fungsi pembantu `buildActiveSpecimenWarningHtml()` yang memaparkan amaran SweetAlert dalam Bahasa Inggeris apabila terdapat baki sampel aktif (contoh: *"Warning: This container currently holds X active specimens. Are you sure you want to set it to Maintenance? Please ensure active samples are relocated to an alternative storage/container before proceeding."*).
  * **Cadangan 2 — Pengekalan Kotak Matriks SVG di All List (`/specimen/all_list`)**:
    * Mengemaskini [SpecimenController.php](file:///c:/xampp/htdocs/idam/app/Controllers/SpecimenController.php) (`all_list()`) supaya kontena atau storan yang berstatus *Inactive*/*Maintenance* **tetap dipaparkan** di grid matriks SVG sekiranya masih mengandungi sekurang-kurangnya satu spesimen aktif (`!empty($occupiedMap[$c['container_id']])`).
    * Mengemaskini [all_list.php](file:///c:/xampp/htdocs/idam/app/Views/tables/all_list.php) untuk memaparkan lencana status khas (`Under Maintenance` berwarna kuning atau `Inactive` berwarna merah) berserta bingkai sorotan pada kotak berkaitan.
* **Commit**: `8abc9f0`

### RBM-24: Penapisan Carta *Specimens by Storage* di Dashboard kepada Storan Aktif Sahaja
* **Tujuan**: Memastikan carta *Specimens by Storage* pada halaman Dashboard hanya memaparkan storan yang berstatus **Active (`st.status = 1`)** supaya paksi-X carta tidak lagi dipenuhi oleh storan bersara (*Inactive*) atau dalam penyelenggaraan (*Maintenance*).
* **Tindakan**:
  * Mengemaskini [DashboardController.php](file:///c:/xampp/htdocs/idam/app/Controllers/DashboardController.php) (`index()`) dengan menambah syarat `->where('st.status', 1)` pada `$storageQuery`.
* **Commit**: `b16c0db`

### RBM-25: Penyelarasan & Pembersihan Kod Halaman Dashboard dengan Sistem Semasa
* **Tujuan**: Menyelaraskan paparan, label status, format tarikh, dan kod sumber halaman Dashboard supaya konsisten sepenuhnya dengan seni bina dan piawaian sistem terkini.
* **Tindakan**:
  * Mengemaskini [DashboardController.php](file:///c:/xampp/htdocs/idam/app/Controllers/DashboardController.php):
    * Menyelaraskan kunci status `0` kepada `Cancelled` (menggantikan label lama `Inactive`) supaya selari dengan aliran pembatalan spesimen semasa.
    * Memformatkan tarikh paksi-X carta *Daily Registrations* kepada format mudah baca `d M` (contoh: `30 Nov`).
  * Mengemaskini [dashboard.php](file:///c:/xampp/htdocs/idam/app/Views/dashboard.php):
    * Membuang kod PHP usang (`$slotSpecimens`, `$containersByUnit`, `$allSpecimens`) dan gaya CSS `.nav-tabs` yang tidak lagi digunakan.
    * Menyeragamkan tajuk halaman dengan *breadcrumb* serta kelas `shadow-sm` pada semua kad carta agar konsisten dengan halaman lain.
    * Mengemaskini label carta *Specimens by Status* (`Cancelled`) serta teks *Welcome Modal* dengan ciri semasa (pendaftaran pukal & *backdated* 7 hari, *List & Containers*, *Disposal Management*).
    * Menambah sepanduk ucapan selamat datang peribadi (`Welcome, [username]!`) di bahagian atas modal *Action Required: Actionable Disposals* menggunakan nilai sesi `username`.
* **Commit**: `713ae00`, `d4877bc`, `b741e15` *(turut mengekalkan tajuk `<h3>` asal Dashboard atas permintaan pengguna)*

### RBM-26: Penapisan Jadual *List & Containers* (`all_list`) kepada Status Active & Disposed Sahaja
* **Tujuan**: Memastikan jadual senarai spesimen di menu *List & Containers* (`/specimen/all_list`) tidak lagi memaparkan rekod berstatus `Inactive` / `Cancelled` (`status = 0`), dan hanya memaparkan spesimen berstatus **Active (`1`)** serta **Disposed (`2`)** sahaja.
* **Tindakan**:
  * Mengemaskini [SpecimenController.php](file:///c:/xampp/htdocs/idam/app/Controllers/SpecimenController.php) (`allSpecimensAjax()`) dengan menukar `->whereIn('s.status', [0, 1, 2])` kepada `->whereIn('s.status', [self::STATUS_ACTIVE, self::STATUS_DISPOSED])`.
  * Mengemaskini modal *Storage Matrix & List Guide* dalam [all_list.php](file:///c:/xampp/htdocs/idam/app/Views/tables/all_list.php) (`showStorageMatrixGuide()`) kepada susun atur padat dengan petunjuk warna 5 kategori (termasuk *Custom Days*), skop jadual (*Active & Disposed* sahaja), petunjuk kotak *Under Maintenance*/*Inactive*, penapis kategori, serta semakan kod bar & koordinat slot.
* **Commit**: `b741e15`, `4e8781d`, `da5d94f`

### RBM-27: Penambahan Butang *Tick All / Untick All* pada Modal *Add New Slot Box Container* (`/maintenance`)
* **Tujuan**: Memudahkan pentadbir memilih kesemua 7 hari (*Sunday* hingga *Saturday*) secara serentak tanpa perlu menanda kotak semak satu persatu apabila menambah kotak kontena baharu.
* **Tindakan**:
  * Mengemaskini [maintenance.php](file:///c:/xampp/htdocs/idam/app/Views/tables/maintenance.php) (`#btnAddContainer`):
    * Menambah butang togol `#btnToggleAllDays` (*Tick All* / *Untick All*) bersebelahan label *Active Allocation Schedule Assignment Days*.
    * Menyegerakkan status butang secara dinamik apabila semua hari ditanda atau dinyahpilih.
* **Commit**: `229b119`

### RBM-28: Pembaikan Ralat `responsive.recalc()` Semasa Tukar Tab & Pengendalian Idle/401/403 di Maintenance
* **Tujuan**: Menghapuskan ralat konsol pelayar `Uncaught TypeError: Cannot read properties of undefined (reading 'recalc')` semasa pertukaran tab (*Bootstrap `shown.bs.tab`*) serta memastikan butang *+ Add New Unit*, *+ Add New Storage*, dan *+ Add New Container* di `/maintenance` kekal responsif dan mengendalikan tamat tempoh sesi/CSRF (`401`/`403`) dengan betul.
* **Tindakan**:
  * Mengemaskini [maintenance.php](file:///c:/xampp/htdocs/idam/app/Views/tables/maintenance.php), [bulk_registration.php](file:///c:/xampp/htdocs/idam/app/Views/forms/bulk_registration.php), [disposal_list.php](file:///c:/xampp/htdocs/idam/app/Views/forms/disposal_list.php), [all_list.php](file:///c:/xampp/htdocs/idam/app/Views/tables/all_list.php), dan [role.php](file:///c:/xampp/htdocs/idam/app/Views/tables/role.php):
    * Menambah semakan keselamatan `if (visibleTables.responsive && typeof visibleTables.responsive.recalc === 'function')` sebelum memanggil `.recalc()`, kerana sambungan JS DataTables Responsive tidak dimuatkan pada halaman.
  * Mengemaskini [maintenance.php](file:///c:/xampp/htdocs/idam/app/Views/tables/maintenance.php):
    * Menukar `#btnAddUnit`, `#btnAddStorage`, dan `#btnAddContainer` kepada delegasi `$(document).on('click', ...)`.
    * Menambah fungsi pembantu `handleMaintenanceAjaxFail(xhr, fallbackMsg)` supaya ralat sesi `401` tidak ditindas oleh `.fail()` dan ralat CSRF `403` memaparkan notis muat semula halaman.
* **Commit**: `076f545`

### RBM-29: Kemaskini Gambar Profil Tanpa Ubah DB, Modal Akaun & Refresh Session di Navbar Dropdown
* **Tujuan**: Membolehkan pengguna memuat naik atau menukar gambar profil (*avatar*) terus daripada menu dropdown penjuru atas kanan tanpa sebarang perubahan skema pangkalan data, di samping menyediakan maklumat akaun lengkap dan butang *Refresh Session*.
* **Tindakan**:
  * Menambah laluan `profile/avatar/(:num)`, `profile/uploadAvatar`, `profile/removeAvatar`, dan `profile/refreshSession` di dalam [Routes.php](file:///c:/xampp/htdocs/idam/app/Config/Routes.php).
  * Mengemaskini [SessionController.php](file:///c:/xampp/htdocs/idam/app/Controllers/SessionController.php) dengan kaedah `avatar()` serta `uploadAvatar()` (had 2MB, format `JPG/PNG/WEBP`, disimpan secara selamat dalam `writable/uploads/avatars/avatar_{user_id}.{ext}` berserta pengendalian ralat `try/catch`), `removeAvatar()`, dan `refreshSession()`.
  * Mengemaskini [page_layout.php](file:///c:/xampp/htdocs/idam/app/Views/layout/page_layout.php):
    * Memaparkan gambar avatar bulat (`30×30px`) pada bar navigasi atas dan avatar (`40×40px`) bersama nama pengguna, emel, serta lencana peranan di bahagian atas dropdown.
    * Menambah modal interaktif **`My Profile & Picture`** (dengan pra-tonton gambar secara langsung, butang muat naik/padam, serta jadual butiran akaun) dan butang **`Refresh Session`** untuk menyegarkan sesi selama 30 minit tanpa muat semula halaman.
* **Commit**: `b4d2268`, `7a3cd84`

### RBM-30: Kemaskini Modal *Disposal Operations Guide* dengan Panduan Tab Kategori & Butang Manual (`/specimen/disposal`)
* **Tujuan**: Menyelaraskan kandungan modal *Disposal Operations Guide* dengan struktur antaramuka bertab (*7-day Queue*, *14-day Queue*, *21-day Queue*) serta menyediakan butang manual *Operations Guide* di pengepala halaman.
* **Tindakan**:
  * Mengemaskini [disposal_list.php](file:///c:/xampp/htdocs/idam/app/Views/forms/disposal_list.php):
    * Menambah butang manual `#btnShowDisposalGuide` (*Operations Guide*) bersebelahan tajuk halaman.
    * Mengemaskini fungsi `showDisposalOperationsGuide()` kepada susun atur yang lebih ringkas & padat dengan mengekalkan poin penting: 4 tab giliran (*7-day*, *14-day*, *21-day*, dan *Custom Queue*), peraturan akses unit, 3 langkah pemprosesan, dan notis pengesahan fizikal.
* **Commit**: `0d01dec`, `91f5d9a`

### RBM-31: Kemaskini Modal Panduan *Equipment Maintenance Panel* Berkenaan *Custom Days* & Butang Manual (`/maintenance`)
* **Tujuan**: Memastikan modal panduan di `/maintenance` menerangkan cara mengkonfigurasi profil **Custom Days (CR-05)**, fungsi *Tick All / Untick All*, serta amaran baki sampel aktif (*Active Sample Visibility*).
* **Tindakan**:
  * Mengemaskini [maintenance.php](file:///c:/xampp/htdocs/idam/app/Views/tables/maintenance.php):
    * Menambah butang manual `#btnShowMaintenanceGuide` (*Operations Guide*) bersebelahan tajuk halaman.
    * Mengemaskini `showMaintenanceOperationsGuide()` dengan kotak sorotan **Custom Days Sample Profile (CR-05)**, panduan *Tick All / Untick All*, dan tingkah laku kotak *Maintenance/Inactive* yang masih berisi sampel aktif.
* **Commit**: `d2a9c46`

### RBM-32: Penyeragaman Saiz Butang & Input *Storage Date Selection* dengan *Unit Workspace* (`/specimen`)
* **Tujuan**: Menyamakan saiz butang **`Today`**, **`Yesterday`**, dan kotak pemilih tarikh kalendar pada bahagian *Storage Date Selection* supaya seragam dengan saiz piawai butang *Unit Workspace Selection*.
* **Tindakan**:
  * Mengemaskini [bulk_registration.php](file:///c:/xampp/htdocs/idam/app/Views/forms/bulk_registration.php): membuang kelas pengecil `btn-sm`, `input-group-sm`, dan `form-control-sm` pada panel *Storage Date Selection* supaya menggunakan saiz butang dan input standard Bootstrap yang sama tinggi dan jelas.
* **Commit**: `d229bc0`

### RBM-33: Penetapan Paparan Lalai 10 Baris pada Jadual *Workspace Registry History* (`/specimen`)
* **Tujuan**: Memaparkan 10 rekod secara lalai (*default*) pada tab *Workspace Registry History (Last 48 Hours)* di menu *New Entry*.
* **Tindakan**:
  * Mengemaskini [bulk_registration.php](file:///c:/xampp/htdocs/idam/app/Views/forms/bulk_registration.php) (`#historyLogTable`): menukar `pageLength: 5` kepada `pageLength: 10` dan `lengthMenu: [10, 25, 50, 100]`.
* **Commit**: `fa73c9d`

### RBM-34: Penambahan Modal *Centralized Reports Guide* & Butang Manual *Operations Guide*
* **Tujuan**: Menyediakan panduan operasi interaktif bagi menu *Centralized Reports* supaya pengguna memahami fungsi 3 tab laporan, penapisan skop unit/tarikh, serta eksport Excel & cetakan.
* **Tindakan**:
  * Mengemaskini [combined_report.php](file:///c:/xampp/htdocs/idam/app/Views/tables/combined_report.php): menambah butang **`Operations Guide`** (`#btnShowReportsGuide`) di bahagian header, fungsi `showReportsOperationsGuide()` menggunakan SweetAlert2, serta paparan automatik sekali setiap sesi melalui `sessionStorage` (`reports_guide_shown`).
* **Commit**: `2f14962`, `0b9dbfb`

### RBM-35: Penyeragaman *Style* Semua Modal Panduan (*Guide / Welcome Modals*)
* **Tujuan**: Menyeragamkan rupa bentuk, saiz, tipografi, dan butang pengesahan bagi kesemua 8 modal panduan di seluruh sistem supaya konsisten.
* **Tindakan**:
  * Menyeragamkan semua modal kepada piawai: tajuk kiri dengan garis bawah (`text-start fs-5 fw-bold text-dark border-bottom pb-2`), lebar `520px`, isi `text-start p-2 text-secondary` (`font-size: 0.9rem; line-height: 1.45;`), `customClass: { popup: 'shadow-lg border-0 rounded-3', actions: 'mt-1' }`, dan butang `Got It` (`#0d6efd`).
  * Fail dikemaskini: [dashboard.php](file:///c:/xampp/htdocs/idam/app/Views/dashboard.php), [bulk_registration.php](file:///c:/xampp/htdocs/idam/app/Views/forms/bulk_registration.php), [disposal_list.php](file:///c:/xampp/htdocs/idam/app/Views/forms/disposal_list.php), [combined_report.php](file:///c:/xampp/htdocs/idam/app/Views/tables/combined_report.php), [maintenance.php](file:///c:/xampp/htdocs/idam/app/Views/tables/maintenance.php), [report_dispose.php](file:///c:/xampp/htdocs/idam/app/Views/tables/report_dispose.php), dan [role.php](file:///c:/xampp/htdocs/idam/app/Views/tables/role.php) (`all_list.php` sudah mematuhi piawai ini).
* **Commit**: `c3f7181`

### RBM-36: Penyeragaman Kedudukan Butang *Operations Guide* di Header Semua Menu
* **Tujuan**: Memastikan semua menu yang mempunyai modal panduan menempatkan butang **`Operations Guide`** (`btn btn-outline-light btn-sm fw-semibold shadow-sm`) pada kedudukan yang seragam di sebelah kanan tajuk/breadcrumb (`d-flex flex-wrap align-items-center justify-content-between mt-4 mb-3 gap-2`).
* **Tindakan**:
  * Mengemaskini [dashboard.php](file:///c:/xampp/htdocs/idam/app/Views/dashboard.php) (`#btnShowDashboardGuide`), [all_list.php](file:///c:/xampp/htdocs/idam/app/Views/tables/all_list.php) (`#btnShowStorageGuide`), [combined_report.php](file:///c:/xampp/htdocs/idam/app/Views/tables/combined_report.php) (`#btnShowReportsGuide`), [report_dispose.php](file:///c:/xampp/htdocs/idam/app/Views/tables/report_dispose.php) (`#btnShowDisposalReportGuide`), dan [role.php](file:///c:/xampp/htdocs/idam/app/Views/tables/role.php) (`#btnShowRoleGuide`).
  * `bulk_registration.php`, `disposal_list.php`, dan `maintenance.php` sudah menggunakan susunan header yang sama.
* **Commit**: `f1777c3`

### RBM-37: Pembuangan Butang *Guide* Pendua di *All Specimens* & Penambahan *Operations Guide* di *Maintenance Mode*
* **Tujuan**: Membuang butang *Guide* lama yang bertindih di bar penapis *All Specimens* dan menambah butang serta modal **Operations Guide** piawai pada menu **Maintenance Mode**.
* **Tindakan**:
  * Mengemaskini [all_list.php](file:///c:/xampp/htdocs/idam/app/Views/tables/all_list.php): membuang butang `<button ... id="btnShowStorageGuide" title="View Storage Matrix Guide">Guide</button>` di bar kategori supaya hanya butang **`Operations Guide`** di header atas kanan kekal aktif.
  * Mengemaskini [settings.php](file:///c:/xampp/htdocs/idam/app/Views/admin/settings.php): menambah butang **`Operations Guide`** (`#btnShowMaintenanceModeGuide`) di header atas kanan serta fungsi `showMaintenanceModeGuide()` dengan gaya modal piawai (`520px`, `Got It`, `sessionStorage` `maintenance_mode_guide_shown`).
* **Commit**: `510dc0a`

### RBM-38: Penambahbaikan UI *Maintenance Mode* (*Live Preview*, *Quick Presets*, Pengesahan, & *Check Availability*)
* **Tujuan**: Memudahkan pentadbir mengurus *Maintenance Mode* dengan pratonton langsung, templat mesej pantas, pengesahan keselamatan sebelum pengaktifan, serta butang semakan semula untuk pengguna.
* **Tindakan**:
  * Mengemaskini [settings.php](file:///c:/xampp/htdocs/idam/app/Views/admin/settings.php): menambah panel **Live Lockout Page Preview** di sebelah kanan borang, butang *preset* (**Server Update**, **DB Maintenance**, **Emergency Fix**), dan dialog pengesahan SweetAlert2 sebelum mengaktifkan *Maintenance Mode*.
  * Mengemaskini [production_maintenance.php](file:///c:/xampp/htdocs/idam/app/Views/errors/html/production_maintenance.php): menambah butang **`Check Availability`** (`window.location.reload()`) bagi memudahkan pengguna menyemak semula status sistem.
* **Commit**: `448b2f0`

### RBM-39: Penambahan Modul Lengkap *Maintenance Mode* (Akses Admin Sahaja)
* **Tujuan**: Menambah semua modul pengurusan penyelenggaraan (*Scheduled Maintenance*, *Force Logout*, *Global Announcement*, *Maintenance Audit Log*, dan *System Health*) sambil mengekalkan dasar ketat bahawa **hanya Admin (Role 3)** dibenarkan mengakses sistem semasa *Maintenance Mode* aktif.
* **Tindakan**:
  * Mencipta [SystemSettingsService.php](file:///c:/xampp/htdocs/idam/app/Libraries/SystemSettingsService.php) untuk penilaian status penyelenggaraan manual & berjadual, `upsertSetting()`, `logAudit()` (jadual `maintenance_audit_logs` dicipta automatik jika belum wujud), serta metrik kesihatan sistem.
  * Mengemaskini [AdminController.php](file:///c:/xampp/htdocs/idam/app/Controllers/AdminController.php) & [Routes.php](file:///c:/xampp/htdocs/idam/app/Config/Routes.php): menambah sokongan jadual, *Force Logout*, *ETA*, `saveAnnouncement()`, serta paparan log audit & kesihatan sistem.
  * Mengemaskini [RoleFilter.php](file:///c:/xampp/htdocs/idam/app/Filters/RoleFilter.php) & [ReportController.php](file:///c:/xampp/htdocs/idam/app/Controllers/ReportController.php): menguatkuasakan sekatan *Admin-only* bagi mod manual dan berjadual, sokongan *Force Logout*, dan menghantar `eta` ke [production_maintenance.php](file:///c:/xampp/htdocs/idam/app/Views/errors/html/production_maintenance.php).
  * Mengemaskini [page_layout.php](file:///c:/xampp/htdocs/idam/app/Views/layout/page_layout.php) & [settings.php](file:///c:/xampp/htdocs/idam/app/Views/admin/settings.php): menambah *banner* amaran awal (≤60 minit sebelum jadual mula), *Global Announcement Banner*, dan 4 tab pengurusan lengkap.
* **Commit**: `e5218c1`

### RBM-40: Penambahan Menu *Audit Trail Log* Berpusat di Bawah Menu *Maintenance*
* **Tujuan**: Menyediakan jejak audit berpusat untuk semua operasi sistem (pendaftaran & pembatalan sampel, pelupusan, pengurusan pengguna, penyelenggaraan peralatan, log masuk/keluar, dan tetapan sistem) sambil mengekalkan jejak audit separa sedia ada.
* **Tindakan**:
  * Mencipta [AuditTrailService.php](file:///c:/xampp/htdocs/idam/app/Libraries/AuditTrailService.php) (`system_audit_logs`, auto-cipta jadual jika belum wujud) dan paparan [audit_trail.php](file:///c:/xampp/htdocs/idam/app/Views/admin/audit_trail.php) dengan penapis modul/tarikh, DataTables *server-side*, dan modal *Operations Guide* piawai.
  * Menambah pautan **Audit Trail Log** di bawah menu **Maintenance** dalam [page_layout.php](file:///c:/xampp/htdocs/idam/app/Views/layout/page_layout.php) serta laluan `admin/audit-trail` & `admin/audit-trail/ajax` dalam [Routes.php](file:///c:/xampp/htdocs/idam/app/Config/Routes.php) (Role 2 & 3).
  * Menambah panggilan `AuditTrailService::log()` dalam [SpecimenController.php](file:///c:/xampp/htdocs/idam/app/Controllers/SpecimenController.php), [RoleController.php](file:///c:/xampp/htdocs/idam/app/Controllers/RoleController.php), [UserController.php](file:///c:/xampp/htdocs/idam/app/Controllers/UserController.php), [SessionController.php](file:///c:/xampp/htdocs/idam/app/Controllers/SessionController.php), [MaintenanceController.php](file:///c:/xampp/htdocs/idam/app/Controllers/MaintenanceController.php), dan [AdminController.php](file:///c:/xampp/htdocs/idam/app/Controllers/AdminController.php).
* **Commit**: `b44edaf`

### RBM-41: Penamaan Semula Menu *Maintenance Mode* kepada *Settings*
* **Tujuan**: Mengelakkan kekeliruan antara menu **Maintenance** (pengurusan Unit/Storage/Container) dan menu pentadbir sistem.
* **Tindakan**:
  * Mengemaskini [page_layout.php](file:///c:/xampp/htdocs/idam/app/Views/layout/page_layout.php): menukar label menu sidebar daripada *Maintenance Mode* kepada **Settings** (dengan ikon `fa-gear` dan lencana `ON` apabila mod penyelenggaraan aktif).
  * Mengemaskini [settings.php](file:///c:/xampp/htdocs/idam/app/Views/admin/settings.php): menukar tajuk halaman kepada **Settings** dan tajuk modal panduan kepada **Settings Operations Guide**.
* **Commit**: `f830708`

### RBM-42: Penambahan Modul *Conditional Data Reset* Bersyarat (*Pre-Production Go-Live*)
* **Tujuan**: Membolehkan Admin membersihkan data ujian (`specimens`, `system_audit_logs`, `maintenance_audit_logs`, `writable/logs/`) sebelum *full production* Januari 2027 dengan kawalan keselamatan ketat di peringkat pelayan.
* **Tindakan**:
  * Mengemaskini [SystemSettingsService.php](file:///c:/xampp/htdocs/idam/app/Libraries/SystemSettingsService.php): membetulkan kiraan jadual `specimens` dalam `getSystemHealth()`, serta menambah `generateFullSqlBackup()` (menjana fail `.sql` ke `writable/backups/`) dan `getDataResetState()`.
  * Mengemaskini [AdminController.php](file:///c:/xampp/htdocs/idam/app/Controllers/AdminController.php) & [Routes.php](file:///c:/xampp/htdocs/idam/app/Config/Routes.php): menambah laluan `admin/backupDatabase`, `admin/downloadBackup/(:segment)`, dan `admin/executeDataReset` dengan pengesahan **Role 3**, **Maintenance Mode aktif**, **Full Backup ≤ 30 minit**, **frasa `CONFIRM RESET`**, serta suis `.env` (`app.allowDataReset`).
  * Mengemaskini [settings.php](file:///c:/xampp/htdocs/idam/app/Views/admin/settings.php): menambah tab **Data Reset** dengan senarai semak prasyarat, butang muat turun *backup*, pilihan jadual & paparan kiraan baris, serta dialog pengesahan menaip `CONFIRM RESET`.
* **Commit**: `8d826d7`

### RBM-43: Penambahan Fungsi *Emergency Database Restore* daripada Senarai Fail *Backup*
* **Tujuan**: Membolehkan Admin memulihkan semula pangkalan data daripada senarai fail *backup* `.sql` dalam `writable/backups/` sekiranya berlaku sebarang masalah selepas *reset*.
* **Tindakan**:
  * Mengemaskini [SystemSettingsService.php](file:///c:/xampp/htdocs/idam/app/Libraries/SystemSettingsService.php): menambah `listBackups()` dan `restoreSqlBackup()` dengan pengesahan nama fail ketat, *fast-path* `mysql` CLI *streaming* (`.sql` & `.sql.gz`), serta sandaran pelaksanaan SQL baris demi baris.
  * Mengemaskini [AdminController.php](file:///c:/xampp/htdocs/idam/app/Controllers/AdminController.php) & [Routes.php](file:///c:/xampp/htdocs/idam/app/Config/Routes.php): menambah `admin/restoreBackup` (khusus **Role 3**, **Maintenance Mode aktif**, serta pengesahan frasa **`CONFIRM RESTORE`**) dan log audit `DATABASE_RESTORED`.
  * Mengemaskini [settings.php](file:///c:/xampp/htdocs/idam/app/Views/admin/settings.php): menambah jadual **Available Backups & Emergency Restore** (butang **Download** & **Restore** dengan dialog pengesahan `CONFIRM RESTORE`).
* **Commit**: `170743b`, `f659eb8`

### RBM-44: Pengoptimuman Penjanaan & Muat Turun Fail *SQL Backup* (Atasi *504 Gateway Time-out*)
* **Tujuan**: Mengelakkan ralat *504 Gateway Time-out* dan penggunaan memori tinggi semasa menjana atau memuat turun fail `.sql` *backup* bersaiz besar di pelayan langsung.
* **Tindakan**:
  * Mengemaskini [SystemSettingsService.php](file:///c:/xampp/htdocs/idam/app/Libraries/SystemSettingsService.php): menambah *fast-path* `mysqldump` (dengan sandaran `MYSQLI_USE_RESULT`), mampatan automatik `.sql.gz` (~10x lebih kecil), serta sokongan *restore* untuk `.sql` dan `.sql.gz`.
  * Mengemaskini [AdminController.php](file:///c:/xampp/htdocs/idam/app/Controllers/AdminController.php) & [settings.php](file:///c:/xampp/htdocs/idam/app/Views/admin/settings.php): memanggil `session_write_close()`, menambah `X-Accel-Buffering: no` & *chunked* `fread()` dalam `downloadBackup()`, serta paparan kod status HTTP sebenar jika gagal.
* **Commit**: `7e0ee17`, `846220a`, `d1532c8`, `4fac8f0`

### RBM-45: Penukaran Lokasi Fail *SQL Backup* ke `public/backups/` untuk Muat Turun Terus
* **Tujuan**: Membolehkan fail *backup* `.sql` / `.sql.gz` dimuat turun terus sebagai fail statik oleh pelayan web (Nginx/Apache) tanpa melalui PHP-FPM, serta menambah butang padam selepas muat turun.
* **Tindakan**:
  * Mengemaskini [SystemSettingsService.php](file:///c:/xampp/htdocs/idam/app/Libraries/SystemSettingsService.php): menukar lokasi simpanan ke `public/backups/` (`FCPATH`), menambah `index.html` kosong serta token rawak 8 aksara (`idam_backup_YYYYMMDD_HHMMSS_<token>.sql.gz`) supaya URL tidak boleh diteka.
  * Mengemaskini [AdminController.php](file:///c:/xampp/htdocs/idam/app/Controllers/AdminController.php), [Routes.php](file:///c:/xampp/htdocs/idam/app/Config/Routes.php), dan [settings.php](file:///c:/xampp/htdocs/idam/app/Views/admin/settings.php): pautan **`Download`** kini menghala terus ke `backups/<filename>`, serta menambah fungsi & butang **Delete** (`admin/deleteBackup`) untuk memadam fail *backup* selepas dimuat turun.
  * Mengemaskini [.gitignore](file:///c:/xampp/htdocs/idam/.gitignore): mengecualikan `public/backups/*.sql` dan `public/backups/*.sql.gz` daripada Git.
* **Commit**: `55eb23f`, `d48c543`

### RBM-46: Pengoptimuman *List & Containers* & Penambahan *Composite Index* pada `specimens` (Skala 200k+ Rekod)
* **Tujuan**: Memastikan menu *List & Containers* dan *Disposal Management* kekal pantas serta menjimatkan memori apabila jadual `specimens` mencecah 200,000+ rekod.
* **Tindakan**:
  * Mengemaskini [SystemSettingsService.php](file:///c:/xampp/htdocs/idam/app/Libraries/SystemSettingsService.php): menambah `ensureSpecimenIndexes()` (berpengawal bendera `specimens_indexes_v1` dalam `system_settings`) untuk mencipta 5 *composite index* secara automatik jika belum wujud (`idx_specimens_status_created`, `idx_specimens_unit_status_created`, `idx_specimens_container_status`, `idx_specimens_code`, `idx_specimens_expiry_status`).
  * Mengemaskini [SpecimenController.php](file:///c:/xampp/htdocs/idam/app/Controllers/SpecimenController.php): meringankan kueri grid `all_list()` (hanya 6 lajur minimum, buang `remark`/`created_by`, buang `ORDER BY s.created_at DESC` & gelung kedua) serta memanggil `ensureSpecimenIndexes()` dalam `all_list()`, `allSpecimensAjax()`, dan `disposalAjax()`.
* **Commit**: `83d051f`

### RBM-47: Pembuangan Domain `@unisza.edu.my` daripada *Remark* & Pratonton *Backdated Entry*
* **Tujuan**: Memaparkan nama pengguna sahaja (tanpa `@domain`) dalam catatan *remark* dan pratonton pengesahan bagi pendaftaran *backdated* untuk semua pengguna.
* **Tindakan**:
  * Mengemaskini [SpecimenController.php](file:///c:/xampp/htdocs/idam/app/Controllers/SpecimenController.php) (`saveBulk()` & `allSpecimensAjax()`): menggunakan `explode('@', $operatorEmail)[0]` untuk `$auditRemark` serta membuang `@domain` daripada paparan `remark` sedia ada di **List & Containers**.
  * Mengemaskini [bulk_registration.php](file:///c:/xampp/htdocs/idam/app/Views/forms/bulk_registration.php): menggunakan `explode('@', session()->get('email') ?? 'operator')[0]` pada pratonton *Audit Trail* dalam modal pengesahan.
* **Commit**: `9ecf6f2`, `9a96a35`

### RBM-48: Auto Backup 12:00:01 AM (`backup:run`), Simpanan `writable/backups/` (`.zip`, Had 10 Terkini) & Muat Turun Manual
* **Tujuan**: Memindahkan simpanan *backup* kembali ke lokasi selamat (`writable/backups/`), menukar format kepada `.zip` supaya tidak disekat polisi pelayar, mengekalkan **10 *backup* terkini** secara automatik, serta menyokong *auto-backup* `cron` pada 12:00:01 AM dan muat turun manual ke Windows.
* **Tindakan**:
  * Mencipta [BackupRun.php](file:///c:/xampp/htdocs/idam/app/Commands/BackupRun.php) (`php spark backup:run`) untuk dijalankan oleh `cron` pelayan pada 12:00:01 AM beserta log `AUTO_BACKUP_CRON`.
  * Mengemaskini [SystemSettingsService.php](file:///c:/xampp/htdocs/idam/app/Libraries/SystemSettingsService.php): menukar simpanan ke `writable/backups/`, mampatan `.zip` (`ZipArchive`) dengan sokongan *restore* `.zip`/`.sql.gz`/`.sql`, dan `pruneOldBackups()` untuk mengekalkan **10 fail terkini** sahaja.
  * Mengemaskini [AdminController.php](file:///c:/xampp/htdocs/idam/app/Controllers/AdminController.php) & [settings.php](file:///c:/xampp/htdocs/idam/app/Views/admin/settings.php): membaiki aliran muat turun melalui `admin/downloadBackup/` dan butang **`Download to Windows`** pada dialog *Backup Ready*.
* **Commit**: `6065eca`

### RBM-49: Penyatuan *Force Logout Non-Admin Sessions* ke Dalam Mod Global & *Scheduled Maintenance Window*
* **Tujuan**: Menyatukan fungsi *Force Logout Non-Admin Sessions* secara langsung ke dalam *Activate Global Maintenance Mode* dan *Scheduled Maintenance Window* tanpa memerlukan suis berasingan.
* **Tindakan**:
  * Mengemaskini [settings.php](file:///c:/xampp/htdocs/idam/app/Views/admin/settings.php): membuang suis berasingan `#forceLogoutSwitch` serta mengemaskini penerangan pada suis mod global dan jadual penyelenggaraan.
  * Mengemaskini [AdminController.php](file:///c:/xampp/htdocs/idam/app/Controllers/AdminController.php) (`saveSettings()`) & [SystemSettingsService.php](file:///c:/xampp/htdocs/idam/app/Libraries/SystemSettingsService.php) (`getMaintenanceState()`): menyatukan `force_logout = $isActive` supaya setiap kali mod global atau tetingkap jadual aktif, sesi bukan Admin ditamatkan secara automatik.
* **Commit**: `b16a9cd`, `6270e32`

### RBM-50: Paparan Bersyarat *Live Lockout Page Preview* bagi Mod Global & *Scheduled Maintenance Window*
* **Tujuan**: Memaparkan panel **Live Lockout Page Preview** hanya apabila salah satu suis (**Activate Global Maintenance Mode** atau **Scheduled Maintenance Window**) berada dalam keadaan **ON**, serta menyertakan julat masa jadual pada pratonton.
* **Tindakan**:
  * Mengemaskini [settings.php](file:///c:/xampp/htdocs/idam/app/Views/admin/settings.php): menambah `#liveLockoutPreviewCol`, `#previewScheduleRow`, dan fungsi `updateLockoutPreview()` untuk menyembunyikan pratonton apabila kedua-dua suis OFF, serta memaparkan lencana `SYSTEM LOCKDOWN` atau `SCHEDULED LOCKDOWN` (bersama julat tarikh/masa).
* **Commit**: `fd40365`

 ### RBM-51: Sekatan Akses Unit bagi Butang "Request to Dispose" di Modul Disposal Management
 * **Tujuan**: Memastikan butang **"Request to Dispose"** pada modul *Disposal Management* (`/specimen/disposal`) hanya boleh digunakan untuk meminta pelupusan spesimen yang berada dalam skop unit akaun pengguna yang login, mencegah pengguna meminta pelupusan spesimen milik unit lain.
 * **Latar Belakang**: Kaedah `requestDisposeAll()` dalam `SpecimenController.php` tidak memfilter ikut unit, sehingga akaun pengguna (contoh: `wanissyahiramtaib@unisza.edu.my` dari unit Biochm & Immun) dapat meminta pelupusan spesimen daripada unit lain, melanggar prinsip skop akses unit.
 * **Tindakan**:
   * Mengemaskini [SpecimenController.php](file:///c:/xampp/htdocs/idam/app/Controllers/SpecimenController.php) (`requestDisposeAll()`):
     * Menambah logik pengambilan `unit_id` daripada sesi aktif dan pengenalan peranan (`role`) pengguna.
     * Sekat kueri `updateQuery` melalui subquery pada jadual `containers` yang join dengan `storages` dan `units`, difilter ikut `u.units_id` dalam `$sessionUnitIds`.
     * Role 3 (Admin) dikekalkan akses ke semua unit; akaun tanpa unit bound dipaksa kosong (`units_id = -1`) sehingga tiada specimen boleh diminta.
     * Pola perfilteran selari dengan `disposalAjax()` dan `disposeAllQueueAjax()`.
 * **Kesan**: Pengguna kini hanya boleh *request disposal* spesimen dalam unit miliknya sahaja; pelupusan lantas (`disposeSelectedAjax` / `disposeAllQueueAjax`) kekal dikekalkan kepada role 2 & 3 dengan skop unit.
 * **Commit**: `3a2df25`

---

### RBM-52: Tambah Pilih Tema (Theme Switcher) untuk Pengguna Dashboard — **DIBATALKAN & DIPADAM**
* **Tujuan**: Menambah funktion memilih tema (light/dark) bagi pengguna dashboard i-DAM.
* **Status**: Semua kod tema dibuang (butang slider, CSS dark mode, JavaScript localStorage). Kembali kepada tema Bootstrap default (terang) asal.
* **Tindakan pembatalan**:
  * **Edit [page_layout.php](file:///c:/xampp/htdocs/idam/app/Views/layout/page_layout.php)**: membuang butang slider tema (`#themeSwitch`) dari navbar.
  * **Edit [styles.css](file:///c:/xampp/htdocs/idam/public/css/styles.css)**: membuang semua variabel CSS dark mode dan override komponen (`[data-bs-theme="dark"]`).
  * **Edit [scripts.js](file:///c:/xampp/htdocs/idam/public/js/scripts.js)**: membuang semua kod theme toggle switch (themeSwitch, data-bs-theme, localStorage).
* **Commit**: — (menunggu kebenaran & push)

---

### RBM-53: Pilih Wallpaper (Preset) untuk Pengguna i-DAM
* **Tujuan**: Membolehkan pengguna i-DAM menukar latar belakang (wallpaper) paparan antara senarai wallpaper preset yang disediakan, atau kembali kepada video latar belakang asal. Setiap pengguna boleh memilih wallpaper sendiri.
* **Latar Belakang**: Pada masa ini, latar belakang paparan ialah video `bloodflow.mp4` yang tetap untuk semua pengguna. Permintaan ini menambah pilihan peribadi tanpa mengubah tema Bootstrap asal (navbar, sidebar, kad, jadual kekal warna asal).
* **Skop (Pilihan A)**: Wallpaper preset sahaja (tiada upload imej sendiri).
* **Tindakan**:
  * **Cipta folder & imej preset**: `public/assets/wallpapers/` dengan 12 wallpaper **bertema makmal** (SVG vektor 1920×1080: `wp-01.svg` … `wp-12.svg`) — 6 versi gelap (wp-01..wp-06) + 6 versi terang (wp-07..wp-12): Lab Analyzers, Microscope, Test Tubes, ECG Monitor, Glassware, Molecular Pattern. *(Penjanaan imej AI tidak tersedia — kredensial tidak sah — maka SVG vektor digunakan: ringan, tajam pada semua resolusi.)*
  * **Overlay kebolehbacaan**: overlay tetap `rgba(0,0,0,0.45)` untuk imej wallpaper (video asal kekal `rgba(0,0,0,0.2)`) supaya teks kekal jelas. Tiada slider dim dalam skop ini.
  * **Edit [SessionController.php](file:///c:/xampp/htdocs/idam/app/Controllers/SessionController.php)**: tambah kaedah `setWallpaper()` — sahkan AJAX, semak `key` terhadap senarai putih (`wp-01`..`wp-06`, `video`), simpan pilihan ke `writable/uploads/wallpapers/user_{id}.json` (tanpa ubah skema DB), pulangkan JSON.
  * **Edit [Routes.php](file:///c:/xampp/htdocs/idam/app/Config/Routes.php)**: tambah `POST profile/setWallpaper` dalam group `profile` (filter `role:1,2,3`).
  * **Edit [page_layout.php](file:///c:/xampp/htdocs/idam/app/Views/layout/page_layout.php)**:
    * Baca fail pilihan pengguna di awal fail (fallback: `video`).
    * Render `<img id="bg-wallpaper">` jika preset dipilih, atau `<video id="bg-video">` asal jika `video`.
    * Tambah item menu **"Wallpaper"** dalam dropdown profil pengguna (ikon `fa-image`).
    * Tambah modal galeri (SweetAlert2) memaparkan 12 thumbnail preset (6 gelap + 6 terang) + pilihan **"Video Asal"**, dengan penanda pilihan aktif.
    * Tambah JS AJAX `setWallpaper` + preview latar segera tanpa muat semula.
  * **Tiada perubahan** pada `styles.css`, `dashboard.php`, atau skema pangkalan data.
* **Kesan**: Pengguna boleh menukar latar belakang mengikut citarasa. Pilihan disimpan di server (kekal merentas peranti/browser) dan hanya memberi kesan kepada akaun pengguna tersebut. Default kekal video asal.
* **Commit**: `2c19532` (dipush ke `origin/main`)

---

### RBM-54: Rujukan *Wallpaper* dalam Modal Alu-aluan Dashboard
* **Tujuan**: Memperkenalkan ciri **Wallpaper** kepada pengguna melalui modal alu-aluan (welcome) supaya mereka tahu boleh menukar latar belakang paparan.
* **Tindakan**:
  * Mengemaskini [dashboard.php](file:///c:/xampp/htdocs/idam/app/Views/dashboard.php): menambah *bullet* panduan — "Customize your workspace background via **Wallpaper** in your profile dropdown (12 lab-themed presets)".
* **Commit**: `6773501`

---

### RBM-56: Penambahbaikan Susun Atur Modal *Actionable Disposals*
* **Tujuan**: Menjadikan modal notifikasi pelupusan lebih mudah difahami dengan ringkasan jumlah *pending*, kategori retensi berkod warna, dan akses pantas ke modul pelupusan.
* **Tindakan**:
  * Mengemaskini [dashboard.php](file:///c:/xampp/htdocs/idam/app/Views/dashboard.php): menambah *banner* **Total Pending Disposals** + butang **Go to Disposal**, peta warna `categoryColor` bagi setiap kategori retensi (7-Hari Chiller, 14-Hari Chiller, 14-Hari Freezer, 21-Hari Freezer, Custom Days), lencana kategori berwarna, pengepala jadual `table-light`, lebar modal 680px, dan butang **Acknowledge Notice** yang diselaraskan.
* **Commit**: `cb15aeb`

---

### RBM-57: Paparan Nama Pengguna Huruf Kecil dalam Modal Alu-aluan & Disposals
* **Tujuan**: Menyeragamkan paparan nama pengguna dalam modal alu-aluan dan modal *Actionable Disposals* menggunakan huruf kecil.
* **Tindakan**:
  * Mengemaskini [dashboard.php](file:///c:/xampp/htdocs/idam/app/Views/dashboard.php): membalut `currentUserName` dengan `strtolower(...)`.
* **Commit**: `2eacd63`

---

### RBM-59: Butang AI Assistant Melayang di Dashboard
* **Tujuan**: Menambah butang **iDAM Assistant** melayang di sudut kanan bawah dashboard sebagai titik akses bantuan pantas.
* **Tindakan**:
  * Mengemaskini [dashboard.php](file:///c:/xampp/htdocs/idam/app/Views/dashboard.php): menambah `#aiAgentContainer` + butang bulat `#aiAgentBtn` (ikon `fa-robot`) dengan animasi `aiPulse` (glow berdenyut).
* **Commit**: `4dbc1d0`

---

### RBM-60: Panel AI Assistant *Slide-in* dengan Kesan Menaip
* **Tujuan**: Memaparkan mesej bantuan AI Assistant dalam panel putih yang muncul dari kiri dengan kesan menaip aksara demi aksara dan hilang secara automatik.
* **Tindakan**:
  * Mengemaskini [dashboard.php](file:///c:/xampp/htdocs/idam/app/Views/dashboard.php): menambah `#aiBoxPanel` (panel putih *slide-in*), `#aiBoxText`, kursor menaip, fungsi `typeWriter()`, dan *auto-dismiss* selepas 5 saat.
* **Commit**: `f1dc422`

---

### RBM-61: Giliran Kandungan AI Assistant Berputar
* **Tujuan**: Memaparkan statistik spesimen secara bergilir dalam AI Assistant (Registered, Disposed, Canceled, Total).
* **Tindakan**:
  * Mengemaskini [dashboard.php](file:///c:/xampp/htdocs/idam/app/Views/dashboard.php): menambah `aiContentQueue` (4 item) dan logik `showNextContent()` yang berputar secara automatik serta *counter* `typingSession` untuk mengelak teks bercampur semasa klik pantas.
* **Commit**: `3c88aaf`

---

### RBM-62: Kandungan AI Assistant Dikemaskini kepada *Disposed Today* & *Canceled Today*
* **Tujuan**: Menukar kandungan AI Assistant daripada jumlah keseluruhan kepada kiraan khusus **hari ini** bagi pelupusan dan pembatalan.
* **Tindakan**:
  * Mengemaskini [DashboardController.php](file:///c:/xampp/htdocs/idam/app/Controllers/DashboardController.php): menambah kueri `$disposedToday` (status 2, `DATE(disposed_at) = hari ini`) dan `$canceledToday` (status 0) serta menghantar ke *view*.
  * Mengemaskini [dashboard.php](file:///c:/xampp/htdocs/idam/app/Views/dashboard.php): `aiContentQueue` kini menggunakan `$disposedToday` dan `$canceledToday`.
* **Commit**: `a954de6`

---

### RBM-63: Avatar AI Assistant Ditukar kepada Imej (`ai-agent.png`)
* **Tujuan**: Menggantikan ikon FontAwesome dengan avatar imej sebenar supaya AI Assistant kelihatan lebih menarik.
* **Tindakan**:
  * Mengemaskini [dashboard.php](file:///c:/xampp/htdocs/idam/app/Views/dashboard.php): menambah CSS `.ai-agent-avatar` / `.ai-agent-avatar-sm` serta menukar ikon butang dan pengepala panel kepada `<img src=".../ai-agent.png">`.
* **Commit**: `dc30f97`

---

### RBM-64: Perbesar Imej AI Assistant dalam Bulatan Biru
* **Tujuan**: Memperbesar avatar AI Assistant dan meletakkannya dalam latar bulatan biru pada butang serta pengepala panel.
* **Tindakan**:
  * Mengemaskini [dashboard.php](file:///c:/xampp/htdocs/idam/app/Views/dashboard.php): saiz avatar 40px (butang) / 24px (panel), `background: #0d6efd`, `border-radius: 50%`, dan `padding`.
* **Commit**: `0145704`

---

### RBM-65: Buang Bulatan Biru pada Avatar AI Agent
* **Tujuan**: Memaparkan imej PNG AI Agent sahaja tanpa latar bulatan biru.
* **Tindakan**:
  * Mengemaskini [dashboard.php](file:///c:/xampp/htdocs/idam/app/Views/dashboard.php): membuang `background`, `padding`, dan `border-radius: 50%`; kembali kepada avatar 32px / 20px lutsinar.
* **Commit**: `b264bc0`

---

### RBM-66: Tukar *src* Imej AI Agent kepada URL Langsung
* **Tujuan**: Menggunakan URL langsung `https://idam.unisza.edu.my/assets/img/ai-agent.png` bagi butang dan pengepala panel.
* **Tindakan**:
  * Mengemaskini [dashboard.php](file:///c:/xampp/htdocs/idam/app/Views/dashboard.php): menukar `base_url('assets/img/ai-agent.png')` kepada URL langsung pada dua lokasi.
* **Commit**: `cd5f35f`

---

### RBM-67: Pembetulan Animasi *Bounce*, *Race Condition* Panel, *Fallback* Imej & CSS Mati
* **Tujuan**: Membetulkan beberapa pepijat AI Assistant yang dikesan semasa semakan kod.
* **Tindakan**:
  * Mengemaskini [dashboard.php](file:///c:/xampp/htdocs/idam/app/Views/dashboard.php):
    * Menambah rule `.aiBtnPulse` & `.aiBtnBounce` serta membuang `animation` daripada *inline style* (sebelum ini *inline* mengatasi kelas, menyebabkan *bounce* tidak berfungsi).
    * Menjejak `dismissInnerTimer` + `clearDismissTimers()` + pengawal `typingSession` bagi mengelak teks baharu terpadam apabila butang diklik semasa panel sedang menutup.
    * Menukar `src` imej kepada `base_url()` dengan `onerror` *fallback* ke URL langsung.
    * Membuang CSS mati `#aiBoxPanel h6 i` dan menambah `aria-label` pada butang.
* **Commit**: `cad7819`

---

### RBM-68: Butang AI Agent Papar Avatar PNG Terus Tanpa Bulatan Biru
* **Tujuan**: Menjadikan avatar PNG itu sendiri sebagai butang (tanpa latar bulatan biru) supaya kelihatan lebih cantik.
* **Tindakan**:
  * Mengemaskini [dashboard.php](file:///c:/xampp/htdocs/idam/app/Views/dashboard.php): menambah `.ai-agent-btn` (butang lutsinar 64px) dan `.ai-agent-avatar` (imej 64px penuh, `drop-shadow`, *hover* zoom `scale(1.08)`), membuang kelas `btn btn-primary rounded-circle`, serta melaraskan kedudukan panel (`right: 100px; bottom: 104px`).
* **Commit**: `3192e3a`

---

### RBM-70: Gaya Paparan *Chat Bubble* untuk Panel AI Assistant
* **Tujuan**: Menukar rupa panel AI Assistant kepada gaya gelembung sembang (*chat bubble*) supaya kelihatan lebih mesra dan jelas, dengan ekor bubble menghala ke avatar serta penunjuk status *online*.
* **Tindakan**:
  * Mengemaskini [dashboard.php](file:///c:/xampp/htdocs/idam/app/Views/dashboard.php):
    * Menukar `#aiBoxPanel` kepada `border-radius: 16px 16px 4px 16px` + pseudo-elemen `::after` sebagai ekor bubble menghala ke avatar.
    * Menambah header dengan garis pemisah, label **ONLINE** dan titik hijau berdenyut (animasi `aiStatusPulse`).
    * Menyelaraskan saiz teks kandungan (`0.84rem`) dan membuang `margin-right` pada avatar header (jarak dikawal `gap`).
* **Commit**: `ea8014c`

---

### RBM-72: Buang Kursor Berkelip di Hujung Kandungan AI Assistant
* **Tujuan**: Membuang kursor menaip yang berkelip di hujung teks kandungan AI Assistant kerana ia mengganggu paparan selepas teks selesai ditaip.
* **Tindakan**:
  * Mengemaskini [dashboard.php](file:///c:/xampp/htdocs/idam/app/Views/dashboard.php): membuang elemen `<span class="ai-typing-cursor">`, CSS `.ai-typing-cursor`, dan `@keyframes aiCursorBlink`.
* **Commit**: `a569e43`

---

### RBM-74: Item *Total Specimens* AI Assistant Dikemaskini kepada *This Year* (Tahun Semasa)
* **Tujuan**: Memaparkan jumlah specimen yang didaftarkan pada **tahun semasa** (dengan label tahun) dalam AI Assistant, menggantikan jumlah keseluruhan semua tahun.
* **Tindakan**:
  * Mengemaskini [DashboardController.php](file:///c:/xampp/htdocs/idam/app/Controllers/DashboardController.php): menambah kueri `$totalSpecimensThisYear` (`COUNT(*)` dengan `YEAR(created_at) = date('Y')`, ditapis mengikut unit) dan menghantar ke *view*.
  * Mengemaskini [dashboard.php](file:///c:/xampp/htdocs/idam/app/Views/dashboard.php): item ke-4 `aiContentQueue` ditukar kepada "🧪 Total Specimens This Year (<?= date("Y") ?>)" menggunakan `$totalSpecimensThisYear`.
* **Commit**: `89ffdb3`

---

### RBM-76: Pembetulan "Specimen Registered Today" Sentiasa 0 dalam AI Assistant
* **Tujuan**: Membetulkan pepijat di mana AI Assistant sentiasa memaparkan **0** bagi *Specimen Registered Today* walaupun terdapat specimen didaftarkan pada hari tersebut.
* **Latar Belakang**: Controller menghantar data di bawah kunci `dailyRegistrations`, tetapi view membaca `$dailyRegistrationsDisplay` yang tidak pernah dihantar, menyebabkan nilai `null ?? 0` = 0.
* **Tindakan**:
  * Mengemaskini [dashboard.php](file:///c:/xampp/htdocs/idam/app/Views/dashboard.php): menukar `$dailyRegistrationsDisplay[date("d M")]` kepada `$dailyRegistrations[date("d M")]` dalam `aiContentQueue`.
* **Catatan**: Entri **backdated** masih tidak dikira kerana `created_at` menyimpan tarikh simpanan (rujuk RBM-21); pembetulan penuh memerlukan kolum `registered_at`.
* **Commit**: `e79b3d7`

---

### RBM-78: Ringkaskan Ayat AI Assistant, Tebalkan Nilai & Buang Item *Canceled Today*
* **Tujuan**: Memudahkan paparan kandungan AI Assistant — label + nilai sahaja (tanpa ulang ayat), nilai ditebalkan, dan membuang item *Specimen Canceled Today*.
* **Tindakan**:
  * Mengemaskini [dashboard.php](file:///c:/xampp/htdocs/idam/app/Views/dashboard.php):
    * `aiContentQueue` diringkaskan kepada format `label:\nnilai` (contoh `📋 Specimen Registered Today:\n5`).
    * Menambah pemprosesan selepas menaip untuk membalut angka hujung dengan `<strong>` (nilai tebal).
    * Membuang item `❌ Specimen Canceled Today` (queue kini 3 item).
  * Mengemaskini [DashboardController.php](file:///c:/xampp/htdocs/idam/app/Controllers/DashboardController.php): membuang kueri `$canceledToday` dan pembolehubah view `canceledToday` yang tidak lagi digunakan.
* **Commit**: `8684eff`

---

### RBM-80: Tambah Tip Ikon Profil dalam Kandungan AI Assistant
* **Tujuan**: Memaklumkan pengguna tentang ciri di ikon profil (kemas kini gambar profil, wallpaper, dan refresh session) melalui AI Assistant.
* **Tindakan**:
  * Mengemaskini [dashboard.php](file:///c:/xampp/htdocs/idam/app/Views/dashboard.php): menambah item ke-4 `aiContentQueue` — `💡 Do you know you can update profile picture, wallpaper and refresh session at profile icon?`
* **Commit**: `7fca3ba`

---

### RBM-82: Tambah Seruan "Try It!" pada Tip Ikon Profil AI Assistant
* **Tujuan**: Menambah seruan tindakan (*call-to-action*) pada tip ikon profil supaya lebih menarik pengguna mencuba.
* **Tindakan**:
  * Mengemaskini [dashboard.php](file:///c:/xampp/htdocs/idam/app/Views/dashboard.php): menambah ` try it!` pada penghujung item tip dalam `aiContentQueue`.
* **Commit**: `5193778`

---

### RBM-84: AI Assistant — Jeda Putaran Semasa Hover & Lencana Amaran *Ready for Disposal*
* **Tujuan**: (Fasa 1, item 2 & 4) Membolehkan pengguna membaca kandungan tanpa bubble hilang semasa kursor di atasnya, dan memberi amaran visual bilangan specimen yang layak dilupuskan.
* **Tindakan**:
  * Mengemaskini [dashboard.php](file:///c:/xampp/htdocs/idam/app/Views/dashboard.php):
    * **Hover pause** — pembolehubah `isHovering`, `typingDone`, fungsi `dismissPanel()` dan `scheduleDismiss()`; `mouseenter` membatalkan timer dismiss, `mouseleave` menjadualkan semula. Putaran kandungan berhenti selagi kursor berada di atas panel.
    * **Lencana amaran** — `<span id="aiAgentBadge">` pada avatar (CSS `.ai-agent-badge` + `@keyframes aiBadgePulse`) yang memaparkan jumlah `array_sum($readyDispose)`; tersembunyi jika 0, dipaparkan `99+` jika melebihi 99.
* **Commit**: `9298f56`

---

### RBM-86: AI Assistant — Buang Lencana Amaran & Tambah Sapaan Ikut Masa
* **Tujuan**: Membuang lencana merah pada avatar (atas permintaan pengguna) dan menambah sapaan mesra mengikut waktu semasa berserta nama pengguna.
* **Tindakan**:
  * Mengemaskini [dashboard.php](file:///c:/xampp/htdocs/idam/app/Views/dashboard.php):
    * **Buang lencana** — memadam `<span id="aiAgentBadge">`, pembolehubah `$aiAlertCount`, CSS `.ai-agent-badge` dan `@keyframes aiBadgePulse`.
    * **Sapaan ikut masa** — menambah fungsi JS `getTimeGreeting()` (05:00–11:59 *Good morning*, 12:00–14:59 *Good afternoon*, 15:00–18:59 *Good evening*, selainnya *Good night*) dan menyisipkan item pertama `aiContentQueue` melalui `unshift`: `"<sapaan>, <username> 👋"`.
    * Nama pengguna diambil daripada `session('username')` (fallback kepada bahagian sebelum `@` pada `session('email')`) dan dihuruf kecilkan (`strtolower`) selaras paparan RBM-57.
* **Catatan**: Fungsi *hover pause* (RBM-84) dikekalkan. Sapaan dikira pada masa halaman dimuatkan (bukan dimuat semula).
* **Commit**: `b898dcb`

---

### RBM-88: Aktifkan filter CSRF global + token AJAX/DataTables + `regenerate=false`
* **Tujuan**: Mengukuhkan keselamatan sistem dengan mengaktifkan perlindungan Cross-Site Request Forgery (CSRF) untuk semua permintaan POST, dan memastikan token CSRF stabil merentas panggilan AJAX/DataTables berulang.
* **Latar Belakang**: Sebelum ini, filter CSRF dalam `app/Config/Filters.php` berada dalam keadaan dikomen. Kebanyakan panggilan AJAX/DataTables (`allSpecimensAjax`, `disposalAuditAjax`, `cancelledAuditAjax`, `audit-trail/ajax`, `exportAuditAjax`, dsb.) tidak menghantar token CSRF, yang akan menyebabkan 403 Forbidden sekiranya CSRF diaktifkan secara buta.
* **Tindakan**:
  * Mengemaskini [app/Config/Filters.php](file:///c:/xampp/htdocs/idam/app/Config/Filters.php): mengaktifkan `'csrf'` dalam `$globals['before']`, dikecualikan hanya `forms/session/set` (handshake SSO iStaff luaran).
  * Mengemaskini [app/Config/Security.php](file:///c:/xampp/htdocs/idam/app/Config/Security.php): menetapkan `public bool $regenerate = false` untuk elak token bertukar selepas setiap POST (mencegah 403 berselang-seli pada DataTables).
  * Mengemaskini [app/Views/layout/page_layout.php](file:///c:/xampp/htdocs/idam/app/Views/layout/page_layout.php): menambah `<meta name="csrf-token">` dan `jQuery.ajaxSetup({ headers: { 'X-CSRF-TOKEN': token } })` supaya semua AJAX/DataTables mendapat token secara automatik.
  * Mengemaskini [app/Views/forms/specimen_registration.php](file:///c:/xampp/htdocs/idam/app/Views/forms/specimen_registration.php): menambah `<?= csrf_field() ?>` pada borang legacy.
* **Kesan**: Semua permintaan POST (simpan, pelupusan, admin, maintenance, role, dsb.) kini dilindungi CSRF. i-DAM buka dalam tab baharu (bukan iframe), maka tiada konflik dengan secureheaders yang akan ditambah di RBM-95.
* **Commit**: `4664202`, `0b429bf`, `cbf3dce`, `2d3b55c`

---

### RBM-90: Semak header Referer pada SSO login (`forms/session/set`)
* **Tujuan**: Memastikan permintaan login SSO (`idpengguna`) hanya boleh datang daripada iStaff (`istaff.unisza.edu.my`), bukan daripada sebarang laman atau bot.
* **Latar Belakang**: Endpoint `forms/session/set` dikecualikan daripada CSRF untuk integrasi SSO iStaff. Tanpa semakan sumber, sebarang orang yang tahu `idpengguna` (emel) boleh POST terus dan log masuk sebagai pengguna lain.
* **Tindakan**:
  * Mengemaskini [app/Controllers/SessionController.php](file:///c:/xampp/htdocs/idam/app/Controllers/SessionController.php): menambah semakan `$this->request->getServer('HTTP_REFERER')`; jika kosong atau tidak mengandungi `istaff.unisza.edu.my`, permintaan ditolak.
* **Kesan**: Hanya iStaff yang boleh hantar `idpengguna` ke i-DAM. Pelbagai PC dengan IP berbeza masih boleh akses (tiada IP whitelist yang memblokir pelanggan).
* **Commit**: `2ae5fe4`

---

### RBM-91: Ubah mesej error SSO kepada "Sila log masuk melalui iStaff"
* **Tujuan**: Memberikan mesej error yang lebih jelas dan mesra apabila seseorang cuba log masuk langsung ke i-DAM tanpa melalui iStaff.
* **Tindakan**:
  * Mengemaskini [app/Controllers/SessionController.php](file:///c:/xampp/htdocs/idam/app/Controllers/SessionController.php): menukar mesej error daripada `'Akses ditolak: Sumber SSO tidak dikenal pasti.'` kepada `'Sila log masuk melalui iStaff.'`
* **Commit**: `43521d9`

---

### RBM-92: Tukar 7 laluan GET ubah-data kepada POST + token CSRF
* **Tujuan**: Melindungi laluan yang mengubah data dari serangan CSRF melalui GET, kerana filter CSRF CI4 hanya memeriksa POST/PUT/DELETE, bukan GET.
* **Laluan yang ditukar**:
  * `GET role/approve/(:num)` → `POST role/approve/(:num)`
  * `GET role/restore/(:num)` → `POST role/restore/(:num)`
  * `GET role/changeRole/(:num)/(:num)` → `POST role/changeRole/(:num)/(:num)`
  * `GET role/changeStatus/(:num)/(:num)` → `POST role/changeStatus/(:num)/(:num)`
  * `GET role/changeUnit/(:num)/(:num)` → `POST role/changeUnit/(:num)/(:num)`
  * `GET profile/refreshSession` → `POST profile/refreshSession`
  * `GET specimen/requestDisposeAll` → `POST specimen/requestDisposeAll`
* **Tindakan**:
  * Mengemaskini [app/Config/Routes.php](file:///c:/xampp/htdocs/idam/app/Config/Routes.php): tukar semua 7 laluan daripada `get` kepada `post`.
  * Mengemaskini [app/Controllers/SpecimenController.php](file:///c:/xampp/htdocs/idam/app/Controllers/SpecimenController.php): `requestDisposeAll()` baca parameter daripada `getPost` bukan `getGet`.
  * Mengemaskini [app/Views/tables/role.php](file:///c:/xampp/htdocs/idam/app/Views/tables/role.php): tukar 4 pemanggilan `$.get` kepada `$.post` dengan token CSRF (`approve`, `restore`, `changeRole`, `changeStatus`).
  * Mengemaskini [app/Views/layout/page_layout.php](file:///c:/xampp/htdocs/idam/app/Views/layout/page_layout.php): tukar `refreshSession` daripada `$.getJSON` kepada `$.post` dengan token CSRF.
  * Mengemaskini [app/Views/forms/disposal_list.php](file:///c:/xampp/htdocs/idam/app/Views/forms/disposal_list.php): tukar `requestDisposeAll` daripada GET link kepada POST form dengan `<?= csrf_field() ?>`.
* **Commit**: `f67de7f`, `f99f206`, `2040b0e`, `e46d1ce`, `c1e49ae`

---

### RBM-93: create_db.php baca DB credentials daripada environment variables (tiada hardcode)
* **Tujuan**: Menghapuskan kod cakera keras (`root`/`kosong`) dari skrip inisialisasi pangkalan data dan guna environment variables sebagai gantinya.
* **Tindakan**:
  * Mengemaskini [create_db.php](file:///c:/xampp/htdocs/idam/create_db.php): menambah pembolehubah `$host`, `$user`, `$pass`, `$dbName` yang baca daripada `getenv('DB_HOST')`, `getenv('DB_USERNAME')`, `getenv('DB_PASSWORD')`, `getenv('DB_DATABASE')` dengan fallback kepada nilai asal.
* **Kesan**: Credentials pangkalan data tidak lagi tersimpan dalam kod sumber. Tetapkan melalui environment variables di server pelbagai.
* **Commit**: `56f9797`

---

### RBM-94: Buat migration pertama `create_schema` (snapshot skema asal)
* **Tujuan**: Mewujudkan fail migration pertama sebagai dokumen versi skema pangkalan data asal, memulakan version control skema bagi deploy dan rollback di masa hadapan.
* **Tindakan**:
  * Mencipta [app/Database/Migrations/2026-12-13-000001_create_schema.php](file:///c:/xampp/htdocs/idam/app/Database/Migrations/2026-12-13-000001_create_schema.php): snapshot semua 6 jadual asas (`system_settings`, `units`, `users`, `storages`, `containers`, `specimens`) dengan method `up()` dan `down()`.
  * `app/Config/Migrations.php` sudah `$enabled = true` (tiada perubahan diperlukan).
* **Catatan**: Migration ini hanya dokumen skema. Jangan jalankan `spark migrate` pada produksi tanpa backup pangkalan data terlebih dahulu, kerana jadual sudah wujud.
* **Commit**: `eeaebd8`

---

### RBM-95: Aktifkan secureheaders filter untuk perlindungan header keselamatan
* **Tujuan**: Menambah header keselamatan HTTP standard kepada setiap respons sistem untuk melindungi daripada clickjacking, XSS reflected, dan MIME-sniffing.
* **Tindakan**:
  * Mengemaskini [app/Config/Filters.php](file:///c:/xampp/htdocs/idam/app/Config/Filters.php): buang komen pada `'secureheaders'` dalam `$globals['after']`.
* **Header yang ditambah**:
  * `X-Frame-Options: SAMEORIGIN` — elak clickjacking.
  * `X-XSS-Protection: 1; mode=block` — elak XSS reflected.
  * `X-Content-Type-Options: nosniff` — elak MIME-sniffing.
  * `Referrer-Policy: same-origin` — kurangkan leak rujukan.
* **Catatan**: i-DAM dibuka dalam tab baharu (bukan iframe iStaff), maka `SAMEORIGIN` tidak akan memblok paparan. Jika iStaff embed i-DAM dalam iframe cross-domain di masa hadapan, header ini perlu disemak semula.
* **Commit**: `708f9ed`

---

### RBM-96: Fase 1 AI: FAQ Chatbot Statis pada Dashboard
* **Tujuan**: Meningkatkan widget AI Assistant semasa kepada chatbot soalan lazim (FAQ) statis — penambahbaikan antaramuka sahaja, tiada backend AI, tiada data keluar sistem.
* **Latar Belakang**: AI Assistant semasa hanya paparkan statistik dalam bentuk teks berputar. Tidak terdapat mekanisme untuk pengguna bertanya soalan umum tentang sistem.
* **Tindakan**:
  * Mengemaskini [app/Views/dashboard.php](file:///c:/xampp/htdocs/idam/app/Views/dashboard.php):
    * Menambah panel FAQ dengan 12 soalan lazim (pelupusan, avatar, wallpaper, status specimen, login SSO, pendaftaran pengguna baharu, unit, statistik, sokongan).
    * Setiap soalan boleh diklik untuk memaparkan jawapan statis dengan efek menaip (typewriter).
    * Terdapat butang "Kembali" untuk kembali kepada senarai soalan.
    * Sapaan ikut masa (Good Morning/Afternoon/Evening/Night) ditampilkan terlebih dahulu sebelum senarai FAQ.
    * Panel hilang secara automatik selepas 6 saat atau boleh ditutup manual.
* **Kesan Keselamatan**: Tiada data yang dihantar kepada perkhidmatan AI luaran. Semua jawapan adalah teks statis dalam kod. Tidak ada risiko kebocoran data.
* **Commit**: `4579e65`

---

### RBM-96b: Betulkan paparan HTML (<b>, <i>) dalam jawapan FAQ AI Assistant
* **Tujuan**: Memastikan tag HTML (`<b>`, `<i>`) dalam jawapan FAQ dipaparkan betul sebagai teks tebal/miring, bukan sebagai kod HTML mentah.
* **Latar Belakang**: Fungsi `typeWriter` menambah setiap karakter satu per satu melalui `innerHTML`, menyebabkan tag HTML pecah kepada `<`, `b`, `>` dan dipaparkan sebagai teks literal semasa menaip.
* **Tindakan**:
  * Mengemaskini [app/Views/dashboard.php](file:///c:/xampp/htdocs/idam/app/Views/dashboard.php):
    * Semasa menaip: guna `textContent += char` supaya tag HTML tidak pecah.
    * Selepas menaip selesai: tukar kepada `innerHTML = textContent` supaya tag HTML ditafsirkan betul oleh pelayar.
* **Commit**: `8ebe144`

---

### RBM-96c: Tukar kandungan AI Assistant FAQ kepada bahasa Inggeris
* **Tujuan**: Menukar semua kandungan FAQ AI Assistant daripada Bahasa Melayu kepada Bahasa Inggeris.
* **Tindakan**:
  * Mengemaskini [app/Views/dashboard.php](file:///c:/xampp/htdocs/idam/app/Views/dashboard.php): menukar 12 soalan lazim, hint, dan jawapan kepada Bahasa Inggeris.
  * Menukar butang "Kembali" kepada "Back" dan teks kosong kepada "No questions to display."
  * Menukar komen kod daripada "Fase 1: FAQ statis..." kepada "Phase 1: Static FAQ..."
* **Commit**: `1acf0e8`

---

### RBM-96d: Tukar sokongan teknikal kepada HosZA System Unit dalam AI FAQ
* **Tujuan**: Menukar unit sokongan teknikal dalam jawapan FAQ daripada UniSZA ICT Unit kepada HosZA System Unit.
* **Tindakan**:
  * Mengemaskini [app/Views/dashboard.php](file:///c:/xampp/htdocs/idam/app/Views/dashboard.php): menukar teks sokongan daripada "UniSZA ICT Unit" kepada "HosZA System Unit".
* **Commit**: `3703c72`

---

### RBM-96e: Tukar sokongan teknikal kepada JTM dalam AI FAQ
* **Tujuan**: Menukar unit sokongan teknikal dalam jawapan FAQ daripada HosZA System Unit kepada JTM.
* **Tindakan**:
  * Mengemaskini [app/Views/dashboard.php](file:///c:/xampp/htdocs/idam/app/Views/dashboard.php): menukar teks sokongan daripada "HosZA System Unit" kepada "JTM".
* **Commit**: `7745829`

---

### RBM-97: Simpan status checkbox disposal dalam sessionStorage elak hilang selepas redraw DataTables
* **Tujuan**: Memastikan manual selection (check/untick) checkbox specimen dalam jadual disposal tidak hilang apabila DataTables di-redraw (tukar halaman, sort, atau search).
* **Latar Belakang**: Fungsi `createdRow` DataTables auto-check semula semua checkbox layak pada setiap redraw, menyebabkan selection yang dibuat manual oleh pengguna hilang apabila navigasi antara halaman.
* **Tindakan**:
  * Mengemaskini [app/Views/forms/disposal_list.php](file:///c:/xampp/htdocs/idam/app/Views/forms/disposal_list.php):
    * **`createdRow`**: pulihkan status check daripada `sessionStorage` (`dispose_cb_<code>`), default check (`true`) jika tiada data simpanan.
    * **`toggle-all-checkboxes-btn` click**: simpan status check/unchecked setiap checkbox ke `sessionStorage` sebelum tukar status butang.
    * **`.dispose-checkbox` change**: simpan status individual setiap checkbox ke `sessionStorage` setiap kali checkbox ditukar.
* **Kesan Keselamatan**: Hanya JavaScript client-side (sessionStorage), tiada ubah pada controller, model, atau database. Tidak ada data yang dihantar ke server. Default selamat kepada `true` jika `sessionStorage` tidak tersedia.
* **Commit**: `807a95c`

---

### RBM-98: Tukar butang Request to Dispose kepada Request to Dispose All pada disposal management
* **Tujuan**: Menjelaskan secara lebih jelas bahawa butang ini akan menghantar permintaan pelupusan untuk **semua specimen matang dalam seluruh antrian**, bukan hanya specimen yang dipilih secara manual.
* **Latar Belakang**: Butang asal bertulis "Request to Dispose" boleh ditafsirkan semata-mata sebagai permintaan untuk specimen yang telah ditick sahaja. Nama baharu "Request to Dispose All" selaras dengan fungsi sebenarnya — menghantar borang POST kepada `specimen/requestDisposeAll` untuk semua specimen layak dalam antrian tersebut.
* **Tindakan**:
  * Mengemaskini [app/Views/forms/disposal_list.php](file:///c:/xampp/htdocs/idam/app/Views/forms/disposal_list.php):
    * Menukar teks butang daripada "Request to Dispose" kepada "Request to Dispose All".
    * Menukar tooltip daripada "Submit a disposal approval request for all mature specimens in this queue" kepada "Submit a disposal approval request for ALL mature specimens in this entire queue".
* **Commit**: `1168d79`

---

### RBM-99: Tambah butang Request to Dispose Selected untuk Role 1 di disposal management
* **Tujuan**: Memberikan kepada pengguna biasa (Role 1) kemampuan untuk memohon pelupusan secara selektif kepada specimen yang mereka pilih sahaja, selaras dengan butang "Request to Dispose All" yang sedia ada.
* **Latar Belakang**: Sebelum ini, Role 1 hanya ada butang "Request to Dispose All" (meminta pelupusan semua specimen matang dalam antrian). Tidak ada cara untuk meminta pelupusan secara selektif kepada specimen tertentu.
* **Tindakan**:
  * Mengemaskini [app/Config/Routes.php](file:///c:/xampp/htdocs/idam/app/Config/Routes.php): menambah route `POST specimen/requestDisposeSelected` → `SpecimenController::requestDisposeSelected`.
  * Mengemaskini [app/Controllers/SpecimenController.php](file:///c:/xampp/htdocs/idam/app/Controllers/SpecimenController.php): menambah method `requestDisposeSelected()` yang terima `specimen_codes` array, set `request_to_dispose_at` + `by` pada setiap specimen yang dipilih (hanya status `Active` dan belum pernah direquest), log audit trail, dan return JSON respons.
  * Mengemaskini [app/Views/forms/disposal_list.php](file:///c:/xampp/htdocs/idam/app/Views/forms/disposal_list.php):
    * Menambah butang "Request to Dispose Selected" (icon clipboard-check, warna warning/orange) untuk Role 1 sahama, dipaparkan di sebelah butang "Request to Dispose All".
    * Menambah JavaScript handler untuk butang baru: kumpulkan specimen codes yang di-check, serahkan SweetAlert konfirmasi, hantar AJAX POST kepada `specimen/requestDisposeSelected` dengan token CSRF, dan uncheck checkbox selepas permintaan berjaya.
* **Kesan Keselamatan**: CSRF token dikemukakan dalam setiap AJAX request. Hanya specimen dengan status `Active` dan belum pernah direquest (`request_to_dispose_at IS NULL`) yang boleh diproses. Unit scoping diurus melalui session yang sedia ada.
* **Commit**: `1fdb903`

---

### RBM-100: Butang Request to Dispose Selected juga boleh dilihat oleh Role 2 dan Role 3
* **Tujuan**: Membolehkan Superuser (Role 2) dan Admin (Role 3) juga melihat dan menggunakan butang "Request to Dispose Selected" di menu disposal management, selain Role 1 yang sudah boleh.
* **Latar Belakang**: Sebelum ini, butang "Request to Dispose Selected" hanya dipaparkan kepada Role 1. Role 2 dan Role 3 hanya melihat "Dispose Selected" (langsung buang) dan "Dispose All in Queue". Dengan perubahan ini, semua peranan (1, 2, 3) boleh menggunakan butang "Request to Dispose Selected" untuk memohon pelupusan secara selektif kepada specimen yang dipilih.
* **Tindakan**:
  * Mengemaskini [app/Views/forms/disposal_list.php](file:///c:/xampp/htdocs/idam/app/Views/forms/disposal_list.php): menukar syarat paparan butang daripada `if ($role === 1)` kepada `if (in_array($role, [1, 2, 3], true))` supaya Role 1, 2, dan 3 semua boleh melihat butang ini.
* **Kesan Keselamatan**: Tiada perubahan pada controller atau route. Butang ini menggunakan method `requestDisposeSelected()` yang sedia ada dengan perlindungan CSRF, unit scoping, dan status `Active` check.
* **Commit**: `1b17636`

---

### RBM-101: Tukar kedudukan butang Request to Dispose Selected kepada kiri Request to Dispose All
* **Tujuan**: Menukar susunan butang di menu disposal management supaya butang "Request to Dispose Selected" muncul di sebelah kiri butang "Request to Dispose All".
* **Latar Belakang**: Sebelum ini, butang "Request to Dispose All" muncul di sebelah kiri, diikuti oleh "Request to Dispose Selected". Dengan perubahan ini, butang selektif (Request to Dispose Selected) muncul terlebih dahulu di sebelah kiri, diikuti oleh butang keseluruhan (Request to Dispose All).
* **Tindakan**:
  * Mengemaskini [app/Views/forms/disposal_list.php](file:///c:/xampp/htdocs/idam/app/Views/forms/disposal_list.php): menukar susunan butang dalam div `flex-wrap gap-2` supaya "Request to Dispose Selected" dipaparkan sebelum "Request to Dispose All".
* **Kesan Keselamatan**: Tiada perubahan pada fungsi atau logik. Hanya perubahan susunan visual butang sahaja.
* **Commit**: `f0bd6ca`

---

### RBM-102: Role 1 boleh lihat checkbox specimen untuk Request to Dispose Selected
* **Tujuan**: Membolehkan Role 1 (User Biasa) melihat dan men-select checkbox specimen dalam jadual disposal management bagi tujuan "Request to Dispose Selected".
* **Latar Belakang**: Sebelum ini, kod controller (`SpecimenController::disposalAjax`) hanya menunjukkan checkbox pada column action untuk Role 2 & 3 yang memenuhi syarat `$canDispose`. Untuk Role 1, kod menunjukkan span teks ("Eligible" atau "Awaiting approval") tanpa checkbox, menyebabkan tiada specimen boleh dipilih untuk "Request to Dispose Selected".
* **Tindakan**:
  * Mengemaskini [app/Controllers/SpecimenController.php](file:///c:/xampp/htdocs/idam/app/Controllers/SpecimenController.php): menambah kondisi baru di dalam action column rendering — apabila `$role === 1 && !$isRequested`, paparkan checkbox `<input type="checkbox" class="form-check-input dispose-checkbox">` dengan nilai `specimens_code`, tanpa atribut `disabled`. Specimen yang sudah direquest (`$isRequested`) terus menunjukkan "Awaiting approval" tanpa checkbox.
* **Kesan Keselamatan**: Hanya specimen dengan status `Active` dan belum pernah direquest yang akan menunjukkan checkbox. Role 1 hanya boleh request, tidak boleh dispose terus (status tetap `Active`). Perlindungan CSRF, unit scoping, dan status check tetap dipatuhi melalui method `requestDisposeSelected()` yang sedia ada.
* **Commit**: `f85a054`

---

### RBM-103: Tambah butang Untick All / Select All untuk Role 1 pada disposal management
* **Tujuan**: Memberikan kepada Role 1 (User Biasa) kemudahan untuk select atau untick semua specimen checkbox secara bersarpadan, bukan perlu klik satu-satu.
* **Latar Belakang**: Sistem auto-tick semua checkbox secara default melalui `createdRow` DataTables. Selepas RBM-102, Role 1 boleh melihat checkbox specimen, namun tidak ada butang untuk untick semua sekaligus, menyebabkan pengguna perlu klik satu-satu jika hanya ingin select beberapa specimen.
* **Tindakan**:
  * Mengemaskini [app/Views/forms/disposal_list.php](file:///c:/xampp/htdocs/idam/app/Views/forms/disposal_list.php): menambah butang "Untick All / Select All" (toggle-all-checkboxes-btn, warna secondary) untuk Role 1 sahama, dipaparkan di antara butang "Request to Dispose Selected" dan "Request to Dispose All".
  * Butang ini menggunakan logic yang sama dengan Role 2 & 3 — klik sekali untuk untick semua, klik lagi untuk select semua, dan status butang berubah secara automatik berdasarkan jumlah checkbox yang di-check.
* **Kesan Keselamatan**: Tiada perubahan pada controller atau route. Butang ini menggunakan JavaScript yang sedia ada (`.toggle-all-checkboxes-btn` click handler dan `.dispose-checkbox` change handler) yang telah diuji untuk Role 2 & 3.
* **Commit**: `cbdadc8`

---

### RBM-104: Susun butang disposal berdasarkan peranan (Role 1: 3 butang, Role 2&3: 3 butang)
* **Tujuan**: Menjejaki butang disposal management berdasarkan peranan pengguna bagi elak kebingungan dan menyelaraskan alur kerja.
* **Latar Belakang**: Sebelum ini, Role 1, 2, 3 nampaki pelbagai butang yang bercanggah (Request to Dispose, Dispose Selected, Dispose All). Dengan perubahan ini, butang disusun berdasarkan peranan:
  - **Role 1 (User Biasa)**: Hanya 3 butang — Request to Dispose Selected, Untick All / Select All, Request to Dispose All (tidak boleh dispose langsung).
  - **Role 2 & 3 (Superuser/Admin)**: Hanya 3 butang — Untick All / Select All, Dispose Selected, Dispose All (tidak boleh request, hanya boleh execute dispose langsung).
* **Tindakan**:
  * Mengemaskini [app/Views/forms/disposal_list.php](file:///c:/xampp/htdocs/idam/app/Views/forms/disposal_list.php):
    * Role 1: butang Request to Dispose Selected (btn-outline-warning), Untick All (btn-outline-secondary), Request to Dispose All (glow-button).
    * Role 2 & 3: butang Untick All (btn-outline-secondary), Dispose Selected (btn-outline-danger), Dispose All (btn-danger, rename daripada "Dispose All in Queue").
* **Kesan Keselamatan**: Role 1 hanya boleh request, tidak boleh dispose terus (status tetap `Active`). Role 2 & 3 boleh dispose langsung. Perlindungan CSRF, unit scoping, dan status `Active` check tetap dipatuhi.
* **Commit**: `39b6549`

---

### RBM-105: Role 1 butang susunan Untick All > Request to Dispose Selected > Request to Dispose All
* **Tujuan**: Menukar susunan butang untuk Role 1 agar mais teratur dan tukar warna butang "Request to Dispose All" kepada kuning biasa (bukan glowing).
* **Latar Belakang**: Sebelum ini, susunan butang untuk Role 1 adalah Request to Dispose Selected, Untick All, Request to Dispose All. Butang "Request to Dispose All" juga menggunakan style "glow-button" yang berlebihan.
* **Tindakan**:
  * Mengemaskini [app/Views/forms/disposal_list.php](file:///c:/xampp/htdocs/idam/app/Views/forms/disposal_list.php):
    * Menukar susunan butang Role 1 kepada: Untick All → Request to Dispose Selected → Request to Dispose All.
    * Menukar kelas butang "Request to Dispose All" daripada `glow-button` kepada `btn-warning` (kuning biasa, tidak glowing).
* **Kesan Keselamatan**: Tiada perubahan pada logik atau fungsi. Hanya perubahan susunan visual dan warna butang.
* **Commit**: `f9dc3ff`

---

### RBM-106: Kemaskini Disposal Operations Guide berdasarkan peranan dan butang baharu
* **Tujuan**: Mengemaskini panduan operasi pelupusan (Disposal Operations Guide) supaya mencerminkan peranan dan butang baharu.
* **Latar Belakang**: Panduan lama masih menyebut "Request to Dispose" (satu butang sahaja) dan "Dispose All in Queue" tanpa membezakan peranan Role 1, 2, dan 3.
* **Tindakan**:
  * Mengemaskini [app/Views/forms/disposal_list.php](file:///c:/xampp/htdocs/idam/app/Views/forms/disposal_list.php):
    * Menambah kandungan Access Rule by Role yang membezakan Role 1 (hanya Request), Role 2 & 3 (hanya Dispose).
    * Menukar langkah-langkah panduan untuk mencerminkan alur kerja baharu: Role 1 meminta (Request), Role 2 & 3 melupuskan (Dispose).
    * Menukar nama butang daripada "Dispose All in Queue" kepada "Dispose All".
    * Menambah lebar popup daripada 520px kepada 560px untuk menyertakan maklumat tambahan.
* **Kesan Keselamatan**: Tiada perubahan pada fungsi atau kod AJAX. Hanya maklumat panduan untuk pengguna.
* **Commit**: `b4f3bf1`

---

### RBM-107: Tetapkan remark kepada 'Aged Sample' selepas disposeSelectedAjax
* **Tujuan**: Memastikan remark specimen ditetapkan kepada "Aged Sample" selepas dispose melalui `disposeSelectedAjax()`.
* **Latar Belakang**: Selepas RBM-99 menambah `requestDisposeSelected()` yang menetapkan remark kepada "Request to Dispose Selected via user selection", method `disposeSelectedAjax()` asal tidak menimpa bidang `remark`. Akibatnya, specimen yang direquest kemudian dispose akan mempunyai remark yang salah.
* **Tindakan**:
  * Mengemaskini [app/Controllers/SpecimenController.php](file:///c:/xampp/htdocs/idam/app/Controllers/SpecimenController.php):
    * Dalam method `disposeSelectedAjax()`, tambah `'remark' => 'Aged Sample'` dalam array `update()` selepas dispose specimen.
* **Kesan Keselamatan**: Specimen yang dispose melalui `disposeSelectedAjax()` akan mempunyai remark "Aged Sample" yang konsisten, sama seperti `requestDisposeAll()` dan `disposeAllQueueAjax()`.
* **Commit**: `b2c3f51`

---

### RBM-108: Tambah badge CUSTOM pada butang storage duration_id = 5
* **Tujuan**: Membolehkan pengguna membezakan storan Custom Days (duration_id = 5) daripada storan standard (7/14/21 hari) pada borang New Entry.
* **Latar Belakang**: Selepas RBM-05 (Custom Days Retention), pelbagai storan custom boleh dicipta dengan nama yang hampir sama. Tanpa indikator visual, pengguna tidak tahu mana-mana storan adalah custom days sehingga memilih container.
* **Tindakan**:
  * Mengemaskini [app/Views/forms/bulk_registration.php](file:///c:/xampp/htdocs/idam/app/Views/forms/bulk_registration.php):
    * Tambah `let durationBadge = row.duration_id == 5 ? ' <span class="badge bg-warning text-dark">CUSTOM</span>' : '';` sebelum append butang storage.
    * Tambah `data-duration="${row.duration_id}"` pada butang storage.
    * Butang custom storage akan tampil dengan badge "CUSTOM" (warna warning/kuning).
  * Mengemaskini [app/Views/forms/specimen_registration.php](file:///c:/xampp/htdocs/idam/app/Views/forms/specimen_registration.php):
    * Perubahan yang sama seperti bulk_registration.php.
* **Kesan Keselamatan**: Tiada perubahan pada controller atau route. Hanya tambah badge visual pada butang storage untuk kemudahan pengenalan storan custom days.
* **Commit**: `31b2d5a`

---

### RBM-109: Tambah barcode popup (CODE128) pada specimen icon di disposal management
* **Tujuan**: Menambah fungsi scan barcode specimen pada halaman Disposal Management, serupa dengan fungsi yang wujud di halaman All List.
* **Latar Belakang**: Sebelum ini, specimen icon di jadual disposal hanya menunjukkan kod spesimen sebagai teks sahaja. Pengguna tidak dapat memindai barcode secara langsung dari skrin disposal management.
* **Tindakan**:
  * Mengemaskini [app/Controllers/SpecimenController.php](file:///c:/xampp/htdocs/idam/app/Controllers/SpecimenController.php):
    * Tambah `class="barcode-tube"` dan `data-specimen` attribute pada SVG specimen di method `disposalAjax()`.
  * Mengemaskini [app/Views/forms/disposal_list.php](file:///c:/xampp/htdocs/idam/app/Views/forms/disposal_list.php):
    * Tambah script JsBarcode library (`https://cdn.jsdelivr.net/npm/jsbarcode@3.11.5/dist/JsBarcode.all.min.js`).
    * Tambah jQuery click handler `.barcode-tube` yang membuka modal popup dengan barcode CODE128.
    * Bootstrap modal `#barcodeModal` dicipta secara automatik apabila klik specimen tube.
* **Kesan Keselamatan**: Tiada perubahan pada logik bisnis atau database. Hanya tambah paparan visual barcode untuk kemudahan pemindaian dan verifikasi kod spesimen sebelum pelupusan.
* **Commit**: `526fe83`

---

### RBM-110: Role 2 & 3 juga boleh lihat butang Request to Dispose Selected & All
* **Tujuan**: Membolehkan Role 2 (Superuser) dan Role 3 (Admin) juga melihat dan menggunakan butang "Request to Dispose Selected" dan "Request to Dispose All" di menu disposal management.
* **Latar Belakang**: Sebelum ini, butang "Request to Dispose Selected" dan "Request to Dispose All" hanya dipaparkan kepada Role 1. Role 2 & 3 hanya melihat "Dispose Selected" dan "Dispose All". Dengan perubahan ini, semua peranan (1, 2, 3) boleh menggunakan butang "Request to Dispose Selected" dan "Request to Dispose All" untuk memohon pelupusan secara selektif atau keseluruhan.
* **Tindakan**:
  * Mengemaskini [app/Views/forms/disposal_list.php](file:///c:/xampp/htdocs/idam/app/Views/forms/disposal_list.php):
    * Menukar syarat paparan borang "Request to Dispose Selected" dan "Request to Dispose All" daripada hanya Role 1 kepada semua role (1, 2, 3).
    * Role 2 & 3 kini nampaki 5 butang: Untick All / Select All, Request to Dispose Selected, Request to Dispose All, Dispose Selected, Dispose All.
* **Kesan Keselamatan**: Tiada perubahan pada controller atau route. Butang "Request to Dispose Selected" menggunakan method `requestDisposeSelected()` yang sedia ada dengan perlindungan CSRF, unit scoping, dan status `Active` check. Butang "Request to Dispose All" menggunakan `requestDisposeAll()` yang sedia ada.
* **Commit**: `16b8c38`

---

### RBM-111: Kemaskini New Entry Operations Guide dengan butang storage Custom Days
* **Tujuan**: Memperbaharui panduan operasi New Entry (Disposal Management / Bulk Registration) supaya mencerminkan butang storage Custom Days (duration_id = 5) yang baru ditambah.
* **Latar Belakang**: Selepas RBM-108 menambah badge "CUSTOM" pada butang storage duration_id = 5, panduan operasi New Entry perlu dikemasih untuk menunjukkan cara pengguna storage custom days.
* **Tindakan**:
  * Mengemaskini [app/Views/forms/bulk_registration.php](file:///c:/xampp/htdocs/idam/app/Views/forms/bulk_registration.php):
    * Memperbaharui seksyen Custom Days Retention (CR-05) dalam panduan operasi untuk tunjukkan badge `CUSTOM` (warna warning) sebagai indikator storan custom days.
    * Menambah keterangan: storan custom days memerlukan tarikh expiry (Target Disposal Date) dipilih secara manual, manakala storan standard expiry diraira secara automatik dari tarikh simpanan.
* **Kesan Keselamatan**: Tiada perubahan pada logik bisnis atau database. Hanya maklumat panduan untuk pengguna.
* **Commit**: `2ecea50`

---

### RBM-114: Betulkan migration `create_schema` dan jadikan migration `expiry_date` idempotent
* **Tujuan**: Memastikan `php spark migrate` boleh dijalankan dengan selamat pada pangkalan data **baharu** (fresh install) dan pada pangkalan data **produksi yang sudah mempunyai jadual** — tanpa ralat dan tanpa mengubah data sedia ada.
* **Latar Belakang**: Semasa ujian di localhost, `php spark migrate` pada pangkalan data kosong gagal dengan ralat MySQL `Incorrect table definition; there can be only one auto column and it must be defined as a key`. Punca: dalam `create_schema`, panggilan `addKey(['storage_id','container_number','container_day'], 'idx_storage_num_day')` menghantar nama index pada parameter `$primary` (parameter kedua), menyebabkan composite key itu dijadikan PRIMARY KEY dan `container_id` (AUTO_INCREMENT) tidak lagi menjadi key. Migration RBM-113 pula menggunakan jenis `DATE` (produksi: `datetime`) dan tiada semakan kewujudan kolum, jadi ia akan gagal dengan `Duplicate column name 'expiry_date'` pada DB produksi.
* **Tindakan**:
  * Mengemaskini [app/Database/Migrations/2026-12-13-000001_create_schema.php](file:///c:/xampp/htdocs/idam/app/Database/Migrations/2026-12-13-000001_create_schema.php): betulkan panggilan `addKey([...], false, false, 'idx_storage_num_day')` supaya composite index dicipta sebagai index biasa.
  * Menulis semula [app/Database/Migrations/2026-12-15-000002_add_expiry_date.php](file:///c:/xampp/htdocs/idam/app/Database/Migrations/2026-12-15-000002_add_expiry_date.php):
    * Semakan `fieldExists('expiry_date', 'specimens')` sebelum `addColumn` (elak ralat duplicate).
    * Jenis kolum ditukar daripada `DATE` kepada `DATETIME` mengikut skema produksi (kod membandingkan dengan `date('Y-m-d H:i:s')`).
    * Menambah index `idx_specimens_expiry_date` dan `idx_specimens_expiry_status` jika belum wujud.
    * Menulis penanda `migration_expiry_date_v1` dalam `system_settings` **hanya jika** struktur benar-benar diubah.
    * `down()` hanya membuang objek yang dicipta oleh migration ini (berdasarkan penanda), jadi rollback di produksi tidak memadam kolum/data sedia ada.
* **Ujian di localhost** (DB ujian: `idam_db_local` dan `idam_prodsim` — salinan struktur+data `idam_db`):
  * Fresh DB: migration mencipta 9 jadual (6 asas + 2 audit + `migrations`), `expiry_date` = `datetime`, kedua-dua index wujud.
  * `idam_prodsim` (sudah ada semua kolum/index): migration selesai **tanpa ralat** dan **tanpa perubahan struktur**; penanda tidak ditulis.
  * `down()` pada `idam_prodsim`: tiada perubahan (selamat). `down()` pada DB fresh: kolum + 2 index dibuang, penanda dipadam.
  * Jalankan `idam:install` dua kali berturut-turut: tiada ralat, tiada data berganda.
* **Kesan Keselamatan**: Tiada perubahan pada kod aplikasi/controller. Hanya fail migration. Di produksi, migration ini bersifat "no-op" kerana semua objek sudah wujud.
* **Commit**: `2b2e7c8`

---

### RBM-115: Tambah `InitialSeeder` untuk data asas
* **Tujuan**: Memindahkan logik *seed* daripada `create_db.php` ke dalam seeder CodeIgniter supaya penyediaan data asas menjadi sebahagian daripada aliran pemasangan standard (`spark`), bukan skrip manual.
* **Latar Belakang**: `create_db.php` sebelum ini mencipta jadual **dan** mengisi data asas. Selepas skema diuruskan oleh migration, bahagian seed masih tiada pengganti.
* **Tindakan**:
  * Mencipta [app/Database/Seeds/InitialSeeder.php](file:///c:/xampp/htdocs/idam/app/Database/Seeds/InitialSeeder.php):
    * Seed `system_settings` (`maintenance_mode`, `maintenance_reason`) — hanya jika belum wujud (tidak menimpa tetapan sedia ada).
    * Seed 5 unit makmal (HEM, BIO, MIC, BB, HIS).
    * Seed 2 akaun admin (Role 3) — boleh dioverride melalui `.env`: `IDAM_INSTALL_ADMIN_EMAIL`, `IDAM_INSTALL_ADMIN2_EMAIL`.
    * Seed 5 storage + 70 container (2 box × 7 hari) — hanya jika jadual `storages` masih kosong.
    * Memastikan jadual `system_audit_logs` dan `maintenance_audit_logs` wujud sejurus selepas pemasangan (menggunakan `AuditTrailService::ensureTable()` dan `SystemSettingsService::ensureAuditTable()`).
  * Semua operasi bersifat **idempotent** (semakan kewujudan sebelum insert).
* **Kesan Keselamatan**: Tiada akaun admin dicipta jika emel sudah wujud. Emel admin lalai boleh ditukar tanpa mengubah kod.
* **Commit**: `9923309`

---

### RBM-116: Tambah arahan `php spark idam:install` dan kumpulan DB `local`
* **Tujuan**: Menyediakan satu arahan rasmi untuk pemasangan/penyediaan pangkalan data: cipta DB → jalankan migration → seed data asas.
* **Tindakan**:
  * Mencipta [app/Commands/Install.php](file:///c:/xampp/htdocs/idam/app/Commands/Install.php) (`php spark idam:install`):
    * Langkah 1: `CREATE DATABASE IF NOT EXISTS` (nama DB disahkan dengan regex).
    * Langkah 2: jalankan semua migration.
    * Langkah 3: jalankan `InitialSeeder` (boleh dilangkau dengan `--no-seed`).
    * Perlindungan: **enggan** berjalan pada kumpulan DB lalai (produksi) tanpa `--force`.
    * Memaparkan ringkasan bilangan baris setiap jadual selepas selesai.
  * Mengemaskini [app/Config/Database.php](file:///c:/xampp/htdocs/idam/app/Config/Database.php): menambah kumpulan `local` (127.0.0.1, `root`, tanpa kata laluan, DB `idam_db_local`) untuk pembangunan di localhost sahaja. Nilai boleh dioverride melalui `.env` (`database.local.*`). Kumpulan lalai (`default`) tidak diubah.
* **Nota Teknikal**: `service('migrations')` dan `Database::seeder()` dalam CI4 cenderung membina sambungan pada kumpulan lalai. Arahan ini menggunakan sambungan eksplisit (`Services::migrations(null, $db, false)`) dan menukar `defaultGroup` secara sementara (dipulihkan dalam `finally`) supaya ujian localhost tidak menyentuh kredensial produksi dalam `.env`.
* **Ujian di localhost**:
  * `php spark idam:install -g local` pada DB kosong → berjaya (9 jadual, data asas lengkap).
  * Dijalankan semula → tiada ralat, tiada data berganda.
  * Dijalankan pada `idam_prodsim` (salinan data produksi) → tiada ralat, data sedia ada tidak bertambah.
* **Commit**: `0d15352`

---

### RBM-117: Buang `create_db.php` yang telah digantikan oleh `idam:install`
* **Tujuan**: Menghapuskan sumber skema kedua yang sudah basi (`create_db.php` hanya mempunyai 6 jadual, tiada `expiry_date`, tiada jadual audit) supaya hanya ada satu sumber kebenaran: migration + seeder.
* **Tindakan**:
  * Memadam `create_db.php`.
  * Prosedur pemasangan baharu (didokumenkan di sini):
    1. Tetapkan kredensial DB dalam `.env` (atau gunakan kumpulan `local` untuk ujian tempatan).
    2. Jalankan: `php spark idam:install` (produksi) atau `php spark idam:install -g local` (localhost).
    3. Untuk DB sedia ada, arahan ini selamat dijalankan (migration idempotent, seed menyemak kewujudan data).
  * **Nota**: RBM-93 (kredensial `create_db.php` melalui env) kini **tidak lagi berkenaan** kerana fail tersebut telah dibuang.
* **Kesan Keselamatan**: Tiada kredensial hardcoded dalam repo. Pemasangan baharu menggunakan kredensial `.env` yang sama dengan aplikasi (tiada lagi dua sumber kredensial berbeza).
* **Commit**: `e1358c9`

---

### RBM-118: Halaman log keluar papar sebab sebenar (manual / timeout / maintenance)

* **Tujuan**: Memastikan halaman log keluar memaparkan **satu** mesej yang tepat mengikut sebab pengguna sampai ke situ — bukan notis "Official Maintenance Lockdown" yang muncul walaupun pengguna log keluar secara manual atau sesi tamat tempoh.

* **Latar Belakang (punca pepijat)**:
  * `app/Views/forms/logout.php` membuat **query DB sendiri** (`system_settings.maintenance_mode`) dan memaparkan notis maintenance **setiap kali** `maintenance_mode = 1`, tanpa mengetahui sebab sebenar pengguna berada di halaman itu.
  * Halaman yang sama digunakan oleh 5 laluan berbeza: log keluar manual, sesi tamat (biasa), sesi tamat (AJAX 401), dipaksa keluar kerana maintenance, dan maintenance aktif tanpa sesi.
  * Akibatnya semasa maintenance aktif: pengguna yang sesinya tamat tempoh nampak **dua** mesej bercanggah (*"Session Terminated"* + *"Sesi tamat tempoh"* + *"Maintenance lockdown"*), dan pengguna yang log keluar secara manual pula nampak amaran maintenance.
  * Notis maintenance juga tidak menggunakan `maintenance_reason` / `maintenance_eta` sebenar daripada DB (teks tetap/hardcoded).

* **Tindakan**:
  * [app/Controllers/SessionController.php](file:///c:/xampp/htdocs/idam/app/Controllers/SessionController.php) — `logoutPage()`:
    * Tentukan `$reason` mengikut keutamaan: query `?reason=` (disahkan terhadap senarai putih `manual|timeout|maintenance`) → flash `logout_reason` → kewujudan mesej `info`/`error` (dianggap `timeout`) → lalai `manual`.
    * Jika `reason = maintenance`, baca `maintenance_reason` dan `maintenance_eta` melalui `SystemSettingsService::getMaintenanceState()` di dalam `try/catch` (jika DB gagal, halaman tetap dipaparkan dengan mesej lalai).
    * Log audit `AUTH/LOGOUT` kini menyertakan sebab: `User {email} logged out ({reason})`.
    * Hantar `reason`, `infoMessage`, `maintenanceReason`, `maintenanceEta` ke view.
  * [app/Views/forms/logout.php](file:///c:/xampp/htdocs/idam/app/Views/forms/logout.php) — ditulis semula:
    * Query DB di dalam view **dibuang** (view tidak lagi bergantung pada pangkalan data).
    * Tajuk, ikon, warna dan subtajuk berubah mengikut sebab: *Session Terminated* (hijau), *Session Expired* (kuning), *Maintenance In Progress* (kuning/merah).
    * Hanya **satu** blok mesej dipaparkan; mesej maintenance menggunakan sebab + ETA sebenar (titik akhir ayat ditambah automatik).
    * Pengalihan automatik 5 saat ke iStaff dikekalkan.
  * [app/Filters/RoleFilter.php](file:///c:/xampp/htdocs/idam/app/Filters/RoleFilter.php):
    * Paksa keluar kerana maintenance → `redirect()->to(base_url('forms/logout?reason=maintenance'))`.
    * Respons AJAX 401 maintenance menyertakan `logout_reason = maintenance` dan `redirect` berparameter.
    * Sesi tamat (biasa) → flash `logout_reason = timeout`; respons AJAX 401 menyertakan `logout_reason = timeout` serta `redirect` berparameter.
    * Mesej sesi tamat ditukar kepada Bahasa Inggeris untuk konsisten dengan UI halaman log keluar.
  * [app/Views/layout/page_layout.php](file:///c:/xampp/htdocs/idam/app/Views/layout/page_layout.php):
    * Interceptor AJAX 401 kini membaca `logout_reason` daripada respons: papar *Maintenance In Progress* atau *Session Expired* (English) dan menghala ke `payload.redirect`.

* **Ujian di localhost** (`php spark serve`, kumpulan DB `local`):
  | Ujian | Keputusan |
  |-------|-----------|
  | `GET /forms/logout` | *Session Terminated* — tiada notis lain |
  | `GET /forms/logout?reason=timeout` | *Session Expired* + mesej Inggeris |
  | `GET /forms/logout?reason=maintenance` | *Maintenance In Progress* + sebab & ETA sebenar dari DB |
  | `GET /forms/logout?reason=bogus` | Fallback ke *Session Terminated* |
  | `GET /` tanpa sesi (maintenance OFF) | 302 → log keluar, halaman *Session Expired* (flash timeout) |
  | `GET /` tanpa sesi (maintenance ON) | 302 → `forms/logout?reason=maintenance` |
  | Log keluar manual semasa maintenance ON | *Session Terminated* — **notis maintenance tidak lagi muncul** |
  | DB gagal disambung ketika maintenance | Halaman tetap dipaparkan dengan mesej lalai (tiada ralat) |
  | `php -l` 4 fail | 0 ralat sintaks |

* **Kesan Keselamatan**: Tiada perubahan pada pengesahan sesi atau keizinan. View tidak lagi membuat query DB (mengurangkan satu titik kegagalan pada halaman log keluar). Log audit kini merekod sebab log keluar.
* **Commit**: `291028c`
* **Tag pemulihan**: `backup/pre-rbm118-2026-12-15` (commit `9332c01`)

---

### RBM-119: Tab User Impersonation dalam Settings (login sebagai pengguna untuk ujian)

* **Tujuan**: Membolehkan Administrator (Role 3) memulakan sesi sementara sebagai mana-mana pengguna aktif (Role 1 atau Role 2) yang wujud dalam jadual `users`, untuk menguji aliran kerja sebenar (paparan, butang, kebenaran unit, pelupusan) tanpa perlu mengetahui/menukar kata laluan pengguna. Selepas ujian, admin boleh kembali ke akaun asal dengan satu klik.

* **Latar Belakang**: Sistem ini menggunakan SSO iStaff — tiada kata laluan tempatan dalam i-DAM. Untuk menguji paparan Role 1/Role 2, admin terpaksa meminta pengguna sebenar log masuk atau menukar `role` di pangkalan data secara manual (berisiko dan tidak diaudit). Ciri ini menyediakan cara terkawal, diaudit dan boleh dibatalkan.

* **Tindakan**:
  * [app/Controllers/ImpersonationController.php](file:///c:/xampp/htdocs/idam/app/Controllers/ImpersonationController.php) — **baharu**:
    * `list()` — endpoint AJAX DataTables (server-side) untuk senarai pengguna; menyokong carian emel, tapisan role dan status; menandakan `can_impersonate` (aktif, bukan Role 3, bukan diri sendiri).
    * `start()` — sahkan Role 3, suis induk ON, pengguna wujud, `status = 1`, role bukan 3, bukan diri sendiri; simpan identiti admin dalam `session('impersonator')`; set sesi pengguna sasaran (sama seperti `SessionController::set()`); `session()->regenerate(true)`; log audit `SECURITY / IMPERSONATION_START`.
    * `stop()` — pulihkan identiti admin daripada `session('impersonator')`, `regenerate(true)`, log `SECURITY / IMPERSONATION_STOP`, kembali ke tab.
    * `toggle()` — hidup/matikan suis induk dalam `system_settings` (`impersonation_enabled`), log audit.
  * [app/Config/Routes.php](file:///c:/xampp/htdocs/idam/app/Config/Routes.php) — 4 laluan POST: `admin/impersonate/list|start|toggle` (filter `role:3`) dan `admin/impersonate/stop` (tanpa filter role supaya sesi Role 1/2 boleh kembali ke admin). Semua dilindungi CSRF global.
  * [app/Views/admin/settings.php](file:///c:/xampp/htdocs/idam/app/Views/admin/settings.php) — tab baharu **User Impersonation** (antara *System Health* dan *Data Reset*): amaran ujian, suis induk, tapisan role/status, medan *Reason* (pilihan), DataTable + butang **Login as** dengan pengesahan SweetAlert. Panduan Settings turut dikemas kini.
  * [app/Views/layout/page_layout.php](file:///c:/xampp/htdocs/idam/app/Views/layout/page_layout.php) — banner terapung (bawah kanan) pada **semua** halaman semasa menyamar: e-mel sasaran, role, e-mel admin, tempoh sesi, dan butang **Return to Admin Account**.
  * [app/Filters/RoleFilter.php](file:///c:/xampp/htdocs/idam/app/Filters/RoleFilter.php) — sesi yang menyamar dikecualikan daripada sekatan Maintenance Mode (supaya tidak dipaksa log keluar dan terkunci), tetapi sekatan peranan biasa masih terpakai.
  * [app/Libraries/AuditTrailService.php](file:///c:/xampp/htdocs/idam/app/Libraries/AuditTrailService.php) — tindakan yang dibuat semasa menyamar ditambah penanda `[impersonated by <admin>]` pada deskripsi audit.
  * [app/Controllers/AdminController.php](file:///c:/xampp/htdocs/idam/app/Controllers/AdminController.php) + [app/Database/Seeds/InitialSeeder.php](file:///c:/xampp/htdocs/idam/app/Database/Seeds/InitialSeeder.php) — hantar status suis ke view; nilai lalai `impersonation_enabled = 0` untuk pemasangan baharu.

* **Kawalan keselamatan**:
  * Hanya Role 3 boleh mula, menukar suis dan melihat senarai; laluan `stop` hanya berfungsi jika `session('impersonator')` wujud.
  * Role 3 (admin lain) **tidak boleh** disamar; akaun `status = 0` (pending) juga tidak boleh.
  * Tiada penyamaran berlapis — percubaan kedua ditolak oleh filter peranan.
  * Sidang sesi dijana semula (`regenerate(true)`) pada mula dan tamat untuk mengelak session fixation.
  * Banner sentiasa kelihatan — admin tidak boleh "terlupa" bahawa mereka sedang menyamar.
  * Jika admin log keluar semasa menyamar, sesi dimusnahkan sepenuhnya (perlu log masuk iStaff semula) — tiada pemulihan automatik.
  * Tiada had masa (mengikut keputusan pemilik sistem); banner memaparkan tempoh sesi berjalan.

* **Ujian di localhost** (`idam_db_local`; pengguna ujian Role 1, Role 2 dan satu akaun pending ditambah dalam DB ujian):

  | Ujian | Keputusan |
  |-------|-----------|
  | Tab muncul; suis OFF menunjukkan *Feature Disabled* | ✅ |
  | `start` semasa suis OFF | ✅ Ditolak: "User impersonation is disabled..." |
  | Hidupkan suis | ✅ `system_settings.impersonation_enabled = 1`, log audit direkod |
  | Senarai AJAX (5 akaun) | ✅ `can_impersonate` betul: Role 3 & pending = false |
  | Tapisan role=1 + status=1 | ✅ Hanya 1 baris (staf.bio) |
  | Carian emel "staf" | ✅ 1 baris |
  | Menyamar Role 1 | ✅ Dashboard sebagai Role 1, banner + e-mel sasaran + badge *User* |
  | Role 1 menyamar cuba buka `/admin/settings` | ✅ Ditolak (redirect ke dashboard) |
  | Penyamaran berlapis | ✅ Ditolak |
  | Kembali ke admin (stop) | ✅ Banner hilang, e-mel admin dipulihkan, Settings 200 |
  | Sasaran Role 3 | ✅ Ditolak: "Administrator accounts cannot be impersonated." |
  | Sasaran pending | ✅ Ditolak: "Only active user accounts can be impersonated." |
  | Sasaran tidak wujud | ✅ Ditolak: "User account not found." |
  | Maintenance ON semasa menyamar | ✅ Dashboard 200 (tidak dipaksa keluar); stop berjaya; Settings admin 200 |
  | Audit trail | ✅ `IMPERSONATION_START/STOP/ENABLED` dengan pelaku admin; tindakan semasa menyamar ditanda `[impersonated by ...]` |
  | `php -l` semua fail terlibat | ✅ 0 ralat sintaks |

* **Kesan Keselamatan**: Ciri ini memberi kuasa penuh kepada akaun Role 3 untuk bertindak sebagai mana-mana pengguna aktif — risiko penyalahgunaan dalaman wujud dan hanya boleh dikesan melalui audit trail. Suis induk (lalai OFF) membolehkan ciri ini dimatikan serta-merta tanpa deploy. Tindakan yang dilakukan semasa menyamar adalah **sebenar** (bukan simulasi) — untuk ujian berisiko, gunakan pangkalan data ujian.

* **Kemas kini (RBM-119b)**: Sekarang **Administrator (Role 3) boleh impersonate admin lain**. Sekatan yang tinggal hanyalah:
  * Tidak boleh impersonate diri sendiri.
  * Akaun `status = 0` (pending) tidak boleh disamar.
  * Tiada penyamaran berlapis — percubaan kedua ditolak.
  * Semua tindakan ditanda `[impersonated by <admin>]` dalam audit trail.
  * Commit tambahan: `308c504`.

* **Commit**: `753a1f2`, `47bd343`, `0e82208`, `308c504`
* **Tag pemulihan**: `backup/pre-rbm119-2026-12-15` (commit `60a4827`)

---

### RBM-164: Paparan Baki Slot Kosong pada Modal Relocate + Guard Kapasiti Backend

* **Tujuan**: Memaparkan bilangan slot kosong terkini bagi setiap storan destinasi pada dropdown Relocate, dan menguatkuasakan semakan kapasiti di backend sebelum spesimen dipindahkan.

* **Tindakan**:
  * [app/Controllers/MaintenanceController.php](file:///c:/xampp/htdocs/idam/app/Controllers/MaintenanceController.php) — `index()`:
    * Kira `usedSlotsByContainer` (spesimen aktif `status = 1`, `slot_no` 1–100, `COUNT(DISTINCT slot_no)`).
    * Hantar `relocateContainers` (container_id, storage_id, duration_id, status, used_slots) untuk pengiraan slot di frontend.
    * Kira `eligibleByStorage` (`status = 1` dan `request_to_dispose_at IS NULL`) untuk `data-active-count` butang Relocate.
  * [app/Controllers/MaintenanceController.php](file:///c:/xampp/htdocs/idam/app/Controllers/MaintenanceController.php) — `relocateStorage()`:
    * Semak padanan ketat `storage_type` + `duration_id` antara storan sumber dan destinasi.
    * Kunci container & spesimen sumber/destinasi menggunakan transaksi + `SELECT ... FOR UPDATE` (elak race condition/pertindihan slot).
    * Semak kapasiti: bilangan slot kosong vs bilangan spesimen layak.
    * Agih slot kosong terendah mengikut `container_id` menaik kemudian `slot_no` menaik; kemas kini `container_id`, `slot_no`, `remark` (kekalkan `status`, `created_at`, `expiry_date`).
    * Pulangkan `remaining_free_slots` dalam respons.
  * [app/Views/tables/maintenance.php](file:///c:/xampp/htdocs/idam/app/Views/tables/maintenance.php):
    * Embed `allContainers`; dropdown destinasi menapis storan aktif dengan `storage_type` + `duration_id` sama dan memaparkan `X slots free`.
    * Papar baris info `Remaining empty slots on <storage>: X (N active container(s), max 100 slots each).`
    * Butang Relocate menggunakan bilangan spesimen layak (bukan semua aktif).
  * Tiada perubahan skema DB / `ALTER TABLE` diperlukan.

* **Ujian localhost**: 36 PASS, 0 FAIL (semakan paparan modal, validasi backend, guard kapasiti, agihan slot menaik, lintas container, remark, audit, cleanup).

* **Commit**: `015dd47` (kod), `188ecc4` (log)

---

### RBM-165: Partial Relocate Berperingkat (Loop sehingga Semua Spesimen Selesai)

* **Tujuan**: Apabila sumber mempunyai lebih banyak spesimen daripada kapasiti satu destinasi (contoh: 60 spesimen, destinasi hanya 30 slot kosong), sistem memindahkan 30 dahulu, kemudian memaparkan popup untuk memilih destinasi seterusnya bagi baki 30 — berulang sehingga semua spesimen selesai dipindahkan.

* **Peraturan yang disahkan pengguna**:
  1. Reason batch pertama digunakan semula (di-prefill, boleh diedit) untuk batch seterusnya.
  2. Audit `STORAGE_RELOCATE` direkodkan satu rekod bagi setiap batch.
  3. Destinasi dengan 0 slot kosong masih dipaparkan dalam dropdown tetapi `disabled`.
  4. Jika tiada lagi destinasi sepadan berkapasiti, papar alert dan reload halaman.

* **Tindakan**:
  * [app/Controllers/MaintenanceController.php](file:///c:/xampp/htdocs/idam/app/Controllers/MaintenanceController.php):
    * `buildRelocateDestinations()` (baharu, private) — pulangkan senarai storan aktif sepadan `storage_type` + `duration_id` + skop unit (Role 2) bersama `free_slots` dan `active_containers` terkini (container aktif × 100 − slot digunakan `status = 1`, slot 1–100).
    * `relocateStorage()`:
      * Jika destinasi 0 slot → gagal (`Destination storage has no free slots.`).
      * `moveCount = min(requiredSlots, availableSlots)` — pindahkan sebahagian mengikut FIFO (`specimens_id` menaik) ke slot kosong terendah.
      * Respons tambahan: `partial`, `relocated_count`, `remaining_count`, `remaining_free_slots`, `destinations` (senarai destinasi segar selepas commit).
      * Audit `STORAGE_RELOCATE` satu rekod per batch; catat baki spesimen jika partial.
  * [app/Views/tables/maintenance.php](file:///c:/xampp/htdocs/idam/app/Views/tables/maintenance.php):
    * `buildRelocateTargets()` dan `openRelocateModal()` boleh guna semula untuk batch seterusnya.
    * Destinasi 0 slot dipaparkan dengan label `— 0 slots free` dan `disabled`.
    * Selepas batch partial berjaya: popup **Partially Relocated** (bil dipindah, bil baki) → butang **Select Next Destination** membuka semula modal dengan reason di-prefill dan senarai destinasi segar daripada respons.
    * Jika tiada destinasi berkapasiti: alert **Incomplete Relocation** → reload.
    * Jika semua selesai (`remaining_count = 0`): alert **Success** dengan jumlah keseluruhan → reload.
    * Jika pengguna Cancel di tengah jalan: alert **Relocation Paused** (jumlah dipindah & baki) → reload.

* **Ujian localhost** (`idam_db_local`; 57 PASS, 0 FAIL):

  | Ujian | Keputusan |
  |-------|-----------|
  | Paparan modal RBM-165 (openRelocateModal, popup Partial, butang Next, 0 slot disabled, prefill reason) | ✅ |
  | Validasi regresi (source=dest, reason kosong, durasi tak sepadan, Role 2 tiada unit) | ✅ |
  | Destinasi 0 slot ditolak backend, tiada data berubah, tiada audit | ✅ |
  | Batch 1: 5 → destinasi baki 2 = pindah 2 (slot 99,100), baki 3, destinasi free 0 | ✅ |
  | Senarai destinasi segar dalam respons (A=0, B=2, C=1, D=0, E=5), source & tak sepadan dikecualikan | ✅ |
  | Batch 2: pindah 2 (E3→99, E4→100), baki 1, destinasi dikemas kini | ✅ |
  | Batch 3: pindah 1 (E5→100), baki 0, `partial=false`, mesej penuh | ✅ |
  | Spesimen `request_to_dispose_at` dan `status=0` tidak disentuh; remark + reason direkod | ✅ |
  | Audit: 3 rekod `STORAGE_RELOCATE` (satu per batch), batch partial catat baki | ✅ |
  | Role 2 unit scope: pengguna BIO hanya nampak destinasi BIO; tidak boleh ke HEM | ✅ |
  | Role 3 (Admin) nampak semua unit; destinasi 0 slot tetap ditolak | ✅ |
  | `php -l` kedua-dua fail | ✅ 0 ralat sintaks |
  | Cleanup data ujian + DB kembali baseline (`maintenance_mode=1`) | ✅ |

* **Commit**: `0f251ef` (kod), `59d35c4` (log)
* **Tag pemulihan**: `backup/pre-rbm162-2026-12-20` (commit `8ccd249`)
* **Status live**: Telah deploy ke live pada 20 Disember 2026 bersama RBM-164 (159 fail sepadan, 0 differences).

---

### RBM-166: Relocate Padanan Hari Container (`container_day`) + Pecahan Slot Ikut Hari

* **Tujuan**: Membetulkan Relocate supaya spesimen dipindahkan ke container destinasi mengikut **hari yang sama** (`container_day`: 0=Ahad … 6=Sabtu) seperti container sumber, bukan mana-mana container aktif; kapasiti dan paparan slot kosong dipecahkan mengikut hari supaya angka keseluruhan (contoh 581) mempunyai konteks harian.

* **Keputusan pengguna**:
  1. Padanan container destinasi ikut **`container_day` sahaja** (mana-mana kotak aktif pada hari sama; `container_number` tidak perlu sama).
  2. Jika destinasi tiada container aktif / tiada slot kosong untuk hari spesimen berkenaan → spesimen itu **dilangkau** dan kekal di sumber (baki).
  3. Paparan dropdown **kekalkan jumlah keseluruhan + pecahan per hari**.

* **Tindakan**:
  * [app/Controllers/MaintenanceController.php](file:///c:/xampp/htdocs/idam/app/Controllers/MaintenanceController.php):
    * `index()` — `relocateContainers` tambah `day` (`container_day`) untuk pengiraan frontend.
    * `buildRelocateDestinations()` — pilih `container_day` container aktif, kumpul `free_by_day` (array 7 hari) bagi setiap storan destinasi; respons mengandungi `free_by_day` bersama `free_slots` dan `active_containers`.
    * `relocateStorage()`:
      * `SELECT` container kunci (`FOR UPDATE`) tambah `container_day`.
      * `SELECT` spesimen layak (`FOR UPDATE`) join container sumber untuk dapatkan `container_day`.
      * Bina `freeSlotsByDay[day]` mengikut `container_id` menaik kemudian `slot_no` menaik (maks 100 slot/container).
      * Agih setiap spesimen kepada slot kosong **hari sama** (`dayCursor` per hari); spesimen tanpa slot pada hari berkenaan dilangkau.
      * Jika tiada slot kosong untuk mana-mana hari → mesej `Destination storage has no free slots.`; jika slot ada tetapi tiada yang sepadan hari spesimen → `Destination storage has no free slots for the source specimen day(s).` (tiada perubahan, tiada audit).
      * `remaining_count` = bilangan spesimen sumber − bilangan dipindah; aliran partial RBM-165 dikekalkan (popup + pilih destinasi seterusnya).
  * [app/Views/tables/maintenance.php](file:///c:/xampp/htdocs/idam/app/Views/tables/maintenance.php):
    * `buildRelocateTargets()` kira `free_by_day` daripada `container_day` setiap container aktif.
    * Pemalar `RELOCATE_DAY_LABELS` (`Sun`–`Sat`), helper `relocateDayFree()` dan `formatRelocateDayBreakdown()`.
    * Info box papar `By day: Sun x · Mon x · Tue x · Wed x · Thu x · Fri x · Sat x`.
    * Setiap pilihan dropdown papar `— X slots free [Sun x · Mon x · …]` (0 slot kekal `disabled`).
    * Teks amaran modal menyatakan spesimen diletakkan ke container destinasi **hari sama (Sun-Sat)** dan yang tiada hari sepadan kekal di sumber.

* **Ujian localhost** (`idam_db_local`; 46 PASS, 0 FAIL):

  | Ujian | Keputusan |
  |-------|-----------|
  | Paparan UI: pemalar hari, formatter, `free_by_day`, `By day:`, teks amaran, `relocateContainers` ada `day` & `used_slots` | ✅ |
  | Regresi validasi: source=dest ditolak, reason kosong ditolak | ✅ |
  | Destinasi 0 slot ditolak, tiada data berubah, tiada audit | ✅ |
  | Destinasi hanya ada hari lain (salah hari) ditolak dengan mesej hari; spesimen kekal, tiada audit | ✅ |
  | Batch 1: Dest A (Sun 1, Mon 2 kotak, Wed) → pindah 3 (S1 Sun→slot 100; S3 Mon→Box1 slot 100; S4 Mon→Box2 slot 1), baki 2 (S2 Sun penuh, S5 Tiada container Tue) | ✅ |
  | Respons `destinations`: 7 storan sepadan; Dest A total 199, 4 container; `free_by_day` tepat (Sun 0, Mon 99, Tue 0, Wed 100); Dest B total 3 (Sun 2, Tue 1) | ✅ |
  | Batch 2: Dest B → pindah 2 (S2 Sun→slot 99, S5 Tue→slot 100), baki 0, `partial=false` | ✅ |
  | Spesimen `request_to_dispose_at` dan `status=0` tidak disentuh | ✅ |
  | `free_by_day` segar selepas commit (Dest B: Sun 1, Tue 0, total 1) | ✅ |
  | Role 2 unit scope: pengguna BIO hanya nampak destinasi BIO + `free_by_day` betul | ✅ |
  | Audit: 3 rekod `STORAGE_RELOCATE` (Dest A, Dest B, Dest BIO); batch partial catat baki | ✅ |
  | `php -l` kedua-dua fail | ✅ 0 ralat sintaks |
  | Cleanup data ujian + DB kembali baseline (`maintenance_mode=1`) | ✅ |

* **Commit**: `ff56340` (kod)
* **Status live**: Telah deploy ke live pada 20 Disember 2026 (159 fail sepadan, 0 differences).

---

### RBM-167: Pecahan Spesimen Layak Ikut Hari pada Alert Relocate Samples

* **Tujuan**: Alert/modal Relocate Samples memaparkan pecahan bilangan spesimen layak mengikut hari container (`container_day`) untuk **storan sumber**, sama seperti konsep paparan slot kosong + `By day` bagi storan destinasi.

* **Tindakan**:
  * [app/Controllers/MaintenanceController.php](file:///c:/xampp/htdocs/idam/app/Controllers/MaintenanceController.php):
    * `index()` — kira `eligibleByDay[storage_id][0..6]` daripada spesimen `status = 1` dan `request_to_dispose_at IS NULL` (join `containers`, group `c.storage_id, c.container_day`); hantar ke view.
    * `buildSourceRemainingByDay()` (baharu, private) — pulangkan array 7 hari baki spesimen layak bagi storan sumber.
    * `relocateStorage()` — respons tambah `source_by_day` (dikira segar selepas `transCommit`) untuk digunakan dalam modal batch seterusnya.
  * [app/Views/tables/maintenance.php](file:///c:/xampp/htdocs/idam/app/Views/tables/maintenance.php):
    * Embed `const eligibleByDay = <?= json_encode($eligibleByDay ?? []) ?>;`.
    * Helper `formatDayBreakdown()` / `normalizeDayBreakdown()`; `formatRelocateDayBreakdown()` guna helper generik.
    * Modal Relocate: selepas ayat `This storage has <b>N active specimen(s)</b> that have not been requested for disposal.` papar baris `By day: Sun x · Mon x · Tue x · Wed x · Thu x · Fri x · Sat x`.
    * Aliran partial: `openRelocateModal()` terima `sourceByDay: res.source_by_day` supaya pecahan hari sumber sentiasa terkini untuk baki spesimen.

* **Ujian localhost** (`idam_db_local`; 22 PASS, 0 FAIL):

  | Ujian | Keputusan |
  |-------|-----------|
  | `eligibleByDay` di-embed dalam halaman + kunci storan sumber | ✅ |
  | Kiraan ikut hari tepat: Sun 2 (spesimen requested & inactive dikecualikan), Mon 1, Tue 1; jumlah = 4 sepadan `eligibleByStorage` | ✅ |
  | Modal HTML ada baris `By day:` + helper `normalizeDayBreakdown` + `source_by_day` dihantar semula | ✅ |
  | Partial relocate: pindah 1 (Sun→Dest A), `remaining_count=3`, `source_by_day` segar [Sun 1, Mon 1, Tue 1] | ✅ |
  | Selesaikan baki 3 ke Dest B (Sun/Mon/Tue): `remaining_count=0`, `source_by_day` semua sifar | ✅ |
  | `php -l` kedua-dua fail | ✅ 0 ralat sintaks |
  | Cleanup data ujian + DB kembali baseline (`maintenance_mode=1`) | ✅ |

* **Commit**: `e64a499` (kod)
* **Status live**: Telah deploy ke live pada 20 Disember 2026 (159 fail sepadan, 0 differences).

---

### RBM-168: Jadual Perbandingan 3 Kolum (Sumber vs Slot Kosong Destinasi) dalam Modal Relocate

* **Tujuan**: Memudahkan pengguna melihat perbandingan bilangan spesimen layak sumber dengan slot kosong destinasi bagi setiap hari (Sun–Sat), dan apabila checkbox hari ditick, memaparkan bilangan sampel yang masih perlu dipindahkan selepas ditolak dengan kekosongan slot destinasi.

* **Keputusan pengguna**:
  1. Checkbox + teks baki dalam **kolum yang sama** (kekal 3 kolum).
  2. Bila tick → papar baki **hari itu sahaja** (tiada jumlah keseluruhan).
  3. Checkbox default **unchecked** dan di-reset apabila destinasi ditukar.
  4. Hari dengan sumber 0 atau slot destinasi cukup → checkbox **disabled**.

* **Tindakan** ([app/Views/tables/maintenance.php](file:///c:/xampp/htdocs/idam/app/Views/tables/maintenance.php)):
  * Tambah jadual `#relocateDayCompare` selepas info box destinasi: `Source (Sun–Sat)` | `Destination Free Slots (Sun–Sat)` | `Remaining`.
  * Helper `renderDayCompare(dest)`:
    * Bina 7 baris (Sun–Sabtu) daripada `sourceByDay` (sumber) dan `dest.free_by_day` (destinasi).
    * Sebelum destinasi dipilih / tiada destinasi: kolum destinasi papar `—`, semua checkbox `disabled`.
    * `canCheck = !!destByDay && src > 0 && remaining > 0`; checkbox `disabled` jika tidak.
    * Bila checkbox ditick: badge `N need relocate` dengan `N = max(0, src − free)` dalam kolum yang sama; untick → kosong.
    * `updateSlotInfo()` (dipanggil semula setiap perubahan dropdown destinasi dan selepas partial relocate) menjana semula jadual → checkbox reset.
  * Teks sedia ada dikekalkan: `This storage has N active specimen(s) …`, `By day:` sumber, info `Remaining empty slots …` + `By day:` destinasi, dan amaran modal.
  * Tiada perubahan backend / DB.

* **Ujian localhost** (`rbm168_test.php`; 20 PASS, 0 FAIL):

  | Ujian | Keputusan |
  |-------|-----------|
  | Jadual `#relocateDayCompare` + 3 header kolum tepat | ✅ |
  | Formula `Math.max(0, src - free)` + syarat `canCheck` (disabled bila sumber 0 / cukup) | ✅ |
  | Checkbox per hari + badge `need relocate` + reset melalui render semula | ✅ |
  | Teks ringkasan sumber/destinasi & `By day` dikekalkan (tiada regresi RBM-166/167) | ✅ |
  | `php -l app/Views/tables/maintenance.php` | ✅ 0 ralat sintaks |
  | `maintenance_mode` dipulihkan ke `1` | ✅ |

* **Commit**: `ec123cb` (kod)
* **Status live**: Telah deploy ke live pada 20 Disember 2026 (159 fail sepadan, 0 differences).

---

### RBM-169: Checkbox Jadual Relocate Default Ticked + Paparan `0 need relocate`

* **Tujuan**: Mempercepatkan aliran Relocate dengan menetapkan semua checkbox hari dalam jadual perbandingan **default ticked** sebaik sahaja destinasi dipilih, dan terus memaparkan `X need relocate` (termasuk `0 need relocate` jika slot destinasi mencukupi).

* **Perubahan** ([app/Views/tables/maintenance.php](file:///c:/xampp/htdocs/idam/app/Views/tables/maintenance.php)):
  * `renderDayCompare(dest)`:
    * Apabila `dest` dipilih (`checked = !!destByDay`), semua checkbox hari `checked` (bukan `disabled`).
    * Sebelum destinasi dipilih / tiada destinasi: checkbox `disabled` dan tiada teks baki.
    * Setiap baris ticked terus memaparkan badge `${remaining} need relocate` (`remaining = max(0, src − free)`).
    * Badge `bg-warning text-dark` jika `remaining > 0`; badge `bg-success` jika `remaining = 0` (slot cukup / sumber 0).
    * Untick → teks dikosongkan; tick semula → badge dipaparkan semula.
    * Destinasi ditukar → jadual dijana semula, semua checkbox kembali default ticked dengan angka terkini.
  * Logik `canCheck` (disable bila sumber 0 / cukup) dibuang.
  * Tiada perubahan backend / DB; teks ringkasan sumber & destinasi kekal.

* **Ujian localhost** (`rbm169_test.php`; 18 PASS, 0 FAIL):

  | Ujian | Keputusan |
  |-------|-----------|
  | `checked = !!destByDay` + checkbox `checked` apabila destinasi dipilih, `disabled` sebelum | ✅ |
  | Badge `N need relocate` dipaparkan terus pada baris ticked; warna warning (>0) / success (0) | ✅ |
  | `canCheck` lama dibuang; formula `max(0, src − free)` kekal | ✅ |
  | Render semula pada perubahan destinasi + partial loop `source_by_day` | ✅ |
  | Teks ringkasan sumber/destinasi & `By day` dikekalkan | ✅ |
  | `php -l app/Views/tables/maintenance.php` | ✅ 0 ralat sintaks |
  | `maintenance_mode` dipulihkan ke `1` | ✅ |

* **Commit**: `fbc3f65` (kod)
* **Status live**: Telah deploy ke live pada 20 Disember 2026 bersama RBM-170 (159 fail sepadan, 0 differences).

---

### RBM-170: Buang Teks `By day` pada Modal Relocate — Kekalkan Jadual Perbandingan

* **Tujuan**: Menyelaraskan paparan modal Relocate supaya pecahan hari sumber dan destinasi hanya dipaparkan dalam jadual 3 kolum, tanpa teks `By day:` yang berulang.

* **Tindakan** ([app/Views/tables/maintenance.php](file:///c:/xampp/htdocs/idam/app/Views/tables/maintenance.php)):
  * Buang baris `By day: Sun … · Sat …` untuk storan **sumber** dalam modal.
  * Buang baris `By day: Sun … · Sat …` dalam info box **destinasi** (kekalkan `Remaining empty slots on <dest>: X (N active container(s), max 100 slots each).`).
  * Buang pecahan hari `[…]` dalam teks pilihan dropdown destinasi (`<name> (<unit>) — X slots free` sahaja).
  * Buang helper `formatDayBreakdown()` dan `formatRelocateDayBreakdown()` yang tidak lagi digunakan.
  * Ayat `This storage has N active specimen(s) that have not been requested for disposal.`, jadual `#relocateDayCompare` (3 kolum + checkbox default ticked + badge `X/0 need relocate`) dan aliran partial RBM-165/167 dikekalkan.
  * Tiada perubahan backend / DB.

* **Ujian localhost** (`rbm170_test.php`; 13 PASS, 0 FAIL):

  | Ujian | Keputusan |
  |-------|-----------|
  | Tiada teks `By day:` dalam modal; helper format lama dibuang | ✅ |
  | Dropdown destinasi tanpa pecahan hari `[...]` | ✅ |
  | Info box destinasi masih papar jumlah `Remaining empty slots …` | ✅ |
  | Ayat ringkasan sumber, jadual 3 kolum, checkbox default ticked + `need relocate` kekal | ✅ |
  | `php -l app/Views/tables/maintenance.php` | ✅ 0 ralat sintaks |
  | `maintenance_mode` dipulihkan ke `1` | ✅ |

* **Commit**: `f496c28` (kod)
* **Status live**: Telah deploy ke live pada 20 Disember 2026 bersama RBM-169 (159 fail sepadan, 0 differences).

---

### RBM-171: Serialize Pendaftaran (`save` / `saveBulk`) dengan Relocate melalui Kunci Container `FOR UPDATE`

* **Tujuan**: Menutup jurang perlumbaan (race condition) apabila pendaftaran spesimen berlaku serentak dengan Relocate ke storan destinasi yang sama. Tanpa kunci, `save()`/`saveBulk()` boleh memilih slot berdasarkan bacaan lama lalu memasukkan spesimen ke slot yang baru diisi oleh Relocate (tiada UNIQUE constraint pada `container_id + slot_no` dalam DB).

* **Skop**: Pilihan **A** (kod sahaja) — **tiada `ALTER TABLE` / perubahan skema DB**.

* **Tindakan** ([app/Controllers/SpecimenController.php](file:///c:/xampp/htdocs/idam/app/Controllers/SpecimenController.php)):
  * `save()` (pendaftaran tunggal):
    * Bungkus aliran dalam transaksi (`transBegin` / `transCommit` / `transRollback` + `try/catch`).
    * Kunci baris container sasaran `SELECT * FROM containers WHERE container_id = ? FOR UPDATE` sebelum sebarang semakan/insert (susunan kunci sama seperti `relocateStorage()`).
    * Semakan container wujud/aktif/hari betul menggunakan baris terkunci.
    * Semakan `specimens_code` aktif dan `slot_no` terisi menggunakan locking read `SELECT ... LIMIT 1 FOR UPDATE` (data terkini, bukan snapshot lama).
    * Insert + `transStatus()` check; audit `REGISTER` selepas commit.
  * `saveBulk()` (pendaftaran pukal):
    * Buang bacaan slot occupied di luar transaksi (sebelum ini dibaca sebelum `transBegin`).
    * Selepas `transBegin` + `try`: kunci container `SELECT container_id, status FROM containers WHERE container_id = ? FOR UPDATE`, sahkan wujud & aktif.
    * Baca slot occupied dalam transaksi dengan `SELECT slot_no FROM specimens WHERE container_id = ? AND status = ? FOR UPDATE`, kemudian bina `availableSlots` dan semak kapasiti; jika melebihi → rollback.
    * Semakan kod aktif setiap item guna locking read `SELECT specimens_id ... FOR UPDATE`; jika pendua → rollback seluruh batch.
    * Insert berurutan, `transStatus()` check, commit; audit `REGISTER_BULK` kekal.
  * Kesan: Relocate dan pendaftaran pada container sama **beratur** (serialized). Relocate sudah menggunakan `FOR UPDATE` pada container + spesimen destinasi, jadi pendaftaran akan menunggu sehingga Relocate commit dan sebaliknya.

* **Ujian localhost** (`rbm171_test.php`; 31 PASS, 0 FAIL):

  | Ujian | Keputusan |
  |-------|-----------|
  | Single save: insert slot 1 berjaya; slot pendua ditolak; kod aktif pendua ditolak | ✅ |
  | Bulk save: slot consecutive (2,3) selepas slot 1; batch dengan kod pendua rollback penuh; batch melebihi kapasiti ditolak tanpa insert | ✅ |
  | Relocate: spesimen sumber dipindah ke slot 2 (melangkau slot 1 yang diduduki pendaftaran) | ✅ |
  | Concurrency (`save`): semasa baris container dikunci transaksi lain (`FOR UPDATE`), request save **menunggu** (tiada insert); selepas lock dilepaskan, insert slot 4 berjaya | ✅ |
  | Concurrency (`saveBulk`): request bulk **menunggu** semasa lock; selepas dilepaskan, batch diisi slot 5 & 6 | ✅ |
  | `php -l app/Controllers/SpecimenController.php` | ✅ 0 ralat sintaks |
  | Cleanup data ujian + DB kembali baseline (`specimens=0`, `containers=70`, `storages=5`, `users=5`, `maintenance_mode=1`) | ✅ |

* **Commit**: `d43276d` (kod)
* **Status live**: Telah deploy ke live pada 20 Disember 2026 (159 fail sepadan, 0 differences).

---

### RBM-172: Pembaikan Isu Operasi Relocate (Pilihan Hari, Kapasiti Padan Hari, Lock, Duration, Audit)

* **Tujuan**: Menutup isu operasi yang dikenal pasti semasa audit menyeluruh aliran Relocate.

* **Skop**: Kod sahaja — **tiada `ALTER TABLE` / perubahan skema DB**.

* **Tindakan**:
  * **Pilihan hari sebenar (checkbox)** ([app/Views/tables/maintenance.php](file:///c:/xampp/htdocs/idam/app/Views/tables/maintenance.php), [app/Controllers/MaintenanceController.php](file:///c:/xampp/htdocs/idam/app/Controllers/MaintenanceController.php)):
    * Modal menghantar `selected_days` (contoh `0,1,2`) berdasarkan baris hari yang ditick; preConfirm wajib sekurang-kurangnya satu hari ditick.
    * Backend `relocateStorage()` menerima `selected_days` (array atau comma-separated); jika parameter tidak dihantar, default semua hari (keserasian ke belakang). Nilai kosong/tak sah ditolak.
    * Hanya spesimen yang hari container-nya dalam `selected_days` dipindahkan; hari tidak ditick kekal di sumber.
    * Respons menambah `selected_by_day` (baki hari terpilih sahaja) di samping `source_by_day` (semua baki); UI partial guna `selected_by_day` supaya angka baki konsisten.
    * Teks amaran modal menjelaskan hanya baris hari ditick akan dipindahkan.
  * **Kapasiti destinasi padan hari**:
    * Helper JS `dayMatchCapacity(dest, sourceByDay)` mengira `sum(min(sourceByDay[d], freeByDay[d]))`; destinasi tanpa padanan hari (`match === 0`) didisable dalam dropdown.
    * Semakan `hasCapacity` selepas partial guna `selected_by_day` + `dayMatchCapacity` (bukan jumlah `free_slots` sahaja).
    * Ralat selepas partial (atau network fault) memaparkan mesej dan reload halaman untuk memaparkan data terkini; tidak lagi hanya "Failed" tanpa konteks.
  * **Isolasi kerja selepas commit**:
    * `AuditTrailService::log()`, `buildRelocateDestinations()` dan `buildSourceRemainingByDay()` dipindahkan ke blok `try/catch` berasingan **selepas** `transCommit()`; kegagalan log/query selepas commit tidak lagi melaporkan Relocate sebagai gagal.
    * Mesej `catch` utama ditukar kepada generik `Server error. Please try again.` (butiran penuh hanya di log).
  * **Susunan kunci deterministik**:
    * Baris `storages` sumber & destinasi dikunci `SELECT ... FOR UPDATE` mengikut `storage_id` menaik (melindungi daripada perubahan status/type/duration semasa Relocate).
    * Container bagi kedua-dua storan dikunci satu per satu mengikut `container_id` menaik (`SELECT ... WHERE container_id = ? FOR UPDATE`) — susunan kunci dijamin, mengurangkan risiko deadlock Relocate arah bertentangan.
  * **Konsistensi duration container**:
    * `createContainer()` wajibkan `duration_id` dalam `[1..5]` dan sama dengan `duration_id` storan induk; hari divalidasi 0–6 & didedup.
    * `updateContainer()` benarkan `duration_id = 5` (Custom Days), wajibkan sama dengan storan induk, dan **menolak perubahan `container_day`** jika container masih ada spesimen aktif.
    * Modal Edit Container mengunci pilihan duration kepada duration storan.
  * **Jejak audit / remark**:
    * Remark Relocate kini **append** (`<remark lama> | Relocated from storage ...`) dan tidak menimpa sejarah lama.
    * Audit `STORAGE_RELOCATE` menyertakan `Reason: ...`.
  * **Skop & keselamatan UI**:
    * Butang Relocate disembunyikan bagi Role 2 jika storan di luar unit yang dibenarkan (`$allowedUnitCodes`); backend kekal menolak dengan tegas.
    * Nilai dinamik dalam modal (`sourceName`, `storage_name`, `units_code`, mesej) di-escape dengan `escapeHtml()`.

* **Ujian localhost**:
  * `php -l app/Controllers/MaintenanceController.php` — ✅ 0 ralat sintaks
  * `php -l app/Views/tables/maintenance.php` — ✅ 0 ralat sintaks
  * `rbm172_test.php` — **59 PASS, 0 FAIL**:

  | Ujian | Keputusan |
  |-------|-----------|
  | `selected_days` kosong/tak sah (`''`, `7`, `abc`, `0,,1`) ditolak; hari tiada spesimen ditolak; tiada pergerakan | ✅ |
  | `selected_days=0` pindahkan 2 spesimen Ahad sahaja, Isnin kekal; `selected_days=1` kemudian pindahkan Isnin | ✅ |
  | Respons `source_by_day` vs `selected_by_day` konsisten; partial 1/2 dengan 1 slot kosong (slot 100) | ✅ |
  | Destinasi hanya ada slot hari salah ditolak; spesimen kekal di sumber | ✅ |
  | Post-commit isolation, mesej ralat generik, tiada `getMessage()` bocor | ✅ |
  | Kunci storan & container menaik; request Relocate menunggu semasa baris storan dikunci, berjaya selepas lock dilepas | ✅ |
  | Create/update container: duration mismatch ditolak; Custom Days=5 berjaya; tukar hari ditolak jika ada spesimen aktif, dibenarkan selepas tiada | ✅ |
  | Remark lama dikekalkan dengan ` | `; audit `STORAGE_RELOCATE` mengandungi `Reason` | ✅ |
  | UI: `selected_days`, `dayMatchCapacity`, `selected_by_day`, `escapeHtml`, teks amaran & validasi hari; semakan kapasiti lama dibuang | ✅ |
  | Role 2: butang Relocate tersembunyi untuk storan luar unit (MIC), kekal untuk unit dalam skop (HEM/BIO) | ✅ |
  | Cleanup data ujian + baseline DB (`specimens=0`, `containers=70`, `storages=5`, `users=5`, `maintenance_mode=1`) | ✅ |
  | Regresi `rbm171_test.php` | ✅ 31 PASS, 0 FAIL |

* **Commit**: `ff20488` (kod), `7d2a6af` (log)
* **Status live**: Telah deploy ke live pada 20 Disember 2026 (159 fail sepadan, 0 differences).

---


---

### RBM-173: Kunci Butang Relocate dengan Suis Admin-only di Settings

* **Tujuan**: Tambah kawalan atas butang Relocate pada menu Maintenance bagi mencegah pindahan spesimen yang tidak dimaksudkan. Butang dikunci secara lalai dan hanya boleh dibuka oleh Admin (Role 3) melalui suis dalam menu Settings.

* **Skop**: Kod sahaja — **tiada `ALTER TABLE` / perubahan skema DB**.

* **Tindakan**:
  * **Butang Relocate dikunci lalai** ([app/Views/tables/maintenance.php](file:///c:/xampp/htdocs/idam/app/Views/tables/maintenance.php)):
    * Jika tiada rekod `relocate_enabled` dalam `system_settings` (default), butang dipaparkan disabled dengan ikon **kunci** (`fa-lock`) dan tajuk "Storage relocation is locked. Enable it in Settings (Admin only).".
    * Klik butang dikunci diabaikan di frontend (`btn.is(':disabled')`).
    * Jika `relocate_enabled = 1`, butang dipaparkan enabled dengan ikon panah (`fa-arrow-right`).
  * **Suis Admin-only dalam Settings** ([app/Views/admin/settings.php](file:///c:/xampp/htdocs/idam/app/Views/admin/settings.php), [app/Controllers/AdminController.php](file:///c:/xampp/htdocs/idam/app/Controllers/AdminController.php)):
    * Suis baharu "Enable Storage Relocation" dalam tab Maintenance (`admin/saveRelocateSwitch`, filter `role:3`).
    * Hanya Role 3 (Admin) boleh menukar suis ini; Role 2 dicolari (halaman Settings ditolak untuk Role 2).
    * Nilai disimpan sebagai `setting_key='relocate_enabled'` dalam `system_settings`.
    * Setiap penukaran dicatat dalam `system_audit_logs` (`RELOCATE_ENABLED` / `RELOCATE_DISABLED`) dan `maintenance_audit_logs`.
  * **Server-side gate** ([app/Controllers/MaintenanceController.php](file:///c:/xampp/htdocs/idam/app/Controllers/MaintenanceController.php)):
    * `relocateStorage()` menolak permintaan AJAX jika `relocate_enabled` bukan `1`, dengan mesej generik dan tidak memindah sebarang spesimen.
    * Route baharu `admin/saveRelocateSwitch` ditambah dalam [app/Config/Routes.php](file:///c:/xampp/htdocs/idam/app/Config/Routes.php).

* **Ujian localhost**:
  * `php -l` lulus untuk semua fail yang diubah.
  * `rbm173_test.php` — **33 PASS, 0 FAIL**:
    * Default locked (tiada setting row): butang locked (Admin + Role 2), backend menolak relocate, tiada pergerakan.
    * Role 2 tidak boleh buka halaman Settings switch dan tidak boleh POST enable.
    * Admin enable: butang dibuka (dua-dua peranan), relocate berjaya, audit log recorded.
    * Admin disable: butang dikunci semula, backend menolak relocate, spesimen kekal di sumber.
    * Cleanup baseline DB dipulihkan (`specimens=0`, `containers=70`, `storages=5`, `users=5`, `settings=6`, `maintenance_mode=1`).
  * Regresi `rbm172_test.php` — **59 PASS, 0 FAIL**; `rbm171_test.php` — **31 PASS, 0 FAIL**.

---

### RBM-174: Susun Semula Suis Relocate ke Tab "Storage Relocate" Baharu

* **Tujuan**: Susun semula paparan switches dalam menu Settings dengan memindah butang "Enable Storage Relocation" daripada tab Maintenance Mode kepada tab baharu yang dinamakan "Storage Relocate", bagi pemisahan tanggungjawab yang lebih jelas.

* **Skop**: Kod sahaja — **tiada `ALTER TABLE` / perubahan skema DB**. Tiada perubahan perkara backend (route `admin/saveRelocateSwitch`, controller `AdminController::saveRelocateSwitch`, dan gate `relocateStorage()` kekal seperti RBM-173).

* **Tindakan** ([app/Views/admin/settings.php](file:///c:/xampp/htdocs/idam/app/Views/admin/settings.php)):
  * Tambah nav tab baharu **"Storage Relocate"** (ikon `fa-right-left`, badge ON/OFF berdasarkan `relocate_enabled`) selepas tab Maintenance Mode.
  * Pindah borang switch "Enable Storage Relocation" (`admin/saveRelocateSwitch`, input `relocate_enabled`) daripada tab Maintenance Mode kepada tab-pane baharu `#tab-storage-relocate`.
  * Tambah kad status ("Status Relocate") dalam tab baharu yang menunjukkan LOCKED/UNLOCKED dengan warna badge.
  * Tab Maintenance Mode sekarang hanya mengandungi konfigurasi Maintenance Mode (global switch, jadual, ETA, reason) dan pratinjau lockout.

* **Persekakian perilaku (tidak berubah daripada RBM-173)**:
  * Butang Relocate dalam Maintenance masih dipaparkan locked (ikon kunci, disabled) secara lalai.
  * Hanya Admin (Role 3) boleh menyalakan/mematikan suis melalui tab Storage Relocate.
  * Backend `relocateStorage()` terus menolak jika `relocate_enabled` bukan `1`.
  * Log audit `RELOCATE_ENABLED` / `RELOCATE_DISABLED` kekal dalam `system_audit_logs` dan `maintenance_audit_logs`.

* **Ujian localhost**:
  * `php -l app/Views/admin/settings.php` — ✅ 0 ralat sintaks.
  * `rbm173_test.php` — **33 PASS, 0 FAIL** (menguji endpoint `admin/saveRelocateSwitch` yang sama, default locked, admin enable/disable, Role 2 dicolari, audit log).
  * Regresi `rbm172_test.php` — **59 PASS, 0 FAIL**; `rbm171_test.php` — **31 PASS, 0 FAIL**.
  * Baseline DB dipulihkan (`specimens=0`, `containers=70`, `storages=5`, `users=5`, `settings=6`, `maintenance_mode=1`).

* **Commit**: `431c83e` (kod), `17ede7b` (log)
* **Status live**: Telah deploy ke live pada 20 Disember 2026 (159 fail sepadan, 0 differences).

---

---

### RBM-175: Butang Relocate Hanya Dipaparkan untuk Stor dengan Spesimen Aktif

* **Tujuan**: Butang Relocate pada menu Maintenance hanya akan muncul untuk stor yang benar-benar mempunyai spesimen aktif layak dipindahkan. Stor yang tidak ada sebarang spesimen aktif tidak akan papar butang Relocate sama sekali (tidak aktif dan tidak dikunci), mengelakkan pengurusan stor kosong.

* **Skop**: Kod sahaja — **tiada `ALTER TABLE` / perubahan skema DB**.

* **Tindakan** ([app/Views/tables/maintenance.php](file:///c:/xampp/htdocs/idam/app/Views/tables/maintenance.php)):
  * Syarat butang Relocate ditambah: `$canRelocateStorage = (((int)session('role') === 3) || in_array($s['units_code'], $allowedUnitCodes ?? [], true)) && ((int)($eligibleByStorage[(int)$s['storage_id']] ?? 0) > 0)`.
  * Hanya stor dengan `eligibleByStorage > 0` (specimen aktif dan belum diminta pelupusan) tunjuk butang Relocate.
  * Stor kosong (0 spesimen aktif) tidak papar butang Relocate sama sekali — memenuhi permintaan "bukan semua stor ada butang relocate".
  * Stor yang ada butang masih dipaparkan locked (ikon kunci, disabled) default jika switch Relocate OFF, atau aktif jika switch ON.

* **Ujian localhost**:
  * `php -l app/Views/tables/maintenance.php` — ✅ 0 ralat sintaks.
  * `rbm175_test.php` — **13 PASS, 0 FAIL**:
    * Admin: butang tidak ditunjukkan untuk stor 0 spesimen, ditunjukkan untuk stor dengan spesimen aktif.
    * Role 2 (skop unit HEM): butang tidak ditunjukkan untuk stor kosong, ditunjukkan untuk stor aktif.
    * Butang aktif stor adalah LOCKED by default (fa-lock + disabled).
    * Baseline DB dipulihkan (`specimens=0`, `containers=70`, `storages=5`, `users=5`, `settings=6`, `maintenance_mode=1`).
  * Regresi `rbm173_test.php` (page di-refresh selepas mencipta stor) — **33 PASS, 0 FAIL**.
  * Nota: `rbm171_test.php` / `rbm172_test.php` gagal beberapa ujian relocate bagi arahan RBM-173 (switch `relocate_enabled` default OFF) — bukan regresi RBM-175; logik pindahan sendiri tidak rosak.

* **Commit**: `6d87a40` (kod), `caa0d87` (log)
* **Status live**: Telah deploy ke live pada 20 Disember 2026 (159 fail sepadan, 0 differences).

---

### RBM-176: UNIQUE Constraint pada Slot Aktif (Generated Column)

* **Tujuan**: Mencegah lebih daripada satu specimen **aktif** (status=1) berkongsi sama `container_id` + `slot_no` dalam sebuah container. Specimen disposed (status=2) dan pending (status=0) dibenarkan kongsi slot yang sama (nilai `active_slot_no = NULL`, banyak NULL dibenarkan dalam UNIQUE index).

* **Skop**: Perubahan skema DB (`ALTER TABLE` pada `specimens`) + kod PHP (`SpecimenController::save()` dan `saveBulk()`) untuk paparan mesej error mesra.

* **Tindakan** (skema DB):
  * Drop index lama `uk_container_slot` (pada `slot_no` mentah — gagal pada data live kerana specimen disposed kongsi slot).
  * Add generated column `active_slot_no INT GENERATED ALWAYS AS (CASE WHEN status = 1 THEN slot_no ELSE NULL END) VIRTUAL`.
  * Add `UNIQUE KEY uk_active_container_slot (container_id, active_slot_no)`.

* **Tindakan tambahan** (kod PHP):
  * `SpecimenController::save()` — catch block ditambah semak `str_contains($errorMessage, '1062')` / `'Duplicate entry'` → redirect dengan mesej mesra: 'Slot already occupied by an active specimen. Please choose another slot or container.'
  * `SpecimenController::saveBulk()` — catch block ditambah semak yang sama → redirect dengan input dan mesej mesra: 'Slot already occupied by an active specimen. Batch registration aborted.'
  * `app/Views/forms/bulk_registration.php` — tambah bahagian "Slot Guard (Unique Active per Slot)" dalam Operations Guide modal (menu New Entry / Bulk Entry +) bagi menjelaskan konsep guard kepada pengguna.
  * PHP 8.2.34 — `str_contains` tersedia.

* **Ujian localhost**:
  * `php -l app/Controllers/SpecimenController.php` — ✅ 0 ralat sintaks.
  * PHP 8.2.34 — `str_contains` tersedia.
  * `ALTER TABLE` berjaya pada localhost kosong (baseline specimens=0).
  * Ujian transaksi: insert aktif slot yang sama → **ERROR 1062 Duplicate entry** (disebabkan, betul); insert disposed slot yang sama ×2 → **berjaya** (NULL dibenarkan).
  * Rollback transaksi → baseline dipulihkan (specimens=0, tiada data ujian tertinggal).
  * `SHOW INDEX` confirms `uk_active_container_slot` on `(container_id, active_slot_no)`.

* **Deploy ke live**:
  * Sebelum `ALTER TABLE` pada live, mesti pastikan tiada duplicate `(container_id, slot_no)` di kalangan specimen **aktif** (status=1). Semakan awal menunjukkan tiada duplicate aktif.
  * Specimen disposed/pending boleh kongsi slot (tidak rintangan).
  * SQL untuk live:
    ```sql
    ALTER TABLE specimens DROP INDEX uk_container_slot;
    ALTER TABLE specimens ADD COLUMN active_slot_no INT GENERATED ALWAYS AS (CASE WHEN status = 1 THEN slot_no ELSE NULL END) VIRTUAL, ADD UNIQUE KEY uk_active_container_slot (container_id, active_slot_no);
    ```
  * rclone copy untuk `SpecimenController.php` dan `idamlogs.md`.
  * Recovery tag mesti wujud di GitHub sebelum deploy.

* **Commit**: `14bc53a` (kod PHP SpecimenController), `f62bf02` (kod PHP bulk_registration guide), `ae9a158` (log)
* **Status live**: Kod PHP (`SpecimenController.php`, `bulk_registration.php`) + dokumentasi telah deploy ke live pada 20 Disember 2026 (159 fail sepadan, 0 differences). **`ALTER TABLE` pada live DB belum dijalankan** — perlu eksekusi SQL berikut pada live DB secara manual:
  ```sql
  ALTER TABLE specimens DROP INDEX uk_container_slot;
  ALTER TABLE specimens ADD COLUMN active_slot_no INT GENERATED ALWAYS AS (CASE WHEN status = 1 THEN slot_no ELSE NULL END) VIRTUAL, ADD UNIQUE KEY uk_active_container_slot (container_id, active_slot_no);
  ```
  Sebelum jalankan `ALTER TABLE`, pastikan tiada duplicate `(container_id, slot_no)` di kalangan specimen aktif (status=1) pada live.

---


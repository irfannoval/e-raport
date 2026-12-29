# Alur Pengisian Rapor Santri (Dari Awal Sampai Akhir)

Panduan praktis langkah demi langkah pengisian rapor di aplikasi **E-Rapor Pesantren**, mulai dari persiapan awal hingga cetak PDF, dilihat wali santri, dan kenaikan kelas.

---

## Ringkasan Visual

```mermaid
flowchart TD
    A["1. Admin: Profil, Tahun Ajaran, Periode Aktif"] --> B["2. Admin: Mapel per Tingkat, Kelas, Akun Ustadz & Pengajar"]
    B --> C["3. Wali Kelas / Admin: Tambah atau Impor Santri"]
    C --> D["4. Pengajar Mapel: Input Nilai Mapel yang Diampu"]
    D --> E["5. Wali Kelas: Lengkapi Nilai, Kehadiran & Catatan"]
    E --> F{"Semua mapel tingkat kelas sudah terisi?"}
    F -->|Belum| E
    F -->|Sudah| G["6. Wali Kelas: Finalisasi Satu Kelas (Status Final & Terkunci)"]
    G --> H["7. Cetak PDF Rapor (Admin / Wali Kelas)"]
    G --> I["8. Wali Santri: Lihat & Unduh Rapor Final"]
    G --> J{"Perlu revisi?"}
    J -->|Ya| K["Admin: Buka Kunci Rapor + Isi Alasan (Tercatat di Log)"]
    K --> E
    J -->|Tidak & Semester 2 Final| L["9. Wali Kelas / Admin: Proses Kenaikan Kelas"]
    L --> M["10. Admin: Terbitkan Syahadah (jika Lulus) & Backup Excel"]
```

---

## Tahap 1 — Persiapan Awal (Admin)

Login di `/admin` menggunakan akun **`admin`**.

1. **Profil Lembaga** → *Pengaturan → Profil & Pengaturan*
   - Isi nama pondok, alamat, nama pimpinan/mudir, dan upload logo (opsional).
   - Atur **Skala Predikat** (nilai minimal 1–10) dan **Bank Kalimat** untuk catatan wali kelas.
2. **Tahun Ajaran & Periode** → *Data Master → Tahun Ajaran*
   - Buat tahun ajaran (mis. `2026/2027`).
   - Klik **Edit** tahun ajaran → di tab **Periode / Semester**, tambahkan **`Semester 1`** dan **`Semester 2`** beserta tanggalnya.
   - Aktifkan **Periode Aktif** pada semester yang sedang berjalan *(hanya 1 periode yang aktif dalam satu waktu)*.
3. **Mata Pelajaran per Tingkat** → *Data Master → Komponen Nilai*
   - Pastikan semua mata pelajaran sudah memiliki nama Indonesia, **nama Arab** (dipakai di PDF rapor), **KKM** (opsional), dan urutan.
   - Pilih **Tingkat** (`1 MDW`, `2 MDW`, `3 MDW`, `1 MDU`, `2 MDU`, `3 MDU`), atau kosongkan jika berlaku untuk semua tingkat.
4. **Akun Ustadz & Wali Santri** → *Data Master → Ustadz & Akun* dan *Wali Santri*
   - Tambahkan data ustadz beserta **username**, **password**, dan **Peran / Jabatan**:
     - `Pengajar Mapel` → hanya mengisi nilai mapel yang diampu.
     - `Wali Kelas` → mengelola santri, rapor penuh, finalisasi, kenaikan kelas, dan cetak PDF kelasnya.
     - `Wali Kelas & Pengajar` → merangkap keduanya.
   - Tambahkan akun wali santri agar orang tua dapat melihat rapor final anaknya.
5. **Kelas & Penugasan** → *Data Master → Kelas*
   - Buat kelas (pilih **Tahun Ajaran**, **Nama Kelas**, dan **Tingkat** dari dropdown `1 MDW` – `3 MDU`).
   - Pilih **Wali Kelas (Ustadz)** pada kelas tersebut.
   - Di tab **Pengajar Mata Pelajaran** (atau dari *Ustadz & Akun → Edit → Mata Pelajaran yang Diampu*), tugaskan setiap mata pelajaran ke ustadz pengajarnya.

---

## Tahap 2 — Memasukkan Daftar Santri (Wali Kelas atau Admin)

- **Via Wali Kelas:** login di `/ustadz` → menu **Daftar Santri Kelas** → pilih kelasnya.
- **Via Admin:** login di `/admin` → menu **Data Master → Santri** (atau *Kelas → Edit → Anggota Kelas*).

Cara menambahkan santri:
1. **Manual (satu per satu):** isi `No. Induk`, `Nama Lengkap`, `Jenis Kelamin` (`L`/`P`), dan `Tanggal Lahir` (opsional).
2. **Impor Excel / CSV:**
   - Klik **Unduh Template Excel** (`template-impor-santri.xlsx`).
   - Isi kolom: `no_induk`, `nama`, `jenis_kelamin` (`L`/`P`), `tanggal_lahir` (`YYYY-MM-DD`, opsional).
   - Unggah file `.xlsx` atau `.csv` → klik **Impor**.
   - Santri yang sudah terdaftar di kelas lain pada tahun ajaran yang sama **tidak akan ditimpa atau ditarik**.

---

## Tahap 3 — Pengisian Nilai per Mata Pelajaran (Pengajar Mapel)

1. Login di `/ustadz` menggunakan akun pengajar.
2. Buka menu **Input Nilai Mapel**.
3. Pilih **Kelas & Mata Pelajaran yang Diampu** serta **Periode / Semester**.
4. Isi untuk setiap santri:
   - Mapel angka: **Nilai Harian** (`1–10`) dan **Nilai Ujian** (`1–10`). *(Nilai di bawah KKM otomatis ditandai merah.)*
   - Mapel non-angka: pilih **Lulus/Belum** atau **SB/B/C/PB**.
5. Klik **Simpan Nilai Mapel**. Nilai langsung masuk ke rapor berstatus **`Draf`**.

> Baris santri yang rapornya sudah **`Final`** otomatis terkunci dan dilewati saat menyimpan.

---

## Tahap 4 — Melengkapi Rapor & Finalisasi (Wali Kelas)

1. Login di `/ustadz` menggunakan akun wali kelas.
2. Buka menu **Rapor & Finalisasi (Wali Kelas)**.
3. Pilih **Kelas**, **Periode / Semester**, dan **Santri**.
4. Periksa & lengkapi:
   - Seluruh nilai mata pelajaran (nilai dari pengajar mapel otomatis sudah muncul di sini).
   - **Ketidakhadiran**: `Sakit`, `Izin`, `Alpa / Tanpa Izin` (angka ≥ 0).
   - **Catatan Wali Kelas** (bisa ketik manual atau klik chip **Bank Kalimat**).
5. Klik **Simpan Nilai & Catatan**. Perhatikan indikator **Kelengkapan** (mis. `20/20 (100%)`).
6. Ulangi untuk seluruh santri di kelas tersebut.
7. Setelah **semua santri & semua mapel tingkat kelas terisi**, klik **Finalisasi Satu Kelas**:
   - Jika masih ada nilai kosong, finalisasi **dibatalkan** dan sistem menampilkan santri serta jumlah mapel yang masih kosong.
   - Jika sudah lengkap, status seluruh rapor kelas berubah menjadi **`FINAL (Terkunci)`** — tidak bisa diubah lagi oleh pengajar maupun wali kelas.

---

## Tahap 5 — Cetak PDF Rapor & Akses Wali Santri

- **Admin / Wali Kelas:** klik **Cetak PDF Santri** (1 santri) atau **Cetak PDF Satu Kelas** (seluruh santri dalam 1 PDF multi-halaman).
  - Format: **A4 Portrait Bahasa Arab (RTL)** memuat **Semester 1 & Semester 2** (`يومية` & `امتحانية`), jumlah, rata-rata, peringkat, ketidakhadiran, catatan (`العظة`), keputusan kenaikan (`ينتقل إلى / القسم / يثبت في`), dan tanda tangan per semester (`الأستاذ`, `الولى`, `المدير`).
  - Jika rapor belum final, PDF diberi watermark **`مسودة / DRAF`**.
- **Wali Santri:** login di `/wali` → menu **Rapor Anak** → klik **Lihat / Unduh PDF**.
  - Hanya semester yang sudah berstatus **`Final`** yang ditampilkan.

---

## Tahap 6 — Jika Ada Revisi Setelah Final (Admin)

1. Login di `/admin` → menu **Akademik → Rapor & Buka Kunci**.
2. Cari rapor santri yang ingin direvisi → klik **Buka Kunci**.
3. Isi **Alasan Buka Kunci** (wajib — tersimpan di tabel `log_buka_kunci`).
4. Status rapor kembali ke **`Draf`**.
5. Pengajar / Wali Kelas memperbaiki nilai, lalu Wali Kelas melakukan **Finalisasi Satu Kelas** kembali.

---

## Tahap 7 — Kenaikan Kelas, Kelulusan & Backup (Akhir Tahun)

1. Pastikan **rapor Semester 2 sudah `Final`** untuk santri yang akan diproses.
2. Buka menu **Kenaikan Kelas** (tersedia di `/ustadz` untuk Wali Kelas, atau `/admin` untuk Admin).
3. Pilih **Kelas Asal** dan **Kelas Tujuan** (tahun ajaran berikutnya).
4. Tentukan keputusan tiap santri: **`Naik Kelas`** *(wajib pilih kelas tujuan)*, **`Tinggal Kelas`**, **`Lulus`**, atau **`Keluar`**.
5. Klik **Simpan & Finalisasi Kenaikan Kelas**.
   - Keputusan dan kelas tujuan otomatis tercetak di bagian `ينتقل إلى / القسم / يثبت في` pada PDF rapor.
6. Bagi santri berstatus **`Lulus`**, Admin dapat menerbitkan **Syahadah** (PDF Arab RTL) di menu **Akademik → Kelulusan & Syahadah**.
7. Terakhir, Admin disarankan mengunduh **Cadangan Excel (`.xlsx`)** di menu **Pengaturan → Cadangkan & Pulihkan** sebagai arsip akhir tahun.

# Perbandingan Dokumen dan Desa Memory

Dua fitur Knowledge Desa yang melengkapi target proposal Anggota 1. Keduanya memakai
korpus dokumen dan hak akses yang sama dengan DESA AI, dan **tidak memakai LLM generatif**
sehingga hasilnya deterministik dan dapat diperiksa ulang.

## 1. Perbandingan dokumen
- Halaman: `GET /staff/knowledge/bandingkan?a={id}&b={id}` (route `staff.knowledge.compare`), izin `document.view`.
- Layanan: `App\Services\DocumentComparisonService`.
- Langkah: kalimat tiap dokumen diambil dari chunk hasil ingestion (chunk metadata dilewati, kalimat
  ganda akibat overlap dihapus) -> tiap kalimat dicocokkan dengan kalimat paling mirip di dokumen lain
  memakai kemiripan Jaccard atas himpunan token (stopword dibuang, kata di-stem).
- Klasifikasi kalimat dokumen A: **identik** (skor >= 0,85), **berubah** (0,4 s.d. < 0,85; angka yang
  berbeda dilaporkan), **hanya di A** (< 0,4). Kalimat B tanpa pasangan di A = **hanya di B**.
- Keluaran: kemiripan isi (rata-rata skor terbaik dua arah), jumlah tiap kelas, tabel kalimat berubah,
  daftar kalimat unik, istilah bersama dan istilah khas.
- Batas: 400 kalimat per dokumen, 30 baris per bagian tampilan.
- Keamanan: tiap dokumen diperiksa `canBeAccessedBy()`; dokumen level `kades` tidak muncul di daftar
  pilihan staf biasa dan ditolak (403) bila diakses langsung. Setiap perbandingan dicatat di audit log.

## 2. Desa Memory
- Halaman: `GET /staff/knowledge/desa-memory?q=...` (route `staff.knowledge.memory`), izin `document.view`.
- Layanan: `App\Services\DesaMemoryService` memanggil `RagService::retrieve()` (limit 60) sehingga gerbang
  relevansi dan pembatasan role (`visibleToRole`) sama dengan DESA AI. Role ditentukan server:
  `kades` bila pengguna Kades, selain itu `staff`.
- Hasil dikelompokkan per dokumen (skor terbaik + maks. 2 kutipan kalimat berhalaman), diurutkan per
  tahun, lalu dipetakan ke tahap siklus program menurut kategori dokumen:
  usulan (Proposal, Notulen) -> perencanaan (RPJMDes, RKPDes) -> penganggaran (APBDes) ->
  penetapan/regulasi (Perdes, Perkades, SK Desa) -> pelaksanaan (Dokumentasi Pembangunan) ->
  laporan realisasi (Laporan).
- Keluaran juga melaporkan tahap yang **belum** memiliki dokumen (celah pengetahuan).
- Batas: hanya dokumen berstatus terbit yang terlihat bagi role tersebut; dokumen draf tidak ditelusuri.
  Kategori di luar peta (SOP, Administrasi, dst.) tampil sebagai "Dokumen terkait".

## Pengujian
```
php artisan test --filter=DocumentComparisonTest
php artisan test --filter=DesaMemoryTest
php artisan test            # seluruh suite
```
Berkas uji: `tests/Feature/DocumentComparisonTest.php` (7 uji) dan `tests/Feature/DesaMemoryTest.php` (7 uji).

## Keterbatasan yang diketahui
- Kemiripan berbasis kata (Jaccard) tidak menangkap kesamaan makna antar-redaksi yang sangat berbeda.
- Pencocokan kalimat bersifat greedy per kalimat A; pemindahan paragraf tetap terdeteksi sebagai identik.
- Desa Memory bergantung pada kualitas kategori dan metadata dokumen yang diunggah.
- Belum ada antarmuka percakapan untuk Desa Memory di DESA AI (pengembangan lanjutan).

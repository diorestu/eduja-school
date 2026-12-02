# Status Master Keuangan dan Kode Pengeluaran BOS

## Tujuan

Master Jenis Pemasukan dan Jenis Pengeluaran harus dapat dinonaktifkan tanpa kehilangan histori. Jenis Pengeluaran BOS harus memakai kode `BOS-####`, dan pilihan Komponen BOS harus mengikuti sumber BOS yang dipilih.

## Perilaku

- Tambahkan status `is_active` pada Jenis Pemasukan dan Jenis Pengeluaran. Semua data lama dianggap aktif.
- Tabel master tetap menampilkan data aktif dan nonaktif beserta statusnya.
- Aksi permanen hapus dihilangkan. Aksi yang tersedia adalah `Nonaktifkan` untuk data aktif dan `Aktifkan` untuk data nonaktif.
- Data nonaktif tidak ditampilkan pada form transaksi, konfigurasi tagihan, alokasi, atau pilihan operasional baru. Histori transaksi lama tetap dapat membaca relasi master tersebut.
- Sumber dana Jenis Pengeluaran terdiri dari `Komite`, `BOS Reguler`, `BOS Afirmasi`, dan `BOS Kinerja`.
- Jenis Pengeluaran dengan salah satu sumber BOS memakai kode berurutan `BOS-0001`, `BOS-0002`, dan seterusnya. Jenis non-BOS tetap memakai kode `JPK-####`.
- Setelah sumber BOS dipilih, daftar Komponen BOS hanya memuat `budget_categories` aktif milik sekolah yang `source_funding`-nya sama dengan sumber BOS tersebut.
- Validasi server menolak komponen yang tidak sesuai sumber BOS, sumber yang tidak didukung, penggunaan master nonaktif pada transaksi baru, dan manipulasi status lintas sekolah.

## Pendekatan

### Dipilih: kolom boolean `is_active`

Pendekatan ini konsisten dengan master EDUJA lainnya, sederhana untuk query operasional, dan cukup untuk kebutuhan aktif/nonaktif saat ini.

### Tidak dipilih: status teks

Status teks seperti `active`/`cancelled` memberi ruang untuk status tambahan, tetapi menambah cabang validasi dan tampilan yang belum dibutuhkan.

## Batasan

- Tidak menghapus histori atau mengubah transaksi yang sudah tercatat.
- Tidak mengubah kode data lama secara massal; aturan kode baru berlaku saat membuat Jenis Pengeluaran baru.
- Tidak menambah sumber BOS selain Reguler, Afirmasi, dan Kinerja.

## Verifikasi

- Uji migrasi memastikan data lama aktif.
- Uji kode memastikan sumber BOS memakai `BOS-####` dan non-BOS memakai `JPK-####`.
- Uji form dan validasi memastikan komponen BOS difilter menurut sumber dana.
- Uji status memastikan data nonaktif tetap ada di tabel, tidak tersedia untuk transaksi baru, dan dapat diaktifkan kembali.
- Seluruh test suite dan build frontend dijalankan sebelum penyerahan.

## Tambahan Tagihan, Anggaran Pengeluaran, dan Laporan

- Daftar Tagihan memakai komponen datatable bersama tanpa filter dan pilihan urutan tambahan.
- Status baris Tagihan menggambarkan kondisi invoice murid: `Lunas` jika seluruh invoice lunas, `Menunggak` jika masih ada saldo setelah deadline, dan `Belum Bayar` untuk saldo yang belum jatuh tempo. Status aktif/nonaktif penerbitan tetap ditampilkan terpisah.
- Form edit Tagihan menyediakan bidang dan aturan yang sama dengan form tambah agar konfigurasi target, periode, nominal, cicilan, denda, dan deadline dapat diperbaiki secara konsisten.
- Catat Pengeluaran BOS menampilkan pagu, realisasi, sisa, nominal transaksi, dan proyeksi sisa dari rencana anggaran yang dipilih.
- Jika belum ada rencana anggaran, pengguna diarahkan untuk menambah data anggaran. Jika transaksi melampaui sisa, penyimpanan ditolak dan pengguna diarahkan ke revisi anggaran yang memerlukan approval kepala sekolah.
- Laporan Komite menentukan pengeluaran dari `source_funding` atau relasi Jenis Pengeluaran, tanpa membaca kolom `expenses.category` yang tidak tersedia.

## Arah UI

Reading this as: workspace administrasi keuangan sekolah untuk bendahara, memakai visual utilitarian EDUJA yang sudah ada, dial ENERGY 1 / RHYTHM 1 / MOTION 1. Datatable memusatkan pemindaian status dan aksi; aksen dipakai hanya untuk aksi utama dan status yang benar-benar berbeda.

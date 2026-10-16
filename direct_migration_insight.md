Benar sekali. Angka **~800 ms** tersebut diperoleh karena kedua database berada di mesin yang sama (**localhost** melalui socket/loopback memory tanpa latensi jaringan).

Jika arsitekturnya **direct query / direct migrate dari sistem external/remote secara on-the-fly**, berikut dampaknya:

---

### 1. Faktor yang Memperlambat jika Direct Query (Remote HRIS)

1. **Network Latency & RTT (Round Trip Time)**:
   - Lokal: Latensi $\approx 0\text{ ms}$.
   - Remote (VPN / Server Intranet / Cloud): Latensi per request/paket berkisar **15 ms – 80 ms**.
   - Untuk query kompleks dengan subquery dan multi-join, database engine sering kali melakukan bolak-balik I/O jaringan antar node.
2. **Bandwidth & Data Transfer Volume**:
   - Query raw menyaring dan mengagregasi dari ratusan ribu baris:
     - `tmst_pegawai`: 60.000+ baris.
     - `trans_riwayat_skp`: 347.000+ baris.
   - Mentransfer data mentah tersebut lewat jaringan memakan waktu **3 – 10+ detik** hanya untuk transfer payload-nya.
3. **Database Concurrency & Table Locking**:
   - Sistem HRIS adalah sistem operasional (OLTP) yang sibuk melayani transaksi user (absen, cuti, mutasi).
   - Melakukan query analitik berat (`GROUP BY`, `COUNT DISTINCT`, multi-join) langsung ke HRIS operasional dapat memicu **table lock / CPU spike**, yang berpotensi membuat sistem HRIS freeze atau timeout.
4. **Resiko Timeout Gateway (504 / Nginx Timeout)**:
   - Jika 10 pimpinan membuka dashboard bersamaan pada jam kerja, server dashboard akan menembakkan 10 heavy-query bersamaan ke remote HRIS. Response time bisa melonjak ke **> 30 – 60 detik**, berujung `504 Gateway Time-out`.

---

### 2. Komparasi Nyata di Production

| Metrik | Tanpa Layering (Direct Remote HRIS) | Dengan Layering Medallion (ETL $\rightarrow$ Gold) |
| :--- | :--- | :--- |
| **Respon Dashboard** | **3.000 ms – 15.000 ms** (3 - 15 detik, bahkan timeout) | **~8 ms** (stabil) |
| **Beban Server HRIS** | Tinggi (terganggu setiap kali pimpinan refresh dashboard) | **Nol saat user browsing** (beban hanya terjadi 1x saat jadwal sinkronisasi berkala) |
| **Ketahanan Jaringan** | Jika koneksi ke HRIS drop/down, dashboard ikut crash | Dashboard tetap aktif 100% melayani data snapshot terakhir |
| **Data Quality** | Anomali data dari HRIS langsung tembus merusak grafik dashboard | Tertahan dan difilter di Silver layer (`quarantine_logs`) |

---

### Kesimpulan
Layering (Medallion Architecture) **bukan hanya soal kecepatan query**, melainkan memisahkan beban kerja **OLTP (sistem operasional transaksi HR)** dengan **OLAP (sistem pelaporan/dashboard analitik)** agar sistem HR tetap aman dan dashboard selalu instan (< 10 ms).
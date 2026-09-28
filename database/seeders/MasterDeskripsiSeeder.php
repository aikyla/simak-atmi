<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use App\Models\ChartOfAccount;

class MasterDeskripsiSeeder extends Seeder
{
    public function run(): void
    {


        $defaultCoaRevenue = ChartOfAccount::where('kode_akun', 'like', '4%')->whereNotNull('id_ortu')->value('id_coa');
        $defaultCoaExpense = ChartOfAccount::where('kode_akun', 'like', '5%')->whereNotNull('id_ortu')->value('id_coa');

        $cashInItems = [
            'Tuition Mahasiswa',
            'DPP Cama Thn. 2026/2027',
            'Target Penerimaan Invoice Produksi (Forecast)',
            'Target Penerimaan Invoice Produksi (INVOICE)',
            'Target Penerimaan Invoice Training Center (Forecast)',
            'Target Penerimaan Invoice Training Center (INVOICE)',
            'Pengerjaan Subcont PT. ATMI Cikarang & AMF',
            'Kontribusi Listrik dr PT. ATMI Cikarang & Yayasan',
            'Job Fair 2026',
            'Bunga Bank',
            'Lain - lain',
        ];

        $cashOutItems = [
            'Pembayaran Hutang Dagang yang sudah jatuh tempo',
            'Pembayaran Gaji Karyawan',
            'DPP yg menjadi hak Yayasan',
            'Kas Besar utk Operasional',
            'PPh 21',
            'Pph 23',
            'Pembayaran Ppn Dalam Negeri',
            'Iuran BPJS Ketenagakerjaan, BPJS Kesehatan & Yadapen',
            'Dana DHT dan Dana Solidaritas',
            'Biaya Listrik, Telpon & Internet',
            'Pencairan Beasiswa A & A Rachmat',
            'Dana yang disisihkan utk Kegiatan non Rutin',
            'Biaya Dormitory Mhs Tk. 1',
            'Advance Purchasing',
            'Marketing Pendidikan',
            'Pengadaan & Perbaikan Alat Peraga Marketing',
            'Tes SPMB',
            'Persiapan PPK TA 2027/2028',
            'Pelaksanaan PPK TA 2026/2027',
            'Misa & Pembukaan TA Baru 2026/2027',
            'Apresiasi Mahasiswa Berprestasi',
            'Pengadaan ATK/Perlengkapan Teori TA 2026/2027',
            'Ujian Teori (Ujian Akhir Semester) TA 2026/2027',
            'Insentif Kelas Profesional TA 2026/2027',
            'Berlangganan Akun Zoom',
            'Kelas Industri / Praktisi Mengajar / Alumni Menyapa / Special Course',
            'Prodi MI - Pengadaan Perlengkapan Mahasiswa Tk.1',
            'Prodi MI - Pengadaan Perlengkapan Mahasiswa Tk.2',
            'Prodi MI - Pengadaan Perlengkapan Mahasiswa Tk.3',
            'Prodi MI - Pengadaan Kebutuhan Praktik UPT Manufaktur',
            'Prodi MI - Perawatan Mesin/Alat di UPT Manufaktur',
            'Prodi MAN - Pengadaan Perlengkapan Mahasiswa Tk.1',
            'Prodi MAN - Pengadaan Perlengkapan Mahasiswa Tk.2',
            'Prodi MAN - Pengadaan Perlengkapan Mahasiswa Tk.3',
            'Prodi MAN - Pengadaan Kebutuhan Praktik UPT Manajemen',
            'Prodi MAN - Perawatan Mesin/Alat di UPT Manajemen',
            'Prodi TRM - Pengadaan Perlengkapan Mahasiswa Tk.1',
            'Prodi TRM - Pengadaan Perlengkapan Mahasiswa Tk.2',
            'Prodi TRM - Pengadaan Perlengkapan Mahasiswa Tk.3',
            'Prodi TRM - Pengadaan Perlengkapan Mahasiswa Tk.4',
            'Prodi TRM - Pengadaan Kebutuhan Praktik UPT Sistem Kendali',
            'Prodi TRM - Perawatan Mesin/Alat di UPT Sistem Kendali',
            'Ujian Praktik All Prodi Tk.1',
            'Lain-Lain Pengeluaran Operasional',
        ];

        $daftarPos = [];

        foreach ($cashInItems as $item) {
            $daftarPos[] = ['nama' => $item, 'kategori' => 'CASH_IN', 'id_coa' => $defaultCoaRevenue];
        }

        foreach ($cashOutItems as $item) {
            $daftarPos[] = ['nama' => $item, 'kategori' => 'CASH_OUT', 'id_coa' => $defaultCoaExpense];
        }

        $urutan = (int) (DB::table('master_deskripsi')->max('urutan') ?? 0);
        $jumlahBaru = 0;
        $jumlahDiperbarui = 0;

        foreach ($daftarPos as $pos) {
            $ada = DB::table('master_deskripsi')
                ->where('nama_deskripsi', $pos['nama'])
                ->where('kategori', $pos['kategori'])
                ->first();

            if ($ada) {

                DB::table('master_deskripsi')
                    ->where('id_deskripsi', $ada->id_deskripsi)
                    ->update([
                        'id_coa'     => $pos['id_coa'],
                        'updated_at' => now(),
                    ]);

                $jumlahDiperbarui++;
            } else {
                DB::table('master_deskripsi')->insert([
                    'id_coa'         => $pos['id_coa'],
                    'nama_deskripsi' => $pos['nama'],
                    'kategori'       => $pos['kategori'],
                    'urutan'         => ++$urutan,
                    'created_at'     => now(),
                    'updated_at'     => now(),
                ]);

                $jumlahBaru++;
            }
        }

        $this->command->info("Master deskripsi tersinkron! {$jumlahBaru} pos baru, {$jumlahDiperbarui} pos diperbarui, id_deskripsi tetap.");
    }
}
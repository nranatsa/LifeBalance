<?php

namespace Database\Seeders;

use App\Models\JadwalPraktikTerapis;
use App\Models\PaketLayanan;
use App\Models\Pasien;
use App\Models\Pembayaran;
use App\Models\ReservasiAntrean;
use App\Models\Terapis;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Data dummy untuk demo: paket layanan bergambar, foto profil tiap akun,
 * akun terapis/pasien tambahan, dan riwayat reservasi + pembayaran.
 *
 * Aman dijalankan berulang (tidak membuat duplikat):
 *   php artisan db:seed --class=DemoDataSeeder
 * Riwayat reservasi hanya dibuat jika tabel reservasi masih kosong.
 * Semua akun demo memakai password: password
 */
class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $paket = $this->paketLayanan();
        $terapis = $this->terapis();
        $pasien = $this->pasien();

        if (ReservasiAntrean::count() === 0) {
            $this->riwayatReservasi($paket, $terapis, $pasien);
        }
    }

    /** Salin gambar dari database/seeders/assets ke storage publik, kembalikan path relatifnya. */
    protected function salinGambar(string $sumber, string $tujuan): string
    {
        Storage::disk('public')->put($tujuan, file_get_contents(database_path('seeders/assets/'.$sumber)));

        return $tujuan;
    }

    protected function paketLayanan(): array
    {
        $data = [
            ['Konsultasi & Asesmen Awal', 'konsultasi-asesmen', 30, 100000,
                'Pemeriksaan awal kondisi pasien, evaluasi keluhan, dan penyusunan rencana terapi yang sesuai.'],
            ['Terapi Reguler', 'terapi-reguler', 60, 200000,
                'Sesi terapi satu kali sesuai rencana yang telah disusun terapis untuk menjaga progres pemulihan.'],
            ['Terapi Intensif', 'terapi-intensif', 90, 300000,
                'Sesi terapi panjang untuk kondisi yang membutuhkan penanganan lebih lama dan menyeluruh.'],
            ['Pijat Relaksasi Terapeutik', 'pijat-relaksasi', 60, 180000,
                'Pijat terapeutik untuk meredakan ketegangan otot, memperlancar sirkulasi, dan mengurangi stres.'],
            ['Fisioterapi Anak', 'fisioterapi-anak', 45, 150000,
                'Terapi tumbuh kembang anak dengan pendekatan bermain untuk melatih motorik kasar dan halus.'],
            ['Rehabilitasi Cedera Olahraga', 'cedera-olahraga', 75, 250000,
                'Pemulihan cedera otot, sendi, dan ligamen agar Anda bisa kembali berolahraga dengan aman.'],
        ];

        $hasil = [];
        foreach ($data as [$nama, $slug, $durasi, $harga, $deskripsi]) {
            $hasil[] = PaketLayanan::updateOrCreate(['nama_paket' => $nama], [
                'deskripsi' => $deskripsi,
                'durasi_menit' => $durasi,
                'harga' => $harga,
                'status_publish' => true,
                'foto_paket' => $this->salinGambar("paket/{$slug}.jpg", "paket/demo-{$slug}.jpg"),
            ]);
        }

        return $hasil;
    }

    protected function terapis(): array
    {
        $data = [
            ['Dewi Lestari, S.Tr.Kes', 'terapis1@lifebalance.test', '081200000011', 'Fisioterapi Muskuloskeletal', 'terapis-dewi'],
            ['Budi Santoso, S.Tr.Kes', 'terapis2@lifebalance.test', '081200000012', 'Terapi Okupasi', 'terapis-budi'],
            ['Rina Kartika, S.Ft', 'terapis3@lifebalance.test', '081200000013', 'Fisioterapi Anak & Tumbuh Kembang', 'terapis-rina'],
        ];

        $hasil = [];
        foreach ($data as [$nama, $email, $telp, $spesialis, $foto]) {
            $user = User::firstOrCreate(['email' => $email], [
                'nama_lengkap' => $nama,
                'no_telepon' => $telp,
                'password' => 'password',
                'role' => 'terapis',
            ]);

            $terapis = Terapis::firstOrCreate(['user_id' => $user->id], [
                'spesialisasi' => $spesialis,
                'status_aktif' => true,
            ]);
            $terapis->update(['foto_profil' => $this->salinGambar("avatar/{$foto}.jpg", "terapis/demo-{$foto}.jpg")]);

            if (! $terapis->jadwalPraktik()->exists()) {
                foreach (['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'] as $hari) {
                    JadwalPraktikTerapis::create([
                        'terapis_id' => $terapis->id,
                        'hari' => $hari,
                        'jam_mulai' => '09:00',
                        'jam_selesai' => '15:00',
                        'kuota_harian' => 6,
                    ]);
                }
            }

            $hasil[] = $terapis;
        }

        return $hasil;
    }

    protected function pasien(): array
    {
        $data = [
            ['Pasien Contoh', 'pasien@lifebalance.test', '081200000021', '1995-05-17', 'P', 'Jl. Contoh No. 1, Pekanbaru', 'pasien-contoh'],
            ['Andi Pratama', 'andi@lifebalance.test', '081200000022', '1990-08-02', 'L', 'Jl. Sudirman No. 45, Pekanbaru', 'pasien-andi'],
            ['Siti Rahmawati', 'siti@lifebalance.test', '081200000023', '1998-11-21', 'P', 'Jl. Tuanku Tambusai No. 12, Pekanbaru', 'pasien-siti'],
            ['Hendra Wijaya', 'hendra@lifebalance.test', '081200000024', '1962-03-09', 'L', 'Jl. Arifin Ahmad No. 8, Pekanbaru', 'pasien-hendra'],
        ];

        $hasil = [];
        foreach ($data as [$nama, $email, $telp, $lahir, $jk, $alamat, $foto]) {
            $user = User::firstOrCreate(['email' => $email], [
                'nama_lengkap' => $nama,
                'no_telepon' => $telp,
                'password' => 'password',
                'role' => 'pasien',
            ]);

            $pasien = Pasien::firstOrCreate(['user_id' => $user->id], [
                'tanggal_lahir' => $lahir,
                'jenis_kelamin' => $jk,
                'alamat' => $alamat,
            ]);
            $pasien->update(['foto_profil' => $this->salinGambar("avatar/{$foto}.jpg", "pasien/demo-{$foto}.jpg")]);

            $hasil[] = $pasien;
        }

        return $hasil;
    }

    /**
     * Riwayat 6 minggu ke belakang (sesi selesai + lunas), beberapa sesi selesai belum dibayar,
     * jadwal hari ini, dan jadwal 10 hari ke depan. Hanya hari kerja (sesuai jadwal praktik).
     */
    protected function riwayatReservasi(array $paket, array $terapis, array $pasien): void
    {
        mt_srand(2026);
        $admin = User::where('role', 'admin')->first();
        $metode = ['tunai', 'qris'];
        $nomor = []; // [terapis_id|tanggal] => nomor terakhir
        $jamTerakhir = [];

        $daftarKeluhan = [
            'Nyeri punggung bawah sejak dua minggu, terasa saat duduk lama.',
            'Leher kaku dan pegal setelah bekerja di depan laptop.',
            'Lutut kanan nyeri saat naik turun tangga setelah bermain futsal.',
            'Bahu kiri sulit diangkat ke atas sejak bangun tidur.',
            'Badan terasa lelah dan otot tegang, ingin relaksasi.',
            'Pergelangan kaki terkilir saat lari pagi, masih bengkak.',
            'Sering pusing dan sulit tidur karena stres pekerjaan.',
        ];

        $buat = function (Carbon $tanggal, string $status) use (&$nomor, &$jamTerakhir, $paket, $terapis, $pasien, $daftarKeluhan) {
            $t = $terapis[mt_rand(0, count($terapis) - 1)];
            $p = $paket[mt_rand(0, count($paket) - 1)];
            $kunci = $t->id.'|'.$tanggal->toDateString();

            $mulai = $jamTerakhir[$kunci] ?? 9 * 60;
            if ($mulai + $p->durasi_menit > 15 * 60) {
                return null; // jam praktik terapis ini sudah penuh
            }
            $jamTerakhir[$kunci] = $mulai + $p->durasi_menit;
            $nomor[$kunci] = ($nomor[$kunci] ?? 0) + 1;

            return ReservasiAntrean::create([
                'kode_booking' => 'LB-'.$tanggal->format('ymd').'-'.Str::upper(Str::random(5)),
                'pasien_id' => $pasien[mt_rand(0, count($pasien) - 1)]->id,
                'paket_layanan_id' => $p->id,
                'terapis_id' => $t->id,
                'tanggal_praktik' => $tanggal->toDateString(),
                'jam_mulai' => sprintf('%02d:%02d', intdiv($mulai, 60), $mulai % 60),
                'jam_selesai' => sprintf('%02d:%02d', intdiv($mulai + $p->durasi_menit, 60), ($mulai + $p->durasi_menit) % 60),
                'nomor_antrean' => $nomor[$kunci],
                'status_antrean' => $status,
                'keluhan' => $daftarKeluhan[mt_rand(0, count($daftarKeluhan) - 1)],
            ]);
        };

        // riwayat: 42 hari ke belakang
        for ($i = 42; $i >= 1; $i--) {
            $tanggal = today()->subDays($i);
            if (! $tanggal->isWeekday()) {
                continue;
            }
            $jumlah = mt_rand(2, 6);
            for ($k = 0; $k < $jumlah; $k++) {
                $r = $buat($tanggal, mt_rand(1, 12) === 1 ? 'batal' : 'selesai');
                if (! $r || $r->status_antrean !== 'selesai') {
                    continue;
                }
                // beberapa sesi beberapa hari terakhir sengaja belum dibayar
                if ($i <= 4 && mt_rand(1, 3) === 1) {
                    continue;
                }
                Pembayaran::create([
                    'reservasi_id' => $r->id,
                    'total_bayar' => $r->paket->harga,
                    'metode_pembayaran' => $metode[mt_rand(0, count($metode) - 1)],
                    'status_pembayaran' => 'lunas',
                    'diverifikasi_oleh' => $admin?->id,
                    'tanggal_bayar' => $tanggal->copy()->setTimeFromTimeString($r->jam_selesai)->addMinutes(10),
                ]);
            }
        }

        // hari ini
        if (today()->isWeekday()) {
            foreach (['selesai', 'berlangsung', 'terjadwal', 'terjadwal', 'terjadwal'] as $status) {
                $buat(today(), $status);
            }
        }

        // jadwal mendatang
        for ($i = 1; $i <= 10; $i++) {
            $tanggal = today()->addDays($i);
            if (! $tanggal->isWeekday()) {
                continue;
            }
            for ($k = 0, $n = mt_rand(1, 3); $k < $n; $k++) {
                $buat($tanggal, 'terjadwal');
            }
        }
    }
}

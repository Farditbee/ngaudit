<?php

namespace Database\Seeders;

use App\Models\Kka;
use App\Models\KkaTabulasi;
use App\Models\Kode;
use App\Models\Pka;
use App\Models\Sprin;
use App\Models\StrukturPerangkatDaerah;
use App\Models\TemplateKka;
use App\Models\Tim;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AnevDummyTemuanSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Ambil data tim lengkap beserta ketua tim, dalnis, daltu, dan anggota auditor
        /** @var Collection<int, Tim> $tims */
        $tims = Tim::with(['ketuaTim', 'dalnis', 'daltu', 'auditors'])->get()->keyBy('id');
        $resolveTim = static function (string $lingkup, string $nama): Tim {
            $tim = Tim::query()
                ->where('lingkup', $lingkup)
                ->where('nama_tim', 'like', "%{$nama}%")
                ->first();

            if (! $tim) {
                throw new \RuntimeException("Tim {$lingkup} dengan nama {$nama} tidak ditemukan.");
            }

            return $tim;
        };

        // Bersihkan data temuan dan KKA dummy anev sebelumnya agar idempoten
        DB::table('kka_tabulasis')->where('jenis_tabulasi', 'Temuan')->delete();
        $oldKkaIds = DB::table('kkas')->where(function ($q) {
            $q->where('nomor_kka', 'like', 'KKA/ANEV/%')
                ->orWhere('nomor_kka', 'like', 'KKA/Example%')
                ->orWhere('nomor_kka', 'like', 'KKA/DINAS%')
                ->orWhere('nomor_kka', 'like', 'KKA/EXAMPLE%');
        })->pluck('id');

        if ($oldKkaIds->isNotEmpty()) {
            DB::table('kka_tabulasis')->whereIn('kka_id', $oldKkaIds)->delete();
            DB::table('kkas')->whereIn('id', $oldKkaIds)->delete();
        }

        $oldPkaIds = DB::table('pkas')->where('nomor_pka', 'like', 'PKA/ANEV/%')->pluck('id');
        if ($oldPkaIds->isNotEmpty()) {
            DB::table('pkas')->whereIn('id', $oldPkaIds)->delete();
        }

        // 2. Definisi Satker Dinas & Kecamatan untuk Tahap 1
        $dinasList = [
            ['id' => 51, 'tim_nama' => 'Dinas Kesehatan', 'alias' => 'DINKES'],
            ['id' => 37, 'tim_nama' => 'Dinas Pendidikan', 'alias' => 'DISDIKBUD'],
            ['id' => 60, 'tim_nama' => 'Dinas Bina Marga', 'alias' => 'DBMBK'],
            ['id' => 165, 'tim_nama' => 'Dinas Perhubungan', 'alias' => 'DISHUB'],
            ['id' => 257, 'tim_nama' => 'Badan Pengelolaan Keuangan', 'alias' => 'BPKAD'],
        ];

        $kecamatanList = [
            ['id' => 320, 'tim_nama' => 'Kec. Gunung Sugih', 'alias' => 'KEC-GS'],
            ['id' => 329, 'tim_nama' => 'Kec. Terbanggi Besar', 'alias' => 'KEC-TB'],
            ['id' => 338, 'tim_nama' => 'Kec. Seputih Agung', 'alias' => 'KEC-SA'],
            ['id' => 347, 'tim_nama' => 'Kec. Bumi Ratu Nuban', 'alias' => 'KEC-BRN'],
            ['id' => 356, 'tim_nama' => 'Kec. Bekri', 'alias' => 'KEC-BK'],
            ['id' => 374, 'tim_nama' => 'Kec. Kalirejo', 'alias' => 'KEC-KL'],
        ];

        // 3. Setup Sprins Tahap 1 (Periode 2026-03-03 s.d 2026-11-28)
        $sprinMap = [];

        foreach ($dinasList as $item) {
            $tim = $resolveTim('Dinas', $item['tim_nama']);
            $timId = $tim->id;
            $katimId = $tim->ketua_tim_id;
            $dalnisId = $tim->dalnis_id;
            $daltuId = $tim->daltu_id;

            $sprinPayload = [
                'user_id' => $katimId,
                'no_sprin' => "SPRIN-ANEV/DINAS/{$item['alias']}/I/2026",
                'no_surat_pemberitahuan' => "SP-ANEV/DINAS/{$item['alias']}/I/2026",
                'tgl_mulai' => '2026-03-03',
                'tgl_akhir' => '2026-11-28',
                'tim_id' => $timId,
                'katim' => $katimId,
                'dalnis' => $dalnisId,
                'daltu' => $daltuId,
                'tahap' => '1',
                'struktur_perangkat_daerah_id' => $item['id'],
                'sprin_tipe' => 'Dinas',
                'keterangan' => 'Pengawasan dan Evaluasi Tabulasi Anev Tahap I Tahun 2026',
                'approved_by_daltu_date' => '2026-03-02 10:00:00',
                'created_by' => $daltuId,
            ];

            $sprin = Sprin::query()
                ->where('sprin_tipe', 'Dinas')
                ->where('tahap', '1')
                ->where('struktur_perangkat_daerah_id', $item['id'])
                ->first();

            if (! $sprin) {
                $sprin = Sprin::query()->create($sprinPayload);
            } else {
                $sprin->update($sprinPayload);
            }

            $sprinMap["Dinas_{$item['id']}"] = $sprin;
        }

        foreach ($kecamatanList as $item) {
            $tim = $resolveTim('Kecamatan', $item['tim_nama']);
            $timId = $tim->id;
            $katimId = $tim->ketua_tim_id;
            $dalnisId = $tim->dalnis_id;
            $daltuId = $tim->daltu_id;

            $sprinPayload = [
                'user_id' => $katimId,
                'no_sprin' => "SPRIN-ANEV/KEC/{$item['alias']}/I/2026",
                'no_surat_pemberitahuan' => "SP-ANEV/KEC/{$item['alias']}/I/2026",
                'tgl_mulai' => '2026-03-03',
                'tgl_akhir' => '2026-11-28',
                'tim_id' => $timId,
                'katim' => $katimId,
                'dalnis' => $dalnisId,
                'daltu' => $daltuId,
                'tahap' => '1',
                'struktur_perangkat_daerah_id' => $item['id'],
                'sprin_tipe' => 'Kecamatan',
                'keterangan' => 'Pengawasan dan Evaluasi Tabulasi Anev Tahap I Tahun 2026',
                'approved_by_daltu_date' => '2026-03-02 10:00:00',
                'created_by' => $daltuId,
            ];

            $sprin = Sprin::query()
                ->where('sprin_tipe', 'Kecamatan')
                ->where('tahap', '1')
                ->where('struktur_perangkat_daerah_id', $item['id'])
                ->first();

            if (! $sprin) {
                $sprin = Sprin::query()->create($sprinPayload);
            } else {
                $sprin->update($sprinPayload);
            }

            $sprinMap["Kecamatan_{$item['id']}"] = $sprin;
        }

        // 4. Setup PKAs per Bidang untuk masing-masing Sprin
        $bidangList = [
            'Operasional' => ['jenis_audit' => 'Audit Kinerja'],
            'Sumber Daya Manusia' => ['jenis_audit' => 'Audit Kinerja'],
            'Logistik' => ['jenis_audit' => 'Audit Kinerja'],
            'Manajemen Anggaran dan Keuangan' => ['jenis_audit' => 'Audit PNBP'],
        ];

        $pkaMap = [];
        $pkaCounter = 100;
        foreach ($sprinMap as $sprinKey => $sprin) {
            $satker = StrukturPerangkatDaerah::find($sprin->struktur_perangkat_daerah_id);
            $satkerName = $satker ? $satker->nama_unit : 'Satker';
            $tim = $tims->get($sprin->tim_id);
            $katimId = $tim?->ketua_tim_id ?? $sprin->katim;
            $dalnisId = $tim?->dalnis_id ?? $sprin->dalnis;

            foreach ($bidangList as $bidangName => $meta) {
                $pka = Pka::query()
                    ->where('sprin_id', $sprin->id)
                    ->where('bidang', $bidangName)
                    ->first();

                $pkaPayload = [
                    'sprin_id' => $sprin->id,
                    'nomor_pka' => "PKA/ANEV/{$sprin->id}/{$pkaCounter}/2026",
                    'tanggal' => '2026-03-05',
                    'anggaran' => 150000000,
                    'bidang' => $bidangName,
                    'jenis_audit' => $meta['jenis_audit'],
                    'sasaran_auditi' => "Evaluasi Bidang {$bidangName} pada {$satkerName}",
                    'status' => 'Final',
                    'approved_by_dalnis_date' => '2026-03-06 09:00:00',
                    'approved_by_daltu_date' => '2026-03-07 11:00:00',
                    'dibuat_oleh_id' => $katimId,
                    'direviu_oleh_id' => $dalnisId,
                    'created_by' => $katimId,
                ];

                if (! $pka) {
                    $pkaCounter++;
                    $pka = Pka::query()->create($pkaPayload);
                } else {
                    $pka->update($pkaPayload);
                }

                $pkaMap["{$sprinKey}_{$bidangName}"] = $pka;
            }
        }

        // 5. Data Dummy Temuan & Uraian
        $uraianByBidang = [
            'Operasional' => [
                'temuan' => [
                    '<p>Pelaksanaan Standard Operating Procedure (SOP) pelayanan operasional belum sepenuhnya terdokumentasi dan terdistribusi ke seluruh unit pelaksana.</p>',
                    '<p>Terdapat keterlambatan penyusunan laporan akuntabilitas kinerja instansi pemerintah (LAKIP) triwulan berjalan.</p>',
                    '<p>Target capaian indikator kinerja utama (IKU) pada bidang pelayanan operasional belum tercapai secara optimal sesuai target renstra.</p>',
                ],
                'sebab' => '<p>Kurangnya monitoring berkala dari pejabat penanggung jawab teknis terhadap kepatuhan SOP.</p>',
                'akibat' => '<p>Berpotensi menurunkan mutu pelayanan publik dan akuntabilitas kinerja unit kerja.</p>',
                'rekomendasi' => '<p>Agar Kepala Unit Kerja melakukan sosialisasi berkala atas SOP serta memperketat monitoring berkala.</p>',
            ],
            'Sumber Daya Manusia' => [
                'temuan' => [
                    '<p>Penempatan pegawai belum sepenuhnya berpedoman pada peta jabatan dan analisis beban kerja (ABK) yang telah ditetapkan.</p>',
                    '<p>Pengelolaan file administrasi kepegawaian dan izin dinas luar belum tertib secara digital.</p>',
                    '<p>Rencana pengembangan kompetensi aparatur belum mengacu pada hasil analisis kesenjangan kompetensi pegawai.</p>',
                ],
                'sebab' => '<p>Subbagian Kepegawaian belum secara rutin memutakhirkan data analisis jabatan dan beban kerja.</p>',
                'akibat' => '<p>Terjadinya beban kerja tidak merata antar staf dan ketidaksesuaian kompetensi pegawai.</p>',
                'rekomendasi' => '<p>Agar Pejabat Pembina Kepegawaian melakukan evaluasi formasi jabatan dan menyusun program pelatihan kompetensi.</p>',
            ],
            'Logistik' => [
                'temuan' => [
                    '<p>Kartu Inventaris Barang (KIB) dan Buku Inventaris Belanja Modal belum dilakukan rekonsiliasi berkala dengan neraca SIMDA BMD.</p>',
                    '<p>Pemanfaatan aset kendaraan dinas operasional belum dilengkapi dokumen berita acara pinjam pakai dan pengawasan berkala.</p>',
                    '<p>Penyimpanan persediaan barang habis pakai pada gudang logistik belum dilengkapi kartu persediaan yang valid.</p>',
                ],
                'sebab' => '<p>Pengurus barang belum tertib melakukan pencatatan kartu inventaris barang sesuai Permendagri 47/2021.</p>',
                'akibat' => '<p>Berisiko terjadinya selisih saldo barang inventaris dan kesulitan pengamanan fisik aset milik daerah.</p>',
                'rekomendasi' => '<p>Agar Pengurus Barang melakukan sensus barang secara berkala dan memperbarui KIB A sampai F tepat waktu.</p>',
            ],
            'Manajemen Anggaran dan Keuangan' => [
                'temuan' => [
                    '<p>Pengesahan Surat Pertanggungjawaban (SPJ) belanja perjalanan dinas dan belanja modal melampaui batas waktu yang ditentukan.</p>',
                    '<p>Terdapat kekurangan kelengkapan dokumen pendukung bukti transaksi pengeluaran kas persediaan (UP/GU).</p>',
                    '<p>Keterlambatan penyetoran penerimaan retribusi daerah ke Rekening Kas Umum Daerah (RKUD) melebihi 1x24 jam.</p>',
                ],
                'sebab' => '<p>Bendahara Pengeluaran dan Pembantu belum cermat memverifikasi kelengkapan SPJ sebelum pencairan.</p>',
                'akibat' => '<p>Risiko ketidaktertiban administrasi keuangan daerah dan keterlambatan pelaporan realisasi APBD.</p>',
                'rekomendasi' => '<p>Agar Bendahara Pengeluaran melakukan verifikasi ketat terhadap dokumen bukti pengeluaran sesuai regulasi.</p>',
            ],
        ];

        // 6. Rencana Distribusi Dinas: Tepat 30 Temuan
        // Bidang: Operasional (8), SDM (7), Logistik (8), Manajemen Anggaran dan Keuangan (7)
        // Satker: DINKES (6), DISDIKBUD (7), DBMBK (6), DISHUB (5), BPKAD (6)
        $dinasPlan = [
            // DINKES: 6 temuan
            ['satker_id' => 51, 'bidang' => 'Operasional', 'status' => 'Belum Ditinjut'],
            ['satker_id' => 51, 'bidang' => 'Operasional', 'status' => 'Selesai'],
            ['satker_id' => 51, 'bidang' => 'Sumber Daya Manusia', 'status' => 'Selesai'],
            ['satker_id' => 51, 'bidang' => 'Logistik', 'status' => 'Belum Ditinjut'],
            ['satker_id' => 51, 'bidang' => 'Logistik', 'status' => 'Selesai'],
            ['satker_id' => 51, 'bidang' => 'Manajemen Anggaran dan Keuangan', 'status' => 'Koreksi'],

            // DISDIKBUD: 7 temuan
            ['satker_id' => 37, 'bidang' => 'Operasional', 'status' => 'Koreksi'],
            ['satker_id' => 37, 'bidang' => 'Operasional', 'status' => 'Selesai'],
            ['satker_id' => 37, 'bidang' => 'Sumber Daya Manusia', 'status' => 'Belum Ditinjut'],
            ['satker_id' => 37, 'bidang' => 'Sumber Daya Manusia', 'status' => 'Selesai'],
            ['satker_id' => 37, 'bidang' => 'Logistik', 'status' => 'Koreksi'],
            ['satker_id' => 37, 'bidang' => 'Manajemen Anggaran dan Keuangan', 'status' => 'Belum Ditinjut'],
            ['satker_id' => 37, 'bidang' => 'Manajemen Anggaran dan Keuangan', 'status' => 'Selesai'],

            // DBMBK: 6 temuan
            ['satker_id' => 60, 'bidang' => 'Operasional', 'status' => 'Selesai'],
            ['satker_id' => 60, 'bidang' => 'Sumber Daya Manusia', 'status' => 'Koreksi'],
            ['satker_id' => 60, 'bidang' => 'Sumber Daya Manusia', 'status' => 'Selesai'],
            ['satker_id' => 60, 'bidang' => 'Logistik', 'status' => 'Belum Ditinjut'],
            ['satker_id' => 60, 'bidang' => 'Logistik', 'status' => 'Selesai'],
            ['satker_id' => 60, 'bidang' => 'Manajemen Anggaran dan Keuangan', 'status' => 'Belum Ditinjut'],

            // DISHUB: 5 temuan
            ['satker_id' => 165, 'bidang' => 'Operasional', 'status' => 'Koreksi'],
            ['satker_id' => 165, 'bidang' => 'Sumber Daya Manusia', 'status' => 'Koreksi'],
            ['satker_id' => 165, 'bidang' => 'Logistik', 'status' => 'Koreksi'],
            ['satker_id' => 165, 'bidang' => 'Logistik', 'status' => 'Selesai'],
            ['satker_id' => 165, 'bidang' => 'Manajemen Anggaran dan Keuangan', 'status' => 'Selesai'],

            // BPKAD: 6 temuan
            ['satker_id' => 257, 'bidang' => 'Operasional', 'status' => 'Belum Ditinjut'],
            ['satker_id' => 257, 'bidang' => 'Operasional', 'status' => 'Selesai'],
            ['satker_id' => 257, 'bidang' => 'Sumber Daya Manusia', 'status' => 'Belum Ditinjut'],
            ['satker_id' => 257, 'bidang' => 'Logistik', 'status' => 'Belum Ditinjut'],
            ['satker_id' => 257, 'bidang' => 'Manajemen Anggaran dan Keuangan', 'status' => 'Koreksi'],
            ['satker_id' => 257, 'bidang' => 'Manajemen Anggaran dan Keuangan', 'status' => 'Belum Ditinjut'],
        ];

        // 7. Rencana Distribusi Kecamatan: Tepat 58 Temuan
        // Bidang: Operasional (15), SDM (14), Logistik (15), Manajemen Anggaran dan Keuangan (14)
        // Satker: KEC-GS (10), KEC-TB (11), KEC-SA (10), KEC-BRN (9), KEC-BK (9), KEC-KL (9)
        $kecamatanPlan = [
            // Gunung Sugih: 10 temuan (3 Ops, 2 SDM, 3 Log, 2 Garkeu)
            ['satker_id' => 320, 'bidang' => 'Operasional', 'status' => 'Belum Ditinjut'],
            ['satker_id' => 320, 'bidang' => 'Operasional', 'status' => 'Koreksi'],
            ['satker_id' => 320, 'bidang' => 'Operasional', 'status' => 'Selesai'],
            ['satker_id' => 320, 'bidang' => 'Sumber Daya Manusia', 'status' => 'Belum Ditinjut'],
            ['satker_id' => 320, 'bidang' => 'Sumber Daya Manusia', 'status' => 'Selesai'],
            ['satker_id' => 320, 'bidang' => 'Logistik', 'status' => 'Belum Ditinjut'],
            ['satker_id' => 320, 'bidang' => 'Logistik', 'status' => 'Koreksi'],
            ['satker_id' => 320, 'bidang' => 'Logistik', 'status' => 'Selesai'],
            ['satker_id' => 320, 'bidang' => 'Manajemen Anggaran dan Keuangan', 'status' => 'Koreksi'],
            ['satker_id' => 320, 'bidang' => 'Manajemen Anggaran dan Keuangan', 'status' => 'Selesai'],

            // Terbanggi Besar: 11 temuan (3 Ops, 3 SDM, 3 Log, 2 Garkeu)
            ['satker_id' => 329, 'bidang' => 'Operasional', 'status' => 'Belum Ditinjut'],
            ['satker_id' => 329, 'bidang' => 'Operasional', 'status' => 'Selesai'],
            ['satker_id' => 329, 'bidang' => 'Operasional', 'status' => 'Selesai'],
            ['satker_id' => 329, 'bidang' => 'Sumber Daya Manusia', 'status' => 'Koreksi'],
            ['satker_id' => 329, 'bidang' => 'Sumber Daya Manusia', 'status' => 'Selesai'],
            ['satker_id' => 329, 'bidang' => 'Sumber Daya Manusia', 'status' => 'Selesai'],
            ['satker_id' => 329, 'bidang' => 'Logistik', 'status' => 'Belum Ditinjut'],
            ['satker_id' => 329, 'bidang' => 'Logistik', 'status' => 'Koreksi'],
            ['satker_id' => 329, 'bidang' => 'Logistik', 'status' => 'Selesai'],
            ['satker_id' => 329, 'bidang' => 'Manajemen Anggaran dan Keuangan', 'status' => 'Belum Ditinjut'],
            ['satker_id' => 329, 'bidang' => 'Manajemen Anggaran dan Keuangan', 'status' => 'Selesai'],

            // Seputih Agung: 10 temuan (2 Ops, 3 SDM, 2 Log, 3 Garkeu)
            ['satker_id' => 338, 'bidang' => 'Operasional', 'status' => 'Koreksi'],
            ['satker_id' => 338, 'bidang' => 'Operasional', 'status' => 'Selesai'],
            ['satker_id' => 338, 'bidang' => 'Sumber Daya Manusia', 'status' => 'Belum Ditinjut'],
            ['satker_id' => 338, 'bidang' => 'Sumber Daya Manusia', 'status' => 'Koreksi'],
            ['satker_id' => 338, 'bidang' => 'Sumber Daya Manusia', 'status' => 'Selesai'],
            ['satker_id' => 338, 'bidang' => 'Logistik', 'status' => 'Belum Ditinjut'],
            ['satker_id' => 338, 'bidang' => 'Logistik', 'status' => 'Selesai'],
            ['satker_id' => 338, 'bidang' => 'Manajemen Anggaran dan Keuangan', 'status' => 'Belum Ditinjut'],
            ['satker_id' => 338, 'bidang' => 'Manajemen Anggaran dan Keuangan', 'status' => 'Koreksi'],
            ['satker_id' => 338, 'bidang' => 'Manajemen Anggaran dan Keuangan', 'status' => 'Selesai'],

            // Bumi Ratu Nuban: 9 temuan (2 Ops, 2 SDM, 3 Log, 2 Garkeu)
            ['satker_id' => 347, 'bidang' => 'Operasional', 'status' => 'Belum Ditinjut'],
            ['satker_id' => 347, 'bidang' => 'Operasional', 'status' => 'Selesai'],
            ['satker_id' => 347, 'bidang' => 'Sumber Daya Manusia', 'status' => 'Koreksi'],
            ['satker_id' => 347, 'bidang' => 'Sumber Daya Manusia', 'status' => 'Selesai'],
            ['satker_id' => 347, 'bidang' => 'Logistik', 'status' => 'Koreksi'],
            ['satker_id' => 347, 'bidang' => 'Logistik', 'status' => 'Selesai'],
            ['satker_id' => 347, 'bidang' => 'Logistik', 'status' => 'Selesai'],
            ['satker_id' => 347, 'bidang' => 'Manajemen Anggaran dan Keuangan', 'status' => 'Koreksi'],
            ['satker_id' => 347, 'bidang' => 'Manajemen Anggaran dan Keuangan', 'status' => 'Selesai'],

            // Bekri: 9 temuan (3 Ops, 2 SDM, 2 Log, 2 Garkeu)
            ['satker_id' => 356, 'bidang' => 'Operasional', 'status' => 'Belum Ditinjut'],
            ['satker_id' => 356, 'bidang' => 'Operasional', 'status' => 'Koreksi'],
            ['satker_id' => 356, 'bidang' => 'Operasional', 'status' => 'Selesai'],
            ['satker_id' => 356, 'bidang' => 'Sumber Daya Manusia', 'status' => 'Belum Ditinjut'],
            ['satker_id' => 356, 'bidang' => 'Sumber Daya Manusia', 'status' => 'Selesai'],
            ['satker_id' => 356, 'bidang' => 'Logistik', 'status' => 'Belum Ditinjut'],
            ['satker_id' => 356, 'bidang' => 'Logistik', 'status' => 'Koreksi'],
            ['satker_id' => 356, 'bidang' => 'Manajemen Anggaran dan Keuangan', 'status' => 'Belum Ditinjut'],
            ['satker_id' => 356, 'bidang' => 'Manajemen Anggaran dan Keuangan', 'status' => 'Selesai'],

            // Kalirejo: 9 temuan (2 Ops, 2 SDM, 2 Log, 3 Garkeu)
            ['satker_id' => 374, 'bidang' => 'Operasional', 'status' => 'Koreksi'],
            ['satker_id' => 374, 'bidang' => 'Operasional', 'status' => 'Selesai'],
            ['satker_id' => 374, 'bidang' => 'Sumber Daya Manusia', 'status' => 'Koreksi'],
            ['satker_id' => 374, 'bidang' => 'Sumber Daya Manusia', 'status' => 'Selesai'],
            ['satker_id' => 374, 'bidang' => 'Logistik', 'status' => 'Belum Ditinjut'],
            ['satker_id' => 374, 'bidang' => 'Logistik', 'status' => 'Selesai'],
            ['satker_id' => 374, 'bidang' => 'Manajemen Anggaran dan Keuangan', 'status' => 'Belum Ditinjut'],
            ['satker_id' => 374, 'bidang' => 'Manajemen Anggaran dan Keuangan', 'status' => 'Koreksi'],
            ['satker_id' => 374, 'bidang' => 'Manajemen Anggaran dan Keuangan', 'status' => 'Selesai'],
        ];

        // 8. Eksekusi Pembuatan Data Temuan Dinas
        $this->seedGroup('Dinas', $dinasPlan, $sprinMap, $pkaMap, $uraianByBidang, $tims);

        // 9. Eksekusi Pembuatan Data Temuan Kecamatan
        $this->seedGroup('Kecamatan', $kecamatanPlan, $sprinMap, $pkaMap, $uraianByBidang, $tims);

        $this->command?->info('Berhasil membuat 30 temuan Dinas dan 58 temuan Kecamatan berdasarkan tim dan auditor riil!');
    }

    /**
     * Helper untuk membuat KKA dan KkaTabulasi sesuai rencana berdasarkan tim dan auditor riil.
     *
     * @param  array<int, array{satker_id: int, bidang: string, status: string}>  $plan
     * @param  array<string, Sprin>  $sprinMap
     * @param  array<string, Pka>  $pkaMap
     * @param  array<string, mixed>  $uraianByBidang
     * @param  Collection<int, Tim>  $tims
     */
    protected function seedGroup(
        string $lingkup,
        array $plan,
        array $sprinMap,
        array $pkaMap,
        array $uraianByBidang,
        Collection $tims
    ): void {
        $satkerSubUnits = [];
        $kkaCounter = 1;

        $templateKkaId = TemplateKka::query()->value('id');

        // Kumpulan tanggal realistis dalam rentang periode audit 2026-03-03 s.d 2026-11-28
        $datesPool = [
            '2026-03-15',
            '2026-04-10',
            '2026-05-07',
            '2026-05-22',
            '2026-06-18',
            '2026-07-14',
            '2026-08-20',
            '2026-09-15',
            '2026-10-10',
            '2026-11-05',
        ];

        // Nilai temuan realistis bervariasi
        $nilaiPool = [
            0,
            12500000,
            24500000,
            18750000,
            35000000,
            9800000,
            42000000,
            15600000,
            28900000,
            50000000,
            14574000,
        ];

        $kodeTemuanCodes = [
            '01',
            '02',
            '03',
            '04',
            '05',
            '06',
            '07',
            '08',
            '09',
            '10',
        ];
        $kodeTemuanMap = Kode::query()
            ->where('jenis', Kode::JENIS_TEMUAN)
            ->with(['subKodes', 'dependentKodes.subKodes'])
            ->get()
            ->keyBy('kode');
        $kodeTinjut = Kode::query()
            ->where('jenis', Kode::JENIS_TINJUT)
            ->with('subKodes')
            ->first();
        $nilaiTemuanIndex = 0;

        foreach ($plan as $idx => $item) {
            $satkerId = $item['satker_id'];
            $bidang = $item['bidang'];
            $status = $item['status'];

            if (! isset($satkerSubUnits[$satkerId])) {
                $satkerSubUnits[$satkerId] = StrukturPerangkatDaerah::query()
                    ->where('parent_id', $satkerId)
                    ->pluck('id')
                    ->all();
            }

            // Tentukan sub-unit untuk KKA (rotasi di antara sub-unit yang ada, atau satkerId jika tidak ada sub)
            $subs = $satkerSubUnits[$satkerId];
            $targetSubId = ! empty($subs) ? $subs[$idx % count($subs)] : $satkerId;

            $sprinKey = "{$lingkup}_{$satkerId}";
            $sprin = $sprinMap[$sprinKey] ?? null;
            $pkaKey = "{$sprinKey}_{$bidang}";
            $pka = $pkaMap[$pkaKey] ?? null;

            if (! $pka || ! $sprin) {
                continue;
            }

            // Dapatkan auditor dan ketua tim riil dari Tim
            /** @var Tim|null $tim */
            $tim = $tims->get($sprin->tim_id);
            $auditors = $tim ? $tim->auditors : collect();
            if ($auditors->isEmpty()) {
                $auditors = User::query()->where('role', 'Auditor')->get();
            }

            /** @var User $assignedAuditor */
            $assignedAuditor = $auditors[$idx % count($auditors)];
            $katimId = $tim?->ketua_tim_id ?? $assignedAuditor->id;

            // Buat KKA untuk temuan ini
            $kkaNo = sprintf('KKA/ANEV/%s/%03d/2026', strtoupper(substr($lingkup, 0, 3)), $kkaCounter++);
            $kkaDate = $datesPool[$idx % count($datesPool)];

            $kka = Kka::query()->create([
                'nomor_kka' => $kkaNo,
                'pka_id' => $pka->id,
                'dibuat_oleh_id' => $assignedAuditor->id,
                'direviu_oleh_id' => $katimId,
                'tanggal_dibuat' => $kkaDate,
                'tanggal_direviu' => $kkaDate,
                'tanggal_kka' => $kkaDate,
                'tempat' => 'Lampung Tengah',
                'auditee_level' => $lingkup,
                'struktur_perangkat_daerah_id' => $targetSubId,
                'auditee_kode_wilayah' => (string) $targetSubId,
                'template_kka_id' => $templateKkaId,
                'tujuan' => '<p>Evaluasi dan pengujian atas ketaatan dan efektivitas pengendalian intern.</p>',
                'langkah' => '<p>Lakukan pemeriksaan substantif bukti dokumen dan uji petik fisik.</p>',
                'hasil' => '<p>Ditemukan indikasi kelemahan dalam kepatuhan administrasi dan operasional.</p>',
                'status' => 'Final',
                'approved_by_katim_date' => $kkaDate.' 10:00:00',
                'approved_by_dalnis_date' => $kkaDate.' 13:00:00',
                'approved_by_daltu_date' => $kkaDate.' 15:00:00',
                'created_by' => $assignedAuditor->id,
            ]);

            // Siapkan uraian temuan
            $meta = $uraianByBidang[$bidang] ?? [
                'temuan' => ['<p>Kelemahan sistem pengendalian intern dan administrasi</p>'],
                'sebab' => '<p>Kurangnya pengawasan internal</p>',
                'akibat' => '<p>Risiko ketidaktertiban administrasi</p>',
                'rekomendasi' => '<p>Tingkatkan pengawasan dan lakukan pembenahan administrasi</p>',
            ];

            $uraianTemuan = $meta['temuan'][$idx % count($meta['temuan'])];
            $tindakLanjut = null;
            $statusTinjut = $status;
            $tipeTemuan = KkaTabulasi::TIPE_TEMUANS[$idx % count(KkaTabulasi::TIPE_TEMUANS)];
            $kodeTemuanKode = $kodeTemuanCodes[$idx % count($kodeTemuanCodes)];
            $kodeTemuan = $kodeTemuanMap->get($kodeTemuanKode);

            if (! $kodeTemuan) {
                throw new \RuntimeException("Kode temuan {$kodeTemuanKode} belum tersedia.");
            }

            $subKodeTemuan = $kodeTemuan->subKodes->first();
            $kodeSebab = $kodeTemuan->dependentKodes->firstWhere('jenis', Kode::JENIS_SEBAB);
            $kodeAkibat = $kodeTemuan->dependentKodes->firstWhere('jenis', Kode::JENIS_AKIBAT);
            $kodeRekomendasi = $kodeTemuan->dependentKodes->firstWhere('jenis', Kode::JENIS_REKOMENDASI);
            $nilaiTemuan = in_array($kodeTemuanKode, KkaTabulasi::KODE_TEMUAN_WITH_NILAI, true)
                ? $nilaiPool[$nilaiTemuanIndex++ % count($nilaiPool)]
                : null;

            if ($status === 'Selesai') {
                $tindakLanjut = '<p>Telah ditindaklanjuti secara tuntas sesuai dengan rekomendasi auditor.</p>';
            } elseif ($status === 'Koreksi') {
                $tindakLanjut = '<p>Telah ditindaklanjuti sebagian, namun dokumen bukti dukung masih memerlukan koreksi dan kelengkapan.</p>';
            }

            KkaTabulasi::query()->create([
                'kka_id' => $kka->id,
                'jenis_tabulasi' => 'Temuan',
                'bidang' => $bidang,
                'nomor' => sprintf('%02d', ($idx % 50) + 1),
                'tipe_temuan' => $tipeTemuan,
                'kode_temuan_id' => $kodeTemuan->id,
                'sub_kode_temuan_id' => $subKodeTemuan?->id,
                'nilai_temuan' => $nilaiTemuan,
                'uraian_temuan' => $uraianTemuan,
                'kriteria_id' => 1,
                'uraian_kriteria' => '<p>Peraturan Pemerintah Nomor 12 Tahun 2019 tentang Pengelolaan Keuangan Daerah</p>',
                'kode_sebab_id' => $kodeSebab?->id,
                'sub_kode_sebab_id' => $kodeSebab?->subKodes->first()?->id,
                'uraian_sebab' => $meta['sebab'],
                'kode_akibat_id' => $kodeAkibat?->id,
                'sub_kode_akibat_id' => $kodeAkibat?->subKodes->first()?->id,
                'uraian_akibat' => $meta['akibat'],
                'kode_rekomendasi_id' => $kodeRekomendasi?->id,
                'sub_kode_rekomendasi_id' => $kodeRekomendasi?->subKodes->first()?->id,
                'uraian_rekomendasi' => $meta['rekomendasi'],
                'auditor_id' => $assignedAuditor->id,
                'status' => 'Final',
                'status_tinjut' => $statusTinjut,
                'kode_tinjut_id' => $kodeTinjut?->id,
                'sub_kode_tinjut_id' => $kodeTinjut?->subKodes->first()?->id,
                'tindak_lanjut' => $tindakLanjut,
                'nilai_pengembalian' => $status === 'Selesai' ? $nilaiTemuan : null,
                'kesimpulan_tinjut' => $status === 'Selesai' ? '<p>Selesai sesuai rekomendasi</p>' : ($status === 'Koreksi' ? '<p>Perlu koreksi bukti</p>' : null),
                'alasan_tinjut' => null,
                'created_by' => $assignedAuditor->id,
            ]);
        }
    }
}

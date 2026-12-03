<?php

namespace Tests\Feature;

use App\Models\Kka;
use App\Models\KkaTabulasi;
use App\Models\Kode;
use App\Models\Pka;
use App\Models\Sprin;
use App\Models\StrukturPerangkatDaerah;
use App\Models\Tim;
use App\Models\User;
use Database\Seeders\KodeSeeder;
use Database\Seeders\KriteriaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnevTraceTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_on_trace(): void
    {
        $this->get('/trace_anev_data_temuan_dinas')->assertRedirect(route('login'));
        $this->get('/trace_anev_data_temuan_kecamatan')->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_view_trace_data_temuan(): void
    {
        $this->seed(KodeSeeder::class);
        $this->seed(KriteriaSeeder::class);
        $user = User::factory()->create(['role' => 'Super Admin']);

        $dinasSpd = StrukturPerangkatDaerah::query()->create([
            'nama_unit' => 'Dinas Perhubungan',
            'jenis_unit' => 'Dinas',
            'level' => 1,
            'provinsi' => 'Jawa Barat',
            'kabupaten_kota' => 'Kabupaten Majalengka',
        ]);

        $subSpd = StrukturPerangkatDaerah::query()->create([
            'parent_id' => $dinasSpd->id,
            'nama_unit' => 'Bidang Lalu Lintas',
            'jenis_unit' => 'Bidang',
            'level' => 2,
            'provinsi' => 'Jawa Barat',
            'kabupaten_kota' => 'Kabupaten Majalengka',
        ]);

        $timDinas = Tim::query()->create([
            'nama_tim' => 'Tim Dinas 1',
            'lingkup' => 'Dinas',
            'daltu_id' => $user->id,
            'dalnis_id' => $user->id,
            'ketua_tim_id' => $user->id,
            'created_by' => $user->id,
        ]);

        $sprinDinas = Sprin::query()->create([
            'no_sprin' => 'SPRIN/DINAS/2026/01',
            'no_surat_pemberitahuan' => 'SPT/DINAS/2026/01',
            'tgl_mulai' => '2026-03-03',
            'tgl_akhir' => '2026-03-04',
            'tahap' => '1',
            'sprin_tipe' => 'Dinas',
            'tim_id' => $timDinas->id,
            'struktur_perangkat_daerah_id' => $dinasSpd->id,
            'katim' => $user->id,
            'dalnis' => $user->id,
            'daltu' => $user->id,
            'approved_by_daltu_date' => now(),
            'created_by' => $user->id,
            'user_id' => $user->id,
        ]);

        $pkaOperasional = Pka::query()->create([
            'sprin_id' => $sprinDinas->id,
            'nomor_pka' => 'PKA/DINAS/2026/01',
            'tanggal' => '2026-03-03',
            'bidang' => 'Operasional',
            'jenis_audit' => 'Audit Kinerja',
            'sasaran_auditi' => 'Dinas Perhubungan',
            'anggaran' => 10000000,
            'status' => 'Final',
            'created_by' => $user->id,
        ]);

        $kkaOperasional = Kka::query()->create([
            'nomor_kka' => 'KKA/DINAS/2026/01',
            'pka_id' => $pkaOperasional->id,
            'struktur_perangkat_daerah_id' => $subSpd->id,
            'auditee_level' => 'Dinas',
            'dibuat_oleh_id' => $user->id,
            'direviu_oleh_id' => $user->id,
            'tanggal_dibuat' => '2026-03-03',
            'tanggal_direviu' => '2026-03-03',
            'tanggal_kka' => '2026-03-03',
            'tempat' => 'Majalengka',
            'status' => 'Final',
        ]);

        KkaTabulasi::query()->create([
            'kka_id' => $kkaOperasional->id,
            'jenis_tabulasi' => 'Temuan',
            'nomor' => '1',
            'tipe_temuan' => 'Baru',
            'uraian_temuan' => 'Temuan Operasional Uji Petik Kendaraan',
            'kriteria_id' => 1,
            'status_tinjut' => 'Selesai',
            'tindak_lanjut' => '<p>Sudah selesai</p>',
            'status' => 'Final',
            'nilai_temuan' => 5000000,
        ]);

        // Akses trace tanpa filter
        $response = $this->actingAs($user)->get('/trace_anev_data_temuan_dinas?tahap=1');
        $response->assertOk()
            ->assertSee('Trace Data Anev')
            ->assertSee('TRACE TEMUAN AUDIT')
            ->assertSee('Dinas Perhubungan')
            ->assertSee('Temuan Operasional Uji Petik Kendaraan')
            ->assertSee('Selesai');

        // Akses dengan filter satker
        $this->actingAs($user)->get('/trace_anev_data_temuan_dinas?tahap=1&satker=Dinas+Perhubungan')
            ->assertOk()
            ->assertSee('Temuan Operasional Uji Petik Kendaraan');

        // Akses dengan filter bidang
        $this->actingAs($user)->get('/trace_anev_data_temuan_dinas?tahap=1&bidang=OPERASIONAL')
            ->assertOk()
            ->assertSee('Temuan Operasional Uji Petik Kendaraan');

        // Akses dengan filter bidang berbeda -> kosong
        $this->actingAs($user)->get('/trace_anev_data_temuan_dinas?tahap=1&bidang=GARKEU')
            ->assertOk()
            ->assertSee('Tidak ada data temuan audit');

        $typeFiltered = $this->actingAs($user)->get('/trace_anev_data_temuan_dinas?tahap=1&tipe_temuan=Baru');
        $typeFiltered->assertOk();
        $this->assertCount(1, $typeFiltered->viewData('tabulasis'));
    }

    public function test_trace_filters_rows_by_kode_temuan_id_including_encoded_query_separator(): void
    {
        $this->seed(KodeSeeder::class);
        $this->seed(KriteriaSeeder::class);
        $user = User::factory()->create(['role' => 'Super Admin']);

        $dinasSpd = StrukturPerangkatDaerah::query()->create([
            'nama_unit' => 'Dinas Perhubungan',
            'jenis_unit' => 'Dinas',
            'level' => 1,
            'provinsi' => 'Jawa Barat',
            'kabupaten_kota' => 'Kabupaten Majalengka',
        ]);

        $timDinas = Tim::query()->create([
            'nama_tim' => 'Tim Dinas Kode Temuan',
            'lingkup' => 'Dinas',
            'daltu_id' => $user->id,
            'dalnis_id' => $user->id,
            'ketua_tim_id' => $user->id,
            'created_by' => $user->id,
        ]);

        $sprinDinas = Sprin::query()->create([
            'no_sprin' => 'SPRIN/DINAS/2026/KODE',
            'no_surat_pemberitahuan' => 'SPT/DINAS/2026/KODE',
            'tgl_mulai' => '2026-03-03',
            'tgl_akhir' => '2026-11-28',
            'tahap' => '1',
            'sprin_tipe' => 'Dinas',
            'tim_id' => $timDinas->id,
            'struktur_perangkat_daerah_id' => $dinasSpd->id,
            'katim' => $user->id,
            'dalnis' => $user->id,
            'daltu' => $user->id,
            'approved_by_daltu_date' => now(),
            'created_by' => $user->id,
            'user_id' => $user->id,
        ]);

        $pka = Pka::query()->create([
            'sprin_id' => $sprinDinas->id,
            'nomor_pka' => 'PKA/DINAS/2026/KODE',
            'tanggal' => '2026-03-03',
            'bidang' => 'Operasional',
            'jenis_audit' => 'Audit Kinerja',
            'sasaran_auditi' => 'Dinas Perhubungan',
            'anggaran' => 10000000,
            'status' => 'Final',
            'created_by' => $user->id,
        ]);

        $kka = Kka::query()->create([
            'nomor_kka' => 'KKA/DINAS/2026/KODE',
            'pka_id' => $pka->id,
            'struktur_perangkat_daerah_id' => $dinasSpd->id,
            'auditee_level' => 'Dinas',
            'dibuat_oleh_id' => $user->id,
            'direviu_oleh_id' => $user->id,
            'tanggal_dibuat' => '2026-03-03',
            'tanggal_direviu' => '2026-03-03',
            'tanggal_kka' => '2026-03-03',
            'tempat' => 'Majalengka',
            'status' => 'Final',
        ]);

        $temuan01 = Kode::query()->where('jenis', Kode::JENIS_TEMUAN)->where('kode', '01')->firstOrFail();
        $temuan02 = Kode::query()->where('jenis', Kode::JENIS_TEMUAN)->where('kode', '02')->firstOrFail();

        KkaTabulasi::query()->create([
            'kka_id' => $kka->id,
            'jenis_tabulasi' => 'Temuan',
            'nomor' => '1',
            'kode_temuan_id' => $temuan01->id,
            'uraian_temuan' => 'Temuan Kode 01',
            'status_tinjut' => 'Belum Ditinjut',
            'status' => 'Final',
        ]);

        KkaTabulasi::query()->create([
            'kka_id' => $kka->id,
            'jenis_tabulasi' => 'Temuan',
            'nomor' => '2',
            'kode_temuan_id' => $temuan02->id,
            'uraian_temuan' => 'Temuan Kode 02',
            'status_tinjut' => 'Belum Ditinjut',
            'status' => 'Final',
        ]);

        $response = $this->actingAs($user)->get('/trace_anev_data_temuan_dinas?tahap=1&kode_temuan_id='.$temuan01->id);

        $response->assertOk()
            ->assertViewHas('kodeTemuanDisplay', '01 - Kerugian Negara')
            ->assertSee('Temuan Kode 01')
            ->assertDontSee('Temuan Kode 02');
        $this->assertCount(1, $response->viewData('tabulasis'));

        $encodedSeparatorResponse = $this->actingAs($user)->get('/trace_anev_data_temuan_dinas?tahap=1&amp;kode_temuan_id='.$temuan01->id);

        $encodedSeparatorResponse->assertOk()
            ->assertSee('Temuan Kode 01')
            ->assertDontSee('Temuan Kode 02');
        $this->assertCount(1, $encodedSeparatorResponse->viewData('tabulasis'));
    }

    public function test_trace_kecamatan_filters_by_bidang_sdm_and_satker(): void
    {
        $this->seed(KodeSeeder::class);
        $this->seed(KriteriaSeeder::class);
        $user = User::factory()->create(['role' => 'Super Admin']);

        $kecSpd = StrukturPerangkatDaerah::query()->create([
            'nama_unit' => 'Kecamatan Bekri',
            'jenis_unit' => 'Kecamatan',
            'level' => 1,
            'provinsi' => 'Lampung',
            'kabupaten_kota' => 'Kabupaten Lampung Tengah',
        ]);

        $timKec = Tim::query()->create([
            'nama_tim' => 'Tim Audit Kecamatan Bekri',
            'lingkup' => 'Kecamatan',
            'daltu_id' => $user->id,
            'dalnis_id' => $user->id,
            'ketua_tim_id' => $user->id,
            'created_by' => $user->id,
        ]);

        $sprinKec = Sprin::query()->create([
            'no_sprin' => 'SPRIN/KEC/BK/2026/01',
            'no_surat_pemberitahuan' => 'SPT/KEC/BK/2026/01',
            'tgl_mulai' => '2026-03-03',
            'tgl_akhir' => '2026-11-28',
            'tahap' => '1',
            'sprin_tipe' => 'Kecamatan',
            'tim_id' => $timKec->id,
            'struktur_perangkat_daerah_id' => $kecSpd->id,
            'katim' => $user->id,
            'dalnis' => $user->id,
            'daltu' => $user->id,
            'approved_by_daltu_date' => now(),
            'created_by' => $user->id,
            'user_id' => $user->id,
        ]);

        $pkaSdm = Pka::query()->create([
            'sprin_id' => $sprinKec->id,
            'nomor_pka' => 'PKA/KEC/BK/2026/01',
            'tanggal' => '2026-03-05',
            'bidang' => 'Sumber Daya Manusia',
            'jenis_audit' => 'Audit Kinerja',
            'sasaran_auditi' => 'Kecamatan Bekri',
            'anggaran' => 15000000,
            'status' => 'Final',
            'created_by' => $user->id,
        ]);

        $kkaSdm = Kka::query()->create([
            'nomor_kka' => 'KKA/KEC/BK/2026/01',
            'pka_id' => $pkaSdm->id,
            'struktur_perangkat_daerah_id' => $kecSpd->id,
            'auditee_level' => 'Kecamatan',
            'dibuat_oleh_id' => $user->id,
            'direviu_oleh_id' => $user->id,
            'tanggal_dibuat' => '2026-05-07',
            'tanggal_direviu' => '2026-05-07',
            'tanggal_kka' => '2026-05-07',
            'tempat' => 'Lampung Tengah',
            'status' => 'Final',
        ]);

        KkaTabulasi::query()->create([
            'kka_id' => $kkaSdm->id,
            'jenis_tabulasi' => 'Temuan',
            'bidang' => 'Sumber Daya Manusia',
            'nomor' => '1',
            'uraian_temuan' => '<p>Temuan SDM Terkait Peta Jabatan di Kecamatan Bekri</p>',
            'kriteria_id' => 1,
            'status_tinjut' => 'Belum Ditinjut',
            'status' => 'Final',
            'nilai_temuan' => 35000000,
            'auditor_id' => $user->id,
        ]);

        // Filter /trace_anev_data_temuan_kecamatan?tahap=1&satker=Kecamatan+Bekri&bidang=Sumber+Daya+Manusia
        $response = $this->actingAs($user)->get('/trace_anev_data_temuan_kecamatan?tahap=1&satker=Kecamatan+Bekri&bidang=Sumber+Daya+Manusia');
        $response->assertOk()
            ->assertSee('Kecamatan Bekri')
            ->assertSee('Temuan SDM Terkait Peta Jabatan di Kecamatan Bekri')
            ->assertSee('BIDANG: Sumber Daya Manusia');

        // Fallback backward compatibility dengan singkatan /trace_anev_data_temuan_kecamatan?tahap=1&satker=Kecamatan+Bekri&bidang=SDM
        $responseAbbr = $this->actingAs($user)->get('/trace_anev_data_temuan_kecamatan?tahap=1&satker=Kecamatan+Bekri&bidang=SDM');
        $responseAbbr->assertOk()
            ->assertSee('Temuan SDM Terkait Peta Jabatan di Kecamatan Bekri')
            ->assertSee('Cetak')
            ->assertSee('target="_blank"', false);

        // Cetak / Print Tabulasi
        $printResponse = $this->actingAs($user)->get('/trace_anev_data_temuan_kecamatan/cetak?tahap=1&satker=Kecamatan+Bekri&bidang=Sumber+Daya+Manusia');
        $printResponse->assertOk()
            ->assertSee('PEMERINTAH KABUPATEN LAMPUNG TENGAH')
            ->assertSee('INSPEKTORAT DAERAH')
            ->assertSee('logo_lampung.png')
            ->assertSee('TABULASI TEMUAN HASIL PELAKSANAAN AUDIT TAHAP 1')
            ->assertSee('KECAMATAN BEKRI')
            ->assertSee('SUMBER DAYA MANUSIA')
            ->assertSee('Temuan SDM Terkait Peta Jabatan di Kecamatan Bekri')
            ->assertDontSee('<p>')
            ->assertDontSee('&lt;p&gt;', false)
            ->assertSee('Rp 35.000.000')
            ->assertSee('KODE TEMUAN')
            ->assertSee('NILAI TEMUAN')
            ->assertSee('KRITERIA')
            ->assertSee('SEBAB')
            ->assertSee('AKIBAT')
            ->assertSee('REKOMENDASI');
    }
}

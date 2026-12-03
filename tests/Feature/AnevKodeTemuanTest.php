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
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnevKodeTemuanTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('anev.dinas.kode-temuan'))->assertRedirect(route('login'));
        $this->get(route('anev.kecamatan.kode-temuan'))->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_view_and_filter_anev_per_kode_temuan(): void
    {
        $this->seed(KodeSeeder::class);
        $user = User::factory()->create(['role' => 'Super Admin']);

        $satker = StrukturPerangkatDaerah::query()->create([
            'nama_unit' => 'Dinas Perhubungan',
            'jenis_unit' => 'Dinas',
            'level' => 1,
            'provinsi' => 'Jawa Barat',
            'kabupaten_kota' => 'Kabupaten Majalengka',
        ]);

        $tim = Tim::query()->create([
            'nama_tim' => 'Tim Dinas 1',
            'lingkup' => 'Dinas',
            'daltu_id' => $user->id,
            'dalnis_id' => $user->id,
            'ketua_tim_id' => $user->id,
            'created_by' => $user->id,
        ]);

        $sprin = Sprin::query()->create([
            'no_sprin' => 'SPRIN/DINAS/2026/01',
            'no_surat_pemberitahuan' => 'SPT/DINAS/2026/01',
            'tgl_mulai' => '2026-03-03',
            'tgl_akhir' => '2026-03-04',
            'tahap' => '1',
            'sprin_tipe' => 'Dinas',
            'tim_id' => $tim->id,
            'struktur_perangkat_daerah_id' => $satker->id,
            'katim' => $user->id,
            'dalnis' => $user->id,
            'daltu' => $user->id,
            'approved_by_daltu_date' => now(),
            'created_by' => $user->id,
            'user_id' => $user->id,
        ]);

        $pka = Pka::query()->create([
            'sprin_id' => $sprin->id,
            'nomor_pka' => 'PKA/DINAS/2026/01',
            'tanggal' => '2026-03-03',
            'bidang' => 'Operasional',
            'jenis_audit' => 'Audit Kinerja',
            'sasaran_auditi' => 'Dinas Perhubungan',
            'anggaran' => 10000000,
            'status' => 'Final',
            'created_by' => $user->id,
        ]);

        $kka = Kka::query()->create([
            'nomor_kka' => 'KKA/DINAS/2026/01',
            'pka_id' => $pka->id,
            'struktur_perangkat_daerah_id' => $satker->id,
            'auditee_level' => 'Wilayah',
            'dibuat_oleh_id' => $user->id,
            'direviu_oleh_id' => $user->id,
            'tanggal_dibuat' => '2026-03-03',
            'tanggal_direviu' => '2026-03-03',
            'tanggal_kka' => '2026-03-03',
            'tempat' => 'Majalengka',
            'status' => 'Final',
        ]);

        $kodeTemuan = Kode::query()
            ->where('jenis', Kode::JENIS_TEMUAN)
            ->where('kode', '01')
            ->firstOrFail();

        KkaTabulasi::query()->create([
            'kka_id' => $kka->id,
            'jenis_tabulasi' => 'Temuan',
            'nomor' => '1',
            'kode_temuan_id' => $kodeTemuan->id,
            'uraian_temuan' => 'Temuan Kerugian Negara',
            'status_tinjut' => 'Belum Ditinjut',
            'status' => 'Final',
        ]);

        $page = $this->actingAs($user)->get(route('anev.dinas.kode-temuan', ['tahap' => 1]));
        $page->assertOk()
            ->assertSee('Anev Per Kode Temuan')
            ->assertSee('KODE TEMUAN')
            ->assertSee('DESKRIPSI KODE TEMUAN')
            ->assertSee('JUMLAH TEMUAN')
            ->assertSee('Data Table')
            ->assertSee('Grafik')
            ->assertSee('GRAFIK JUMLAH TEMUAN PER KODE')
            ->assertSee('chartData', false);

        $chartData = $page->viewData('chartData');
        $this->assertCount(10, $chartData);
        $this->assertSame('01', $chartData[0]['kode']);
        $this->assertSame(1, $chartData[0]['jumlah']);
        $this->assertSame('10', $chartData[9]['kode']);

        $tableConfig = $page->viewData('tableConfig');
        $this->assertSame(['tahap' => '1'], $tableConfig['filters']);
        $this->assertStringNotContainsString('?', $tableConfig['indexUrl']);

        $filteredPage = $this->actingAs($user)->get(route('anev.dinas.kode-temuan', [
            'tahap' => 1,
            'dari' => '2026-03-01',
            'sampai' => '2026-03-03',
        ]));

        $filteredPage->assertOk()
            ->assertSee('Filter Data')
            ->assertSee('value="2026-03-01"', false)
            ->assertSee('value="2026-03-03"', false);

        $this->assertSame([
            'tahap' => '1',
            'dari' => '2026-03-01',
            'sampai' => '2026-03-03',
        ], $filteredPage->viewData('tableConfig')['filters']);

        $dataTable = $this->actingAs($user)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->getJson(route('anev.dinas.kode-temuan', ['tahap' => 1]));

        $dataTable->assertOk();
        $row = collect($dataTable->json('data'))->firstWhere('id', $kodeTemuan->id);

        $this->assertNotNull($row);
        $this->assertSame(1, (int) $row['temuan_count']);
        $this->assertStringContainsString('kode_temuan_id='.$kodeTemuan->id, $row['trace_url']);

        $filteredDataTable = $this->actingAs($user)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->getJson(route('anev.dinas.kode-temuan', [
                'tahap' => 1,
                'dari' => '2026-03-04',
                'sampai' => '2026-03-05',
            ]));

        $filteredDataTable->assertOk();
        $filteredRow = collect($filteredDataTable->json('data'))->firstWhere('id', $kodeTemuan->id);
        $this->assertNotNull($filteredRow);
        $this->assertSame(0, (int) $filteredRow['temuan_count']);

        $trace = $this->actingAs($user)->get($row['trace_url']);
        $trace->assertOk()->assertSee('KODE TEMUAN: 01 - Kerugian Negara');
        $this->assertCount(1, $trace->viewData('tabulasis'));
        $this->assertSame($kodeTemuan->id, $trace->viewData('kodeTemuanFilter'));

    }
}

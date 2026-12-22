<?php

namespace Tests\Feature;

use App\Models\Kamar;
use App\Models\Pelanggaran;
use App\Models\PelanggaranSantri;
use App\Models\RayonKamar;
use App\Models\Santri;
use App\Models\TahunAkademik;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class BugFixTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs($this->admin = User::factory()->create(['role' => 'pusat']));
    }

    private function kamar(string $rayon = 'A'): Kamar
    {
        return Kamar::create(['rayon_kamar_id' => RayonKamar::create(['nama' => $rayon])->id, 'jumlah_kamar' => 5]);
    }

    private function santriData(Kamar $kamar, int $nomor): array
    {
        return ['kamar_id' => $kamar->id, 'nomor_kamar' => $nomor, 'nama' => 'Santri Uji', 'alamat' => 'x', 'tempat_lahir' => 'x', 'tanggal_lahir' => '2010-01-01'];
    }

    public function test_academic_year_edit_changes_both_semesters(): void
    {
        $this->post('/tahun/akademik/store', ['tahun' => 2026]);
        $id = TahunAkademik::first()->id;

        $this->put("/tahun/akademik/{$id}/update", ['tahun' => 2027])->assertSessionHasNoErrors();

        $this->assertSame(2, TahunAkademik::where('tahun', 2027)->count());
    }

    public function test_academic_year_cannot_be_duplicated(): void
    {
        $this->post('/tahun/akademik/store', ['tahun' => 2026]);
        $this->post('/tahun/akademik/store', ['tahun' => 2026])->assertSessionHasErrors('tahun');

        $this->assertSame(2, TahunAkademik::count());
    }

    public function test_kamar_cannot_be_moved_to_a_taken_rayon(): void
    {
        $a = $this->kamar('A');
        $b = $this->kamar('B');

        $this->put("/kamar/{$a->id}/update", ['rayon_kamar_id' => $b->rayon_kamar_id, 'jumlah_kamar' => 5])
            ->assertSessionHasErrors('rayon_kamar_id');
        $this->put("/kamar/{$a->id}/update", ['rayon_kamar_id' => $a->rayon_kamar_id, 'jumlah_kamar' => 8])
            ->assertSessionHasNoErrors();
    }

    public function test_room_number_is_limited_to_the_room_count(): void
    {
        $kamar = $this->kamar();

        $this->post('/santri/store', $this->santriData($kamar, 6))->assertSessionHasErrors('nomor_kamar');
        $this->post('/santri/store', $this->santriData($kamar, 5))->assertSessionHasNoErrors();
        $this->assertSame(1, Santri::count());
    }

    public function test_blank_password_keeps_the_old_one(): void
    {
        $this->put("/user/{$this->admin->id}/update", ['name' => 'Baru', 'email' => $this->admin->email, 'password' => '', 'role' => 'pusat'])
            ->assertSessionHasNoErrors();

        $this->assertSame('Baru', $this->admin->fresh()->name);
        $this->assertTrue(Hash::check('password', $this->admin->fresh()->password));
    }

    public function test_admin_cannot_change_own_role(): void
    {
        $this->put("/user/{$this->admin->id}/update", ['name' => 'x', 'email' => $this->admin->email, 'role' => 'diniyah']);

        $this->assertSame('pusat', $this->admin->fresh()->role);
    }

    public function test_monthly_chart_sums_violations(): void
    {
        $santri = Santri::create($this->santriData($this->kamar(), 1));
        $pelanggaran = Pelanggaran::create(['nama' => 'Terlambat']);
        foreach ([2, 3] as $jumlah) {
            PelanggaranSantri::create(['santri_id' => $santri->id, 'pelanggaran_id' => $pelanggaran->id, 'jumlah' => $jumlah]);
        }

        $this->getJson('/pelanggaranBulanan')->assertOk()->assertJsonPath((string) now()->month, 5);
    }

    public function test_duplicate_rayon_name_is_a_validation_error(): void
    {
        $rayon = RayonKamar::create(['nama' => 'A']);

        $this->post('/rayon-kamar/store', ['nama' => 'A'])->assertSessionHasErrors('nama');
        $this->put("/rayon-kamar/{$rayon->id}/update", ['nama' => 'A'])->assertSessionHasNoErrors();
    }
}

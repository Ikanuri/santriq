<?php

namespace Tests\Feature;

use App\Models\Absensi;
use App\Models\IzinSantri;
use App\Models\Kamar;
use App\Models\Pelanggaran;
use App\Models\PelanggaranSantri;
use App\Models\RayonKamar;
use App\Models\Santri;
use App\Models\SuratIzin;
use App\Models\TahunAkademik;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class MainFlowTest extends TestCase
{
    use RefreshDatabase;

    private function loginAsAdmin(): User
    {
        $this->actingAs($admin = User::factory()->create(['role' => 'pusat']));

        return $admin;
    }

    private function santri(): Santri
    {
        $kamar = Kamar::create(['rayon_kamar_id' => RayonKamar::create(['nama' => 'A'])->id, 'jumlah_kamar' => 5]);

        return Santri::create(['kamar_id' => $kamar->id, 'nomor_kamar' => 1, 'nama' => 'Santri Uji', 'alamat' => 'x', 'tempat_lahir' => 'x', 'tanggal_lahir' => '2010-01-01']);
    }

    public function test_guest_is_sent_to_login(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/home')->assertRedirect('/login');
        $this->get('/login')->assertOk();
    }

    public function test_login_and_logout(): void
    {
        $user = User::factory()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('home');
        $this->assertAuthenticatedAs($user);

        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_master_data_can_be_created_updated_and_deleted(): void
    {
        $this->loginAsAdmin();

        foreach ([
            ['/rayon-kamar', RayonKamar::class, 'Rayon Satu', 'Rayon Dua'],
            ['/pelanggaran', Pelanggaran::class, 'Terlambat', 'Membolos'],
            ['/surat', SuratIzin::class, 'Izin Pulang', 'Izin Sakit'],
        ] as [$url, $model, $first, $second]) {
            $this->post("$url/store", ['nama' => $first])->assertSessionHas('success');
            $id = $model::where('nama', $first)->value('id');

            $this->put("$url/$id/update", ['nama' => $second])->assertSessionHas('success');
            $this->assertSame($second, $model::find($id)->nama);
            $this->get($url)->assertOk()->assertSee($second);

            $this->delete("$url/$id/destroy")->assertSessionHas('success');
            $this->assertNull($model::find($id));
        }
    }

    public function test_kamar_and_santri_flow(): void
    {
        $this->loginAsAdmin();
        $rayon = RayonKamar::create(['nama' => 'A']);

        $this->post('/kamar/store', ['rayon_kamar_id' => $rayon->id, 'jumlah_kamar' => 5])->assertSessionHas('success');
        $kamar = Kamar::sole();

        $data = ['kamar_id' => $kamar->id, 'nomor_kamar' => 2, 'nama' => 'Santri Uji', 'alamat' => 'x', 'tempat_lahir' => 'x', 'tanggal_lahir' => '2010-01-01'];
        $this->post('/santri/store', $data)->assertSessionHas('success');
        $santri = Santri::sole();

        $this->put("/santri/{$santri->id}/update", ['nama' => 'Santri Baru'] + $data)->assertSessionHas('success');
        $this->get('/santri')->assertOk()->assertSee('Santri Baru');

        $this->delete("/santri/{$santri->id}/destroy")->assertSessionHas('success');
        $this->delete("/kamar/{$kamar->id}/destroy")->assertSessionHas('success');
        $this->assertDatabaseEmpty('santris');
        $this->assertDatabaseEmpty('kamars');
    }

    public function test_academic_year_activation_and_deletion(): void
    {
        $this->loginAsAdmin();
        $this->post('/tahun/akademik/store', ['tahun' => 2026])->assertSessionHas('success');
        [$ganjil, $genap] = TahunAkademik::orderBy('id')->get()->all();

        $this->get("/tahun/akademik/aktif/{$ganjil->id}")->assertSessionHas('success');
        $this->assertTrue((bool) $ganjil->fresh()->status);

        // Hanya satu semester yang boleh aktif.
        TahunAkademik::create(['tahun' => 2027, 'semester' => 'Ganjil']);
        TahunAkademik::create(['tahun' => 2027, 'semester' => 'Genap']);
        $lain = TahunAkademik::where('tahun', 2027)->first();
        $this->get("/tahun/akademik/aktif/{$lain->id}")->assertSessionHas('error');

        $this->delete("/tahun/akademik/{$genap->id}/destroy")->assertSessionHas('success');
        $this->assertSame(0, TahunAkademik::where('tahun', 2026)->count());
    }

    public static function departments(): array
    {
        return [['diniyah', 'Diniyah'], ['pengajian', 'Pengajian']];
    }

    #[DataProvider('departments')]
    public function test_attendance_flow(string $role, string $departemen): void
    {
        $santri = $this->santri();
        $this->actingAs(User::factory()->create(['role' => $role]));
        $data = ['santri_id' => $santri->id, 'jml_alpha' => 1, 'jml_sakit' => 0, 'jml_izin' => 0, 'jml_hadir' => 10];

        // Tanpa tahun akademik aktif, pengguna mendapat pesan gagal, bukan dump error.
        $this->post("/absensi/$role/store", $data)->assertSessionHas('error');

        TahunAkademik::create(['tahun' => 2025, 'semester' => 'Genap']);
        $aktif = TahunAkademik::create(['tahun' => 2026, 'semester' => 'Ganjil', 'status' => true]);
        $this->post("/absensi/$role/store", $data)->assertSessionHas('success');
        $absensi = Absensi::sole();
        $this->assertSame($aktif->id, (int) $absensi->tahun_akademik_id);
        $this->assertSame($departemen, $absensi->departemen);

        $this->put("/absensi/$role/{$absensi->id}/update", ['jml_hadir' => 12] + $data)->assertSessionHas('success');
        $this->assertEquals(12, $absensi->fresh()->jml_hadir);
        $this->get("/absensi/$role")->assertOk()->assertSee('Santri Uji');

        $this->delete("/absensi/$role/{$absensi->id}/destroy")->assertSessionHas('success');
        $this->assertDatabaseEmpty('absensis');
    }

    public function test_violation_and_leave_permit_flow(): void
    {
        $santri = $this->santri();
        $pelanggaran = Pelanggaran::create(['nama' => 'Terlambat']);
        $surat = SuratIzin::create(['nama' => 'Izin Pulang']);
        $this->actingAs(User::factory()->create(['role' => 'kamtib']));

        $data = ['santri_id' => $santri->id, 'pelanggaran_id' => $pelanggaran->id, 'jumlah' => 2];
        $this->post('/pelanggaran/santri/store', $data)->assertSessionHas('success');
        $catatan = PelanggaranSantri::sole();
        $this->put("/pelanggaran/santri/{$catatan->id}/update", ['jumlah' => 3] + $data)->assertSessionHas('success');
        $this->get('/pelanggaran/santri')->assertOk()->assertSee('Santri Uji');
        $this->get('/home')->assertOk()->assertSee('Santri Uji');
        $this->delete("/pelanggaran/santri/{$catatan->id}/destroy")->assertSessionHas('success');

        $izin = ['santri_id' => $santri->id, 'surat_izin_id' => $surat->id, 'alasan' => 'Acara keluarga', 'tanggal_keluar' => '2026-12-20', 'tanggal_kembali' => '2026-12-21'];
        $this->post('/izin/santri/store', $izin)->assertSessionHas('success');
        $record = IzinSantri::sole();
        $this->put("/izin/santri/{$record->id}/update", ['alasan' => 'Berobat'] + $izin)->assertSessionHas('success');
        $this->get('/izin/santri')->assertOk()->assertSee('Berobat');
        $this->delete("/izin/santri/{$record->id}/destroy")->assertSessionHas('success');
    }

    public function test_admin_can_manage_users(): void
    {
        $this->loginAsAdmin();

        $this->post('/user/store', ['name' => 'Staf', 'email' => 'staf@contoh.test', 'password' => '12345678', 'role' => 'kamtib'])->assertSessionHas('success');
        $staf = User::where('email', 'staf@contoh.test')->sole();

        $this->put("/user/{$staf->id}/update", ['name' => 'Staf', 'email' => $staf->email, 'role' => 'diniyah'])->assertSessionHas('success');
        $this->assertSame('diniyah', $staf->fresh()->role);

        $this->delete("/user/{$staf->id}/destroy")->assertSessionHas('success');
        $this->assertNull($staf->fresh());
    }

    public function test_seeder_creates_an_admin_without_a_default_password(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->post('/login', ['email' => 'admin@admin.com', 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertSame(9, RayonKamar::count());
    }
}

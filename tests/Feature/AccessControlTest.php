<?php

namespace Tests\Feature;

use App\Models\Absensi;
use App\Models\Kamar;
use App\Models\RayonKamar;
use App\Models\Santri;
use App\Models\TahunAkademik;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AccessControlTest extends TestCase
{
    use RefreshDatabase;

    private const PAGES = [
        '/home', '/rayon-kamar', '/kamar', '/santri', '/pelanggaran', '/surat', '/tahun/akademik', '/user',
        '/absensi/diniyah', '/absensi/pengajian', '/pelanggaran/santri', '/izin/santri',
    ];

    public static function roles(): array
    {
        return [
            'pusat' => ['pusat', self::PAGES],
            'diniyah' => ['diniyah', ['/home', '/absensi/diniyah']],
            'pengajian' => ['pengajian', ['/home', '/absensi/pengajian']],
            'kamtib' => ['kamtib', ['/home', '/absensi/diniyah', '/absensi/pengajian', '/pelanggaran/santri', '/izin/santri']],
        ];
    }

    #[DataProvider('roles')]
    public function test_each_role_only_opens_its_own_pages(string $role, array $allowed): void
    {
        $this->actingAs(User::factory()->create(['role' => $role]));

        foreach (self::PAGES as $page) {
            $this->get($page)->assertStatus(in_array($page, $allowed) ? 200 : 403);
        }
    }

    #[DataProvider('roles')]
    public function test_master_menu_heading_is_only_shown_to_pusat(string $role, array $allowed): void
    {
        $response = $this->actingAs(User::factory()->create(['role' => $role]))->get('/home');

        $role === 'pusat' ? $response->assertSee('t-master') : $response->assertDontSee('t-master');
    }

    public function test_non_admin_cannot_create_users(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'pengajian']))
            ->post('/user/store', ['name' => 'x', 'email' => 'x@x.id', 'password' => '12345678', 'role' => 'pusat'])
            ->assertForbidden();

        $this->assertDatabaseMissing('users', ['email' => 'x@x.id']);
    }

    public function test_attendance_of_another_department_cannot_be_changed(): void
    {
        $rayon = RayonKamar::create(['nama' => 'A']);
        $kamar = Kamar::create(['rayon_kamar_id' => $rayon->id, 'jumlah_kamar' => 5]);
        $santri = Santri::create(['kamar_id' => $kamar->id, 'nomor_kamar' => 1, 'nama' => 'Santri Uji', 'alamat' => 'x', 'tempat_lahir' => 'x', 'tanggal_lahir' => '2010-01-01']);
        $tahun = TahunAkademik::create(['tahun' => 2026, 'semester' => 'Ganjil']);
        $absensi = Absensi::create(['santri_id' => $santri->id, 'tahun_akademik_id' => $tahun->id, 'departemen' => 'Pengajian']);

        $this->actingAs(User::factory()->create(['role' => 'diniyah']))
            ->delete("/absensi/diniyah/{$absensi->id}/destroy")
            ->assertNotFound();

        $this->assertModelExists($absensi);
    }

    public function test_login_is_blocked_after_five_failures(): void
    {
        $user = User::factory()->create();

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $user->email, 'password' => 'salah']);
        }

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->travel(61)->seconds();
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('home');
        $this->assertAuthenticatedAs($user);
    }
}

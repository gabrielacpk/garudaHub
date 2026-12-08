<?php

namespace Tests\Feature;

use App\Models\Bid;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class GarudaHubTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_populates_users_projects_bids_and_eloquent_relations(): void
    {
        $this->seed();

        $this->assertDatabaseCount('users', 8);
        $this->assertDatabaseCount('projects', 8);
        $this->assertDatabaseCount('bids', 15);

        $budi = User::where('email', 'budi@example.com')->firstOrFail();
        $this->assertTrue($budi->isKlien());
        $this->assertCount(3, $budi->projects);

        $dewi = User::where('email', 'dewi@example.com')->firstOrFail();
        $this->assertTrue($dewi->isDeveloper());
        $this->assertCount(4, $dewi->bids);

        $closedProject = Project::findOrFail(3);
        $this->assertSame('ditutup', $closedProject->status);
        $this->assertSame('Siti Rahayu', $closedProject->client->nama);
        $this->assertNotNull($closedProject->winnerBid);
        $this->assertSame('Eko Prasetyo', $closedProject->winnerBid->developer->nama);
    }

    public function test_home_displays_projects_rupiah_format_header_color_and_search_filter(): void
    {
        $this->seed();

        $home = $this->get('/');
        $home->assertOk()
            ->assertSee('#7a1020')
            ->assertSee('Daftar Proyek')
            ->assertSee('Website Toko Batik Online')
            ->assertSee('Rp 5.000.000 - Rp 10.000.000')
            ->assertSee('3 penawaran');

        $searchTitle = $this->get('/?q=Batik');
        $searchTitle->assertOk()
            ->assertSee('Website Toko Batik Online')
            ->assertDontSee('Aplikasi Kasir Android');

        $searchCategory = $this->get('/?q=Mobile');
        $searchCategory->assertOk()
            ->assertSee('Aplikasi Kasir Android')
            ->assertDontSee('Website Toko Batik Online');
    }

    public function test_user_can_register_login_and_logout(): void
    {
        $this->seed();

        // Admin role cannot be self-registered
        $badRegister = $this->post('/register', [
            'nama' => 'Hacker',
            'email' => 'hacker@example.com',
            'password' => 'secret123',
            'role' => 'admin',
        ]);
        $badRegister->assertSessionHasErrors('role');

        $register = $this->post('/register', [
            'nama' => 'Rina Sari',
            'email' => 'rina@example.com',
            'password' => 'secret123',
            'role' => 'klien',
        ]);
        $register->assertRedirect(route('login'));
        $this->assertDatabaseHas('users', [
            'email' => 'rina@example.com',
            'role' => 'klien',
        ]);

        $login = $this->post('/login', [
            'email' => 'rina@example.com',
            'password' => 'secret123',
        ]);
        $login->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();

        $logout = $this->post('/logout');
        $logout->assertRedirect(route('projects.index'));
        $this->assertGuest();
    }

    public function test_klien_can_create_project_and_see_it_on_dashboard(): void
    {
        $this->seed();

        $klien = User::where('email', 'budi@example.com')->firstOrFail();
        $developer = User::where('email', 'dewi@example.com')->firstOrFail();

        $this->actingAs($developer)
            ->get(route('projects.create'))
            ->assertForbidden();

        $response = $this->actingAs($klien)->post(route('projects.store'), [
            'judul' => 'Portal Akademik Kampus',
            'kategori' => 'Web',
            'budget_min' => 10000000,
            'budget_max' => 20000000,
            'batas_lelang' => now()->addDays(30)->toDateString(),
            'deskripsi' => 'Sistem informasi nilai dan KRS mahasiswa berbasis Laravel.',
        ]);

        $response->assertRedirect(route('projects.index'));
        $this->assertDatabaseHas('projects', [
            'client_id' => $klien->id,
            'judul' => 'Portal Akademik Kampus',
            'status' => 'terbuka',
        ]);

        $this->actingAs($klien)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Portal Akademik Kampus');
    }

    public function test_developer_can_submit_single_bid_and_owner_can_pick_winner(): void
    {
        $this->seed();

        $owner = User::where('email', 'siti@example.com')->firstOrFail();
        $otherClient = User::where('email', 'budi@example.com')->firstOrFail();
        // Gilang (id 8) has not bid on project 1 yet (project 1 is owned by Budi, let's use project 8 owned by Siti)
        $developer = User::where('email', 'gilang@example.com')->firstOrFail();
        $project = Project::findOrFail(8);

        $this->actingAs($developer)->post(route('bids.store', $project), [
            'harga' => 2200000,
            'durasi' => 14,
            'proposal' => 'Siap mengerjakan landing page responsif dalam 2 minggu.',
        ])->assertRedirect(route('projects.show', $project));

        $this->assertDatabaseHas('bids', [
            'project_id' => $project->id,
            'developer_id' => $developer->id,
            'harga' => 2200000,
            'is_winner' => 0,
        ]);

        // Second bid by the same developer on the same project is rejected
        $this->actingAs($developer)->post(route('bids.store', $project), [
            'harga' => 2100000,
            'durasi' => 10,
            'proposal' => 'Penawaran kedua.',
        ])->assertSessionHas('err');

        $this->assertSame(1, Bid::where('project_id', $project->id)->where('developer_id', $developer->id)->count());

        $bid = Bid::where('project_id', $project->id)->where('developer_id', $developer->id)->firstOrFail();

        // Non-owner cannot pick winner
        $this->actingAs($otherClient)
            ->post(route('bids.winner', [$project, $bid]))
            ->assertForbidden();

        // Owner picks winner and project closes
        $this->actingAs($owner)
            ->post(route('bids.winner', [$project, $bid]))
            ->assertRedirect(route('projects.show', $project));

        $this->assertTrue($bid->fresh()->is_winner);
        $this->assertSame('ditutup', $project->fresh()->status);

        // Developer sees Pemenang on dashboard
        $this->actingAs($developer)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Landing Page Event Kampus')
            ->assertSee('Pemenang');
    }

    public function test_admin_can_manage_project_status_and_users(): void
    {
        $this->seed();

        $admin = User::where('email', 'admin@example.com')->firstOrFail();
        $klien = User::where('email', 'budi@example.com')->firstOrFail();
        $project = Project::findOrFail(1);

        $this->actingAs($klien)
            ->get(route('admin.index'))
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(route('admin.index'))
            ->assertOk()
            ->assertSee('Panel Admin — Kelola Proyek')
            ->assertSee('Kelola Pengguna');

        $this->actingAs($admin)
            ->post(route('admin.projects.status', $project), ['status' => 'ditutup'])
            ->assertRedirect(route('admin.index'));

        $this->assertSame('ditutup', $project->fresh()->status);

        $targetUser = User::create([
            'nama' => 'Akun Uji',
            'email' => 'uji@example.com',
            'password' => Hash::make('password123'),
            'role' => 'klien',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.users.role', $targetUser), ['role' => 'developer'])
            ->assertRedirect(route('admin.index'));

        $this->assertSame('developer', $targetUser->fresh()->role);

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $targetUser))
            ->assertRedirect(route('admin.index'));

        $this->assertDatabaseMissing('users', ['id' => $targetUser->id]);
    }
}

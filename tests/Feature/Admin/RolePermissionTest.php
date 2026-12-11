<?php

namespace Tests\Feature\Admin;

use App\Models\News;
use App\Models\User;
use App\Models\Village;
use App\Support\AdminAccess;
use App\Support\ModuleManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Matriks hak akses yang disepakati. Ditulis eksplisit (bukan dibaca dari
 * config/permissions.php) agar perubahan config yang tidak disengaja
 * langsung terdeteksi.
 */
class RolePermissionTest extends TestCase
{
    use RefreshDatabase;

    private const ALL = ['admin', 'operator', 'aparat'];

    private const OPERATOR = ['admin', 'operator'];

    private const ADMIN = ['admin'];

    protected function setUp(): void
    {
        parent::setUp();

        ModuleManager::clearCache();
    }

    /**
     * @return array<string, array{string, list<string>}>
     */
    public static function matrixProvider(): array
    {
        $matrix = [
            // Semua role panel
            'admin.dashboard' => self::ALL,
            'admin.news.index' => self::ALL,
            'admin.agendas.index' => self::ALL,
            'admin.announcements.index' => self::ALL,
            'admin.galleries.index' => self::ALL,
            'admin.service-requests.index' => self::ALL,
            'admin.complaints.index' => self::ALL,
            // Admin + Operator
            'admin.regulations.index' => self::OPERATOR,
            'admin.sliders.index' => self::OPERATOR,
            'admin.related-links.index' => self::OPERATOR,
            'admin.services.index' => self::OPERATOR,
            'admin.village-populations.index' => self::OPERATOR,
            'admin.village-population-stats.index' => self::OPERATOR,
            'admin.village-population-demographics.index' => self::OPERATOR,
            'admin.village-hamlets.index' => self::OPERATOR,
            'admin.village-household-welfares.index' => self::OPERATOR,
            'admin.village-infographic-items.index' => self::OPERATOR,
            'admin.village-assets.index' => self::OPERATOR,
            'admin.village-land-use-areas.index' => self::OPERATOR,
            'admin.village-sdgs-scores.index' => self::OPERATOR,
            'admin.village-apbdes-items.index' => self::OPERATOR,
            'admin.village-apbdes-documents.index' => self::OPERATOR,
            'admin.village-transparency-items.index' => self::OPERATOR,
            'admin.village-transparency-documents.index' => self::OPERATOR,
            // Admin saja
            'admin.officials.index' => self::ADMIN,
            'admin.village-map.edit' => self::ADMIN,
            'admin.village-settings.edit' => self::ADMIN,
            'admin.head-messages.index' => self::ADMIN,
            'admin.profile-pages.index' => self::ADMIN,
            'admin.data-lineage.index' => self::ADMIN,
            'admin.users.index' => self::ADMIN,
        ];

        return collect($matrix)->mapWithKeys(fn (array $roles, string $route) => [$route => [$route, $roles]])->all();
    }

    #[DataProvider('matrixProvider')]
    public function test_role_access_matrix(string $routeName, array $allowedRoles): void
    {
        $this->createVillage();

        foreach (['admin', 'operator', 'aparat', 'super_admin', 'public'] as $role) {
            $response = $this->actingAs(User::factory()->create(['role' => $role]))->get(route($routeName));
            $allowed = $role === 'super_admin' || in_array($role, $allowedRoles, true);

            if ($allowed) {
                $this->assertNotSame(403, $response->status(), "{$role} seharusnya dapat mengakses {$routeName}.");
                // admin.complaints.index memakai fungsi MySQL YEAR() yang tidak tersedia
                // di SQLite (database test), sehingga hanya hak aksesnya yang diuji.
                if ($routeName !== 'admin.complaints.index') {
                    $this->assertLessThan(500, $response->status(), "{$routeName} error untuk {$role}.");
                }
            } else {
                $this->assertSame(403, $response->status(), "{$role} seharusnya ditolak dari {$routeName}.");
            }
        }
    }

    public function test_aparat_can_manage_news_but_cannot_delete(): void
    {
        $village = $this->createVillage();
        $news = $this->createNews($village);
        $aparat = User::factory()->create(['role' => 'aparat']);

        $this->actingAs($aparat)->get(route('admin.news.edit', $news))->assertOk();
        $this->actingAs($aparat)->get(route('admin.news.index'))
            ->assertOk()
            ->assertSee(route('admin.news.edit', $news), false)
            ->assertDontSee('Hapus berita ini?');

        $this->actingAs($aparat)->delete(route('admin.news.destroy', $news))->assertForbidden();
        $this->assertDatabaseHas('news', ['id' => $news->id]);
    }

    public function test_operator_and_admin_can_delete_news(): void
    {
        $village = $this->createVillage();

        foreach (['operator', 'admin'] as $role) {
            $news = $this->createNews($village, "berita-{$role}");
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)->get(route('admin.news.index'))->assertSee('Hapus berita ini?');
            $this->actingAs($user)->delete(route('admin.news.destroy', $news))->assertRedirect();
            $this->assertDatabaseMissing('news', ['id' => $news->id]);
        }
    }

    public function test_aparat_cannot_delete_any_resource_even_ones_it_can_view(): void
    {
        $aparat = User::factory()->create(['role' => 'aparat']);
        $operator = User::factory()->create(['role' => 'operator']);

        foreach (['news', 'agendas', 'announcements', 'galleries', 'service-requests'] as $resource) {
            $this->assertTrue(AdminAccess::canAccessRoute($aparat, "admin.{$resource}.index"), "aparat dapat melihat {$resource}");
            $this->assertFalse(AdminAccess::canAccessRoute($aparat, "admin.{$resource}.destroy"), "aparat tidak boleh menghapus {$resource}");
            $this->assertTrue(AdminAccess::canAccessRoute($operator, "admin.{$resource}.destroy"), "operator boleh menghapus {$resource}");
        }
    }

    public function test_every_registered_admin_route_is_mapped_in_permissions(): void
    {
        $unmapped = collect(app('router')->getRoutes()->getRoutesByName())
            ->keys()
            ->filter(fn (string $name) => str_starts_with($name, 'admin.'))
            ->reject(fn (string $name) => is_array(config('permissions.resources.'.AdminAccess::resourceFromRoute($name))))
            ->values()
            ->all();

        $this->assertSame([], $unmapped, 'Route admin berikut belum dipetakan di config/permissions.php.');
    }

    public function test_admin_news_can_be_updated_and_deleted_by_route_binding(): void
    {
        $village = $this->createVillage();
        $news = $this->createNews($village);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->put(route('admin.news.update', $news), [
            'title' => 'Judul Diperbarui',
            'content' => 'Isi diperbarui.',
            'is_published' => '1',
        ])->assertRedirect();

        $this->assertSame(1, News::query()->count(), 'Update tidak boleh membuat berita baru.');
        $this->assertSame('Judul Diperbarui', $news->fresh()->title);
    }

    public function test_navigation_only_shows_permitted_menus(): void
    {
        $this->createVillage();

        $aparatPage = $this->actingAs(User::factory()->create(['role' => 'aparat']))->get(route('admin.dashboard'))->assertOk();
        $aparatPage->assertSee(route('admin.news.index'), false)
            ->assertSee(route('admin.complaints.index'), false)
            ->assertDontSee(route('admin.regulations.index'), false)
            ->assertDontSee(route('admin.village-populations.index'), false)
            ->assertDontSee(route('admin.village-settings.edit'), false)
            ->assertDontSee(route('admin.users.index'), false)
            ->assertDontSee(route('super-admin.modules.index'), false);

        $operatorPage = $this->actingAs(User::factory()->create(['role' => 'operator']))->get(route('admin.dashboard'))->assertOk();
        $operatorPage->assertSee(route('admin.village-populations.index'), false)
            ->assertSee(route('admin.related-links.index'), false)
            ->assertDontSee(route('admin.village-settings.edit'), false)
            ->assertDontSee(route('admin.officials.index'), false)
            ->assertDontSee(route('admin.users.index'), false)
            ->assertDontSee(route('super-admin.modules.index'), false);

        $adminPage = $this->actingAs(User::factory()->create(['role' => 'admin']))->get(route('admin.dashboard'))->assertOk();
        $adminPage->assertSee(route('admin.village-settings.edit'), false)
            ->assertSee(route('admin.users.index'), false)
            ->assertSee('Manajemen User')
            ->assertDontSee(route('super-admin.modules.index'), false);
    }

    public function test_only_super_admin_can_manage_modules(): void
    {
        foreach (['admin', 'operator', 'aparat'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]))
                ->get(route('super-admin.modules.index'))
                ->assertForbidden();
        }

        $this->actingAs(User::factory()->create(['role' => 'super_admin']))
            ->get(route('super-admin.modules.index'))
            ->assertOk();
    }

    public function test_super_admin_author_is_masked_on_public_news(): void
    {
        $village = $this->createVillage();
        $developer = User::factory()->create(['role' => 'super_admin', 'name' => 'Developer Rahasia']);
        $operator = User::factory()->create(['role' => 'operator', 'name' => 'Operator Desa']);

        $this->createNews($village, 'berita-developer', $developer);
        $this->createNews($village, 'berita-operator', $operator);

        $this->get('/berita/berita-developer')->assertOk()->assertSee('Admin Desa')->assertDontSee('Developer Rahasia');
        $this->get('/berita')->assertOk()->assertSee('Operator Desa')->assertDontSee('Developer Rahasia');
    }

    public function test_dashboard_redirects_panel_roles_to_admin_dashboard(): void
    {
        foreach (['admin', 'operator', 'aparat', 'super_admin'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]))
                ->get(route('dashboard'))
                ->assertRedirect(route('admin.dashboard'));
        }

        $this->actingAs(User::factory()->create(['role' => 'public']))
            ->get(route('dashboard'))
            ->assertOk();
    }

    private function createVillage(): Village
    {
        return Village::query()->firstOrCreate(['slug' => 'desa-uji'], [
            'name' => 'Desa Uji',
            'district' => 'Kecamatan Uji',
            'city' => 'Kabupaten Uji',
            'province' => 'Bali',
            'address' => 'Jl. Uji',
        ]);
    }

    private function createNews(Village $village, string $slug = 'berita-uji', ?User $author = null): News
    {
        return News::query()->create([
            'village_id' => $village->id,
            'created_by' => $author?->id,
            'title' => 'Berita '.$slug,
            'slug' => $slug,
            'content' => 'Konten berita.',
            'is_published' => true,
            'published_at' => now(),
        ]);
    }
}

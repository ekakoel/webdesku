<?php

namespace Tests\Feature\Admin;

use App\Models\ModuleSetting;
use App\Models\RelatedLink;
use App\Models\User;
use App\Models\Village;
use App\Support\ModuleManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RelatedLinkCrudTest extends TestCase
{
    use RefreshDatabase;

    private const NAV_TRIGGER = 'profile-dropdown-trigger">Tautan Terkait</a>';

    protected function setUp(): void
    {
        parent::setUp();

        ModuleManager::clearCache();
        RelatedLink::clearNavigationCache();
    }

    protected function tearDown(): void
    {
        ModuleManager::clearCache();
        RelatedLink::clearNavigationCache();

        parent::tearDown();
    }

    public function test_operator_can_create_update_and_delete_related_links(): void
    {
        $user = $this->operator();

        $this->actingAs($user)->get(route('admin.related-links.index'))
            ->assertOk()
            ->assertSee('Tambah Tautan');
        $this->actingAs($user)->get(route('admin.related-links.create'))->assertOk();

        $this->actingAs($user)->post(route('admin.related-links.store'), [
            'label' => '  Website   Kabupaten ',
            'url' => ' https://kabupaten.go.id ',
            'open_in_new_tab' => '1',
            'sort_order' => 2,
            'is_active' => '1',
        ])->assertRedirect(route('admin.related-links.index'));

        $link = RelatedLink::query()->firstOrFail();
        $this->assertSame('Website Kabupaten', $link->label);
        $this->assertSame('https://kabupaten.go.id', $link->url);
        $this->assertTrue($link->open_in_new_tab);
        $this->assertSame(2, $link->sort_order);
        $this->assertTrue($link->is_active);

        $this->actingAs($user)->get(route('admin.related-links.edit', $link))->assertOk();

        $this->actingAs($user)->put(route('admin.related-links.update', $link), [
            'label' => 'Halaman Berita',
            'url' => '/berita',
            'open_in_new_tab' => '0',
            'is_active' => '0',
        ])->assertRedirect(route('admin.related-links.index'));

        $link->refresh();
        $this->assertSame('/berita', $link->url);
        $this->assertFalse($link->open_in_new_tab);
        $this->assertFalse($link->is_active);
        $this->assertSame(0, $link->sort_order);

        $this->actingAs($user)->delete(route('admin.related-links.destroy', $link))
            ->assertRedirect(route('admin.related-links.index'));
        $this->assertDatabaseMissing('related_links', ['id' => $link->id]);
    }

    public function test_super_admin_can_manage_related_links(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'super_admin']))
            ->post(route('admin.related-links.store'), ['label' => 'OSS', 'url' => 'https://oss.go.id', 'is_active' => '1'])
            ->assertRedirect(route('admin.related-links.index'));

        $this->assertDatabaseHas('related_links', ['label' => 'OSS']);
    }

    public function test_guest_public_and_aparat_users_cannot_access_related_link_management(): void
    {
        $link = RelatedLink::query()->create(['label' => 'Uji', 'url' => '/berita']);

        $this->get(route('admin.related-links.index'))->assertRedirect(route('login'));
        $this->post(route('admin.related-links.store'), ['label' => 'X', 'url' => '/x'])->assertRedirect(route('login'));

        foreach (['public', 'aparat'] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $this->actingAs($user)->get(route('admin.related-links.index'))->assertForbidden();
            $this->actingAs($user)->post(route('admin.related-links.store'), ['label' => 'X', 'url' => '/x'])->assertForbidden();
            $this->actingAs($user)->delete(route('admin.related-links.destroy', $link))->assertForbidden();
        }

        $this->assertDatabaseCount('related_links', 1);
    }

    #[DataProvider('unsafeUrlProvider')]
    public function test_unsafe_or_invalid_urls_are_rejected(string $url): void
    {
        $this->actingAs($this->operator())
            ->from(route('admin.related-links.create'))
            ->post(route('admin.related-links.store'), ['label' => 'Uji', 'url' => $url, 'is_active' => '1'])
            ->assertSessionHasErrors('url');

        $this->assertDatabaseCount('related_links', 0);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function unsafeUrlProvider(): array
    {
        return [
            'javascript scheme' => ['javascript:alert(1)'],
            'javascript uppercase' => ['JaVaScRiPt:alert(1)'],
            'data scheme' => ['data:text/html,<script>alert(1)</script>'],
            'protocol relative' => ['//evil.example.com'],
            'backslash trick' => ['/\\evil.example.com'],
            'ftp scheme' => ['ftp://files.example.com'],
            'no scheme' => ['www.example.com'],
            'contains whitespace' => ['https://exa mple.com'],
            'empty host' => ['https://'],
        ];
    }

    public function test_label_and_url_are_required(): void
    {
        $this->actingAs($this->operator())
            ->from(route('admin.related-links.create'))
            ->post(route('admin.related-links.store'), ['label' => '   ', 'url' => ''])
            ->assertSessionHasErrors(['label', 'url']);
    }

    public function test_public_navbar_hides_related_links_dropdown_without_active_links(): void
    {
        $this->createVillage();
        RelatedLink::query()->create(['label' => 'Tautan Nonaktif', 'url' => '/berita', 'is_active' => false]);

        $this->get('/berita')
            ->assertOk()
            ->assertDontSee(self::NAV_TRIGGER, false)
            ->assertDontSee('Tautan Nonaktif');
    }

    public function test_public_navbar_shows_active_related_links_after_informasi_in_order(): void
    {
        $this->createVillage();
        RelatedLink::query()->create(['label' => 'Tautan Kedua', 'url' => '/agenda', 'sort_order' => 2]);
        RelatedLink::query()->create(['label' => 'Tautan Pertama', 'url' => 'https://kabupaten.go.id', 'sort_order' => 1, 'open_in_new_tab' => true]);
        RelatedLink::query()->create(['label' => 'Tautan Nonaktif', 'url' => '/galeri', 'is_active' => false]);

        $response = $this->get('/berita')
            ->assertOk()
            ->assertSeeInOrder([
                'profile-dropdown-trigger">Informasi</a>',
                'Pengumuman</a>',
                'Peraturan Desa</a>',
                'Galeri</a>',
                self::NAV_TRIGGER,
                'Tautan Pertama',
                'Tautan Kedua',
                'Pengaduan</a>',
            ], false)
            ->assertDontSee('Tautan Nonaktif');

        $html = $response->getContent();
        $this->assertMatchesRegularExpression('#<a href="https://kabupaten\.go\.id"\s+target="_blank"\s+rel="noopener noreferrer"\s*>Tautan Pertama</a>#', $html);
        $this->assertMatchesRegularExpression('#<a href="/agenda"\s*>Tautan Kedua</a>#', $html);
    }

    public function test_public_navbar_reflects_changes_after_link_is_saved_or_deleted(): void
    {
        $this->createVillage();

        $this->get('/berita')->assertDontSee(self::NAV_TRIGGER, false);

        $link = RelatedLink::query()->create(['label' => 'Tautan Baru', 'url' => '/agenda']);
        $this->get('/berita')->assertSee(self::NAV_TRIGGER, false)->assertSee('Tautan Baru');

        $link->update(['label' => 'Tautan Diubah']);
        $this->get('/berita')->assertSee('Tautan Diubah')->assertDontSee('Tautan Baru');

        $link->delete();
        $this->get('/berita')->assertDontSee(self::NAV_TRIGGER, false);
    }

    public function test_link_label_is_escaped_in_public_navbar(): void
    {
        $this->createVillage();
        RelatedLink::query()->create(['label' => '<script>alert(1)</script>', 'url' => '/agenda']);

        $this->get('/berita')
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    }

    public function test_informasi_dropdown_is_shown_when_only_regulations_module_is_enabled(): void
    {
        $this->createVillage();
        foreach (['news', 'agendas', 'announcements', 'galleries'] as $module) {
            ModuleSetting::query()->create(['module_key' => $module, 'is_enabled' => false]);
        }
        ModuleManager::clearCache();

        $this->get('/kontak')
            ->assertOk()
            ->assertSeeInOrder([
                'profile-dropdown-trigger">Informasi</a>',
                'Peraturan Desa</a>',
            ], false)
            ->assertDontSee('<li><a href="'.route('regulations.index').'">Peraturan Desa</a></li>', false);
    }

    private function operator(): User
    {
        return User::factory()->create(['role' => 'operator']);
    }

    private function createVillage(): Village
    {
        return Village::query()->create([
            'name' => 'Desa Uji',
            'slug' => 'desa-uji',
            'district' => 'Kecamatan Uji',
            'city' => 'Kabupaten Uji',
            'province' => 'Bali',
            'address' => 'Jl. Uji',
        ]);
    }
}

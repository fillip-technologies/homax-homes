<?php

namespace Tests\Feature;

use App\Models\LocationPage;
use App\Models\Property;
use App\Models\User;
use App\Models\UserPermission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class LocationPageTest extends TestCase
{
    use RefreshDatabase;

    private function admin(array $flags = ['page_seo' => true]): User
    {
        $admin = User::factory()->create(['role' => 'admin']);
        UserPermission::create(['user_id' => $admin->id] + $flags);

        return $admin;
    }

    private function property(string $title, array $attrs = []): Property
    {
        return Property::create($attrs + [
            'user_id' => User::factory()->create(['role' => 'admin'])->id,
            'title' => $title,
            'description' => 'Nice place',
            'price' => '75 Lakh',
            'category' => 'Residential',
            'city' => 'Navi Mumbai',
            'is_active' => true,
        ]);
    }

    private function publish(string $slug, array $attrs = []): LocationPage
    {
        $page = LocationPage::where('slug', $slug)->firstOrFail();
        $page->update($attrs + ['is_active' => true]);

        return $page;
    }

    public function test_drafts_are_seeded_hidden_and_only_admins_preview_them(): void
    {
        $this->assertSame(['kamothe', 'kharghar', 'panvel'], LocationPage::orderBy('sort_order')->pluck('slug')->all());
        $this->get('/locations/kharghar')->assertNotFound();
        $this->get('/locations/nope')->assertNotFound();
        $this->get('/')->assertDontSee('Projects by Location');

        $this->property('Sky Villa', ['location' => 'Kharghar']);
        $this->actingAs($this->admin(), 'admin')->get('/locations/kharghar')->assertOk()
            ->assertSee('<meta name="robots" content="noindex, follow" />', false);
    }

    public function test_live_page_lists_matching_properties_only(): void
    {
        $this->publish('kharghar');
        $this->property('By Locality', ['location' => 'Sector 20, Kharghar']);
        $this->property('By Address', ['address' => 'Plot 1, Kharghar']);
        $this->property('By City', ['city' => 'Kharghar']);
        $this->property('Elsewhere Homes', ['location' => 'Panvel']);
        $this->property('Shop Kharghar', ['location' => 'Kharghar', 'category' => 'Commercial']);
        $this->property('Hidden Homes', ['location' => 'Kharghar', 'is_active' => false]);

        $this->get('/locations/kharghar')->assertOk()
            ->assertSee('<title>Residential Projects in Kharghar | Flats for Sale</title>', false)
            ->assertSee('<link rel="canonical" href="' . route('locations.show', 'kharghar') . '" />', false)
            ->assertSee('3 projects in Kharghar')
            ->assertSee('By Locality')->assertSee('By Address')->assertSee('By City')
            ->assertDontSee('Elsewhere Homes')->assertDontSee('Shop Kharghar')->assertDontSee('Hidden Homes')
            ->assertSee('What are the best locations to explore Flats in Kharghar?')
            ->assertDontSee('noindex', false);

        $this->get('/')->assertSee('Projects by Location')->assertSee(route('locations.show', 'kharghar'));
        $this->get('/sitemap.xml')->assertSee('/locations/kharghar')->assertDontSee('/locations/panvel');
    }

    public function test_page_without_properties_stays_out_of_google(): void
    {
        $this->publish('kamothe');

        $this->get('/locations/kamothe')->assertOk()
            ->assertSee('No projects are listed in Kamothe right now.')
            ->assertSee('<meta name="robots" content="noindex, follow" />', false);
        $this->get('/sitemap.xml')->assertDontSee('/locations/kamothe');
    }

    public function test_second_page_has_its_own_canonical(): void
    {
        $this->publish('panvel');
        foreach (range(1, 11) as $i) {
            $this->property("Tower $i", ['location' => 'Panvel']);
        }

        $this->get('/locations/panvel?page=2')->assertOk()
            ->assertSee('<link rel="canonical" href="' . route('locations.show', 'panvel') . '?page=2" />', false);
    }

    public function test_admin_section_needs_permission(): void
    {
        $this->get('/admin/locations')->assertRedirect(route('admin.login'));

        $this->actingAs($this->admin(['careers' => true]), 'admin');
        $this->get('/admin/locations')->assertForbidden();
        $this->post('/admin/locations', ['name' => 'Nerul'])->assertForbidden();
        $this->assertSame(3, LocationPage::count());
    }

    public function test_admin_can_add_edit_toggle_and_delete(): void
    {
        $this->actingAs($this->admin(), 'admin');
        $this->get('/admin/locations')->assertOk()->assertSee('Residential Projects in Kamothe');
        $this->get('/admin/locations/create')->assertOk();

        $this->post('/admin/locations', [
            'name' => 'Kharghar', 'category' => '', 'intro' => '<p>Green area<script>alert(1)</script></p>', 'is_active' => 1,
            'faqs' => [['question' => 'Q?', 'answer' => 'A'], ['question' => '', 'answer' => '']],
        ])->assertSessionHasNoErrors();

        $page = LocationPage::latest('id')->first();
        $this->assertSame('kharghar-2', $page->slug);
        $this->assertSame('Projects in Kharghar', $page->title);
        $this->assertStringNotContainsString('script', $page->intro);
        $this->assertCount(1, $page->faqs);
        $this->assertSame(4, $page->sort_order);

        $this->get("/admin/locations/{$page->id}/edit")->assertOk()->assertSee('Google preview');
        $this->put("/admin/locations/{$page->id}", ['name' => 'Nerul', 'slug' => 'nerul', 'intro' => '<p><br></p>', 'is_active' => 1])->assertSessionHasNoErrors();
        $this->assertSame('nerul', $page->refresh()->slug);
        $this->assertNull($page->intro);
        $this->assertNull($page->faqs);

        $this->put("/admin/locations/{$page->id}/toggle");
        $this->assertFalse($page->refresh()->is_active);
        $this->delete("/admin/locations/{$page->id}");
        $this->assertModelMissing($page);
    }

    public function test_bad_input_is_rejected(): void
    {
        $this->actingAs($this->admin(), 'admin')->post('/admin/locations', [
            'name' => '%%%', 'category' => 'Land', 'faqs' => [['question' => '', 'answer' => 'No question']],
        ])->assertSessionHasErrors(['name', 'category', 'faqs.0.question']);
        $this->assertSame(3, LocationPage::count());
    }

    public function test_site_survives_a_missing_table(): void
    {
        Schema::drop('location_pages');

        $this->get('/contact')->assertOk()->assertDontSee('Projects by Location');
    }
}

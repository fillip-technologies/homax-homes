<?php

namespace Tests\Feature;

use App\Models\JobOpening;
use App\Models\PageSeo;
use App\Models\Property;
use App\Models\User;
use App\Models\UserPermission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PageSeoTest extends TestCase
{
    use RefreshDatabase;

    private function admin(array $flags = ['page_seo' => true]): User
    {
        $admin = User::factory()->create(['role' => 'admin']);
        UserPermission::create(['user_id' => $admin->id] + $flags);

        return $admin;
    }

    private function property(array $attrs = []): Property
    {
        return Property::create($attrs + [
            'user_id' => User::factory()->create(['role' => 'admin'])->id,
            'title' => 'Sky Villa',
            'description' => '<p>Homes &amp; views</p><p>in Kharghar</p>',
            'price' => '75 Lakh',
            'city' => 'Mumbai',
            'is_active' => true,
        ]);
    }

    public function test_section_needs_the_page_seo_permission(): void
    {
        $this->get('/admin/page-seo')->assertRedirect(route('admin.login'));

        $blocked = $this->admin(['careers' => true]);
        $this->actingAs($blocked, 'admin')->get('/admin/page-seo')->assertForbidden();
        $this->actingAs($blocked, 'admin')->put('/admin/page-seo/home', ['meta_title' => 'X'])->assertForbidden();
        $this->assertSame(0, PageSeo::count());
    }

    public function test_admin_screens_open_for_every_page(): void
    {
        $this->actingAs($this->admin(), 'admin');
        $this->get('/admin/page-seo')->assertOk()->assertSee('Search: Residential')
            ->assertSee('>' . route('property.search', ['category' => 'residential']) . '</a>', false);

        foreach (array_keys(PageSeo::PAGES) as $page) {
            $this->get("/admin/page-seo/$page")->assertOk()->assertSee('Google preview');
        }
        $this->get('/admin/page-seo/nope')->assertNotFound();
    }

    public function test_pages_show_the_defaults_until_edited(): void
    {
        foreach (PageSeo::PAGES as $page => $config) {
            $url = (new PageSeo(['page' => $page]))->url;
            $html = $this->get($url)->assertOk()
                ->assertSee('<title>' . $config['title'] . '</title>', false)
                ->assertSee('<link rel="canonical" href="' . e($url) . '" />', false)
                ->assertDontSee('id="faqs"', false)
                ->getContent();

            $this->assertSame(1, substr_count($html, '<title>'), $page);
            foreach (['RealFun', 'Your Name', 'yourtwitterhandle', 'noindex'] as $bad) {
                $this->assertStringNotContainsString($bad, $html, $page);
            }
        }
    }

    public function test_saved_seo_shows_only_on_its_own_page(): void
    {
        $this->actingAs($this->admin(), 'admin')->put('/admin/page-seo/search-residential', [
            'meta_title' => 'Residential Projects in Kamothe',
            'meta_description' => 'Explore "homes" <b>now</b>',
            'meta_keywords' => 'Flats in Panvel',
            'faqs' => [
                5 => ['question' => 'First?', 'answer' => "Line one\n</script><b>two</b>"],
                2 => ['question' => 'Second?', 'answer' => 'Yes'],
                7 => ['question' => '', 'answer' => ''],
            ],
        ])->assertSessionHasNoErrors()->assertRedirect('/admin/page-seo/search-residential');

        $this->get('/search?category=Residential')->assertOk()
            ->assertSee('<title>Residential Projects in Kamothe</title>', false)
            ->assertSee('<meta property="og:title" content="Residential Projects in Kamothe" />', false)
            ->assertSee('content="Explore &quot;homes&quot; &lt;b&gt;now&lt;/b&gt;"', false)
            ->assertSee('<meta name="keywords" content="Flats in Panvel" />', false)
            ->assertSeeInOrder(['id="faqs"', 'First?', 'Second?', 'FAQPage'], false)
            ->assertDontSee('</script><b>two', false)
            ->assertDontSee('<b>two</b>', false);

        $this->assertCount(2, PageSeo::firstOrFail()->faqs);
        foreach (['/search', '/search?category=commercial', '/'] as $other) {
            $this->get($other)->assertOk()->assertDontSee('Residential Projects in Kamothe')->assertDontSee('id="faqs"', false);
        }
    }

    public function test_faq_structured_data_is_valid_json(): void
    {
        PageSeo::create(['page' => 'contact', 'faqs' => [['question' => 'Is "it" ok?', 'answer' => 'Yes </script> & no']]]);

        preg_match('~<script type="application/ld\+json">(.*?)</script>~s', $this->get('/contact')->getContent(), $m);
        $data = json_decode($m[1], true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame('FAQPage', $data['@type']);
        $this->assertSame('Is "it" ok?', $data['mainEntity'][0]['name']);
    }

    public function test_half_filled_faq_and_long_title_are_rejected(): void
    {
        $this->actingAs($this->admin(), 'admin')->put('/admin/page-seo/home', [
            'meta_title' => str_repeat('a', 101),
            'faqs' => [['question' => 'Only a question?', 'answer' => '']],
        ])->assertSessionHasErrors(['meta_title', 'faqs.0.answer']);
        $this->assertSame(0, PageSeo::count());
    }

    public function test_search_canonicals(): void
    {
        $residential = route('property.search', ['category' => 'residential']);
        $expected = [
            '/search?category=RESIDENTIAL' => $residential,
            '/search?category=residential&city=Mumbai&page=2' => $residential,
            '/search?category=residential&page=2' => $residential . '&page=2',
            '/search?city=Mumbai' => route('property.search'),
            '/search?category=unknown' => route('property.search'),
        ];

        foreach ($expected as $url => $canonical) {
            $this->get($url)->assertOk()->assertSee('<link rel="canonical" href="' . e($canonical) . '" />', false);
        }
    }

    public function test_status_filtered_search_pages_have_their_own_seo(): void
    {
        $url = '/search?category=residential&status=upcoming';
        $canonical = route('property.search', ['category' => 'residential', 'status' => 'upcoming']);

        // Until edited, the page shows the doc defaults and points Google at its own URL.
        $this->get($url)->assertOk()
            ->assertSee('<title>Upcoming Residential Projects in Navi Mumbai | Homax Homes</title>', false)
            ->assertSee('<link rel="canonical" href="' . e($canonical) . '" />', false);

        $this->get('/sitemap.xml')->assertOk()->assertSee('<loc>' . e($canonical) . '</loc>', false);

        // Saved SEO and FAQs show on the status page only, not on the plain residential page.
        $this->actingAs($this->admin(), 'admin')->put('/admin/page-seo/search-residential-upcoming', [
            'meta_title' => 'Upcoming in NM',
            'faqs' => [['question' => 'When do they launch?', 'answer' => 'Soon']],
        ])->assertSessionHasNoErrors()->assertRedirect('/admin/page-seo/search-residential-upcoming');

        $this->get($url)->assertOk()
            ->assertSee('<title>Upcoming in NM</title>', false)
            ->assertSeeInOrder(['id="faqs"', 'When do they launch?'], false);

        $this->get('/search?category=residential')->assertOk()
            ->assertDontSee('Upcoming in NM')->assertDontSee('id="faqs"', false);
    }

    public function test_share_image_upload_and_removal(): void
    {
        $this->actingAs($this->admin(), 'admin');
        $this->put('/admin/page-seo/about', ['og_image' => UploadedFile::fake()->image('share.jpg', 1200, 630)])->assertSessionHasNoErrors();

        $path = PageSeo::firstOrFail()->og_image;
        try {
            $this->assertFileExists(public_path($path));
            $this->get('/about-us')->assertSee('<meta property="og:image" content="' . asset($path) . '" />', false);

            // Saving again without a file keeps it; ticking remove deletes it.
            $this->put('/admin/page-seo/about', ['meta_title' => 'About']);
            $this->assertSame($path, PageSeo::firstOrFail()->og_image);
            $this->put('/admin/page-seo/about', ['remove_image' => 1]);
            $this->assertNull(PageSeo::firstOrFail()->og_image);
            $this->assertFileDoesNotExist(public_path($path));
        } finally {
            @unlink(public_path($path));
        }
    }

    public function test_noindex_adds_the_tag_and_leaves_the_sitemap(): void
    {
        $this->get('/sitemap.xml')->assertOk()->assertSee('<loc>' . route('ourteam') . '</loc>', false);
        PageSeo::create(['page' => 'ourteam', 'noindex' => true]);

        $this->get('/our-team')->assertSee('<meta name="robots" content="noindex, follow" />', false);
        $this->get('/sitemap.xml')->assertDontSee('<loc>' . route('ourteam') . '</loc>', false);
    }

    public function test_sitemap_lists_only_public_records(): void
    {
        $live = $this->property();
        $hidden = $this->property(['title' => 'Secret Tower', 'is_active' => false]);
        JobOpening::where('slug', 'property-manager')->update(['is_active' => false]);

        $response = $this->get('/sitemap.xml')->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee(route('property.show', $live->slug))
            ->assertDontSee($hidden->slug)
            ->assertSee('/careers/real-estate-agent')
            ->assertDontSee('/careers/property-manager');
        $this->assertNotFalse(simplexml_load_string($response->getContent()));
    }

    public function test_property_uses_its_own_seo_or_falls_back_to_its_text(): void
    {
        $property = $this->property();
        $html = $this->get("/{$property->slug}")->assertOk()
            ->assertSee('<title>Sky Villa</title>', false)
            ->assertSee('<meta name="description" content="Homes &amp; views in Kharghar" />', false)
            ->assertDontSee('Elysian Estates')
            ->getContent();
        $this->assertSame(1, substr_count($html, '<title>'));

        $property->update(['meta_title' => 'Flats in Kharghar', 'meta_description' => 'Buy here', 'meta_keywords' => '2 BHK']);
        $this->get("/{$property->slug}")
            ->assertSee('<title>Flats in Kharghar</title>', false)
            ->assertSee('<meta property="og:description" content="Buy here" />', false)
            ->assertSee('<meta name="keywords" content="2 BHK" />', false);
    }

    public function test_property_form_saves_seo(): void
    {
        $property = $this->property(['state' => 'Maharashtra', 'address' => 'Road 1']);
        $this->actingAs($this->admin(['all_property' => true]), 'admin');

        $this->get(route('admin.properties.edit', $property->id))->assertOk()->assertSee('name="meta_title"', false);
        $this->put(route('admin.properties.update', $property->id), [
            'title' => 'Sky Villa', 'slug' => $property->slug, 'description' => 'Text', 'price' => '75 Lakh',
            'address' => 'Road 1', 'city' => 'Mumbai', 'state' => 'Maharashtra',
            'meta_title' => 'Saved title', 'meta_description' => 'Saved description', 'meta_keywords' => 'a, b',
        ])->assertSessionHasNoErrors();

        $this->assertSame('Saved title', $property->refresh()->meta_title);
        $this->assertSame('Saved description', $property->meta_description);
        $this->assertSame('a, b', $property->meta_keywords);
    }

    public function test_public_pages_survive_a_missing_table(): void
    {
        Schema::drop('page_seo');

        $this->get('/contact')->assertOk()->assertSee('<title>Contact Us</title>', false);
    }
}

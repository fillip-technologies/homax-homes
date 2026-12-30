<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Throwable;

/** SEO of the fixed public pages, edited in Admin > Page SEO. Empty fields use the defaults below. */
class PageSeo extends Model
{
    public const IMAGE_DIR = 'upload/seo';

    public const DEFAULT_DESCRIPTION = 'Homax Homes - Your Real Estate Partner';
    public const DEFAULT_KEYWORDS = 'real estate, property, buying, selling, renting';

    /** page key => admin label, route (with parameters) and what the page shows until it is edited. */
    public const PAGES = [
        'home' => ['label' => 'Home', 'route' => 'home', 'title' => 'Homax Homes'],
        'search' => ['label' => 'Search: all properties', 'route' => 'property.search', 'title' => 'Search Results'],
        'search-residential' => [
            'label' => 'Search: Residential', 'route' => 'property.search',
            'params' => ['category' => 'residential'], 'title' => 'Search Results',
        ],
        'search-commercial' => [
            'label' => 'Search: Commercial', 'route' => 'property.search',
            'params' => ['category' => 'commercial'], 'title' => 'Search Results',
        ],
        'search-residential-upcoming' => [
            'label' => 'Search: Residential (Upcoming)', 'route' => 'property.search',
            'params' => ['category' => 'residential', 'status' => 'upcoming'],
            'title' => 'Upcoming Residential Projects in Navi Mumbai | Homax Homes',
            'description' => 'Explore upcoming residential projects in Navi Mumbai with Homax Homes. Discover 1, 2 & 3 BHK homes at Arihant Aaradhya and Bhagwati Avenoir, Kharghar.',
            'keywords' => 'Upcoming Residential Projects in Navi Mumbai, Upcoming Flats in Navi Mumbai',
        ],
        'search-residential-pre-launch' => [
            'label' => 'Search: Residential (Pre-Launch)', 'route' => 'property.search',
            'params' => ['category' => 'residential', 'status' => 'pre-launch'],
            'title' => 'Pre-Launch Residential Projects in Navi Mumbai | Homax Homes',
            'description' => 'Explore pre-launch flats in Navi Mumbai with Homax Homes. Discover luxury 2 & 3 BHK residences at Paradise Sai World One and Olive Green Revolution.',
            'keywords' => 'Pre-Launch Residential Projects in Navi Mumbai, Pre-Launch Flats in Navi Mumbai',
        ],
        'search-residential-under-construction' => [
            'label' => 'Search: Residential (Under Construction)', 'route' => 'property.search',
            'params' => ['category' => 'residential', 'status' => 'under-construction'],
            'title' => 'Under Construction Projects in Navi Mumbai | Homax Homes',
            'description' => 'Explore under construction residential projects in Navi Mumbai with Homax Homes. Discover 2 & 3 BHK homes at Midas Iris, CBD Belapur.',
            'keywords' => 'Under Construction Projects in Navi Mumbai, Under Construction Residential Projects in Navi Mumbai',
        ],
        'search-residential-ready-to-move' => [
            'label' => 'Search: Residential (Ready to Move)', 'route' => 'property.search',
            'params' => ['category' => 'residential', 'status' => 'ready-to-move'],
            'title' => 'Ready to Move Flats in Navi Mumbai | Homax Homes',
            'description' => 'Explore ready to move residential projects in Navi Mumbai with Homax Homes. Discover completed homes at The Domus Prive and Kamdhenu Grandeur.',
            'keywords' => 'Ready to Move Flats in Navi Mumbai, Ready to Move Residential Projects in Navi Mumbai',
        ],
        'search-commercial-pre-launch' => [
            'label' => 'Search: Commercial (Pre-Launch)', 'route' => 'property.search',
            'params' => ['category' => 'commercial', 'status' => 'pre-launch'],
            'title' => 'Pre-Launch Commercial Projects in Navi Mumbai | Homax Homes',
            'description' => 'Explore pre-launch commercial projects in Navi Mumbai. Discover modern office spaces, premium amenities, and business opportunities at One BCC, Turbhe MIDC.',
            'keywords' => 'Pre-Launch Commercial Projects in Navi Mumbai, Pre-Launch Commercial Property in Navi Mumbai',
        ],
        'about' => [
            'label' => 'About Us', 'route' => 'about', 'title' => 'About Us',
            'description' => 'Learn about Homax Homes and meet the people behind it.',
        ],
        'contact' => [
            'label' => 'Contact Us', 'route' => 'contact', 'title' => 'Contact Us',
            'description' => 'Contact us for any enquiries or support.',
            'keywords' => 'contact, support, enquiries',
        ],
        'ourteam' => ['label' => 'Our Team', 'route' => 'ourteam', 'title' => 'About Our Team'],
        'associatewithus' => [
            'label' => 'Associate With Us', 'route' => 'associatewithus', 'title' => 'Join Our Team',
            'description' => 'Explore career opportunities with our real estate team.',
            'keywords' => 'careers, jobs, real estate jobs, join our team',
        ],
        'careers' => [
            'label' => 'Careers', 'route' => 'careers', 'title' => 'Careers | Homax Homes',
            'description' => 'Explore current job openings at Homax Homes and build your career in real estate.',
            'keywords' => 'careers, jobs, real estate jobs, join our team, Homax Homes',
        ],
        'blog' => [
            'label' => 'Blog', 'route' => 'blog', 'title' => 'Blog | Homax Homes',
            'description' => 'Real estate insights, buying guides and investment tips from Homax Homes.',
        ],
    ];

    protected $table = 'page_seo';

    protected $fillable = [
        'page', 'meta_title', 'meta_description', 'meta_keywords', 'og_image', 'noindex', 'faqs',
    ];

    protected $casts = [
        'noindex' => 'boolean',
        'faqs' => 'array',
    ];

    /** The saved row for a page, or an empty one. Never fails: a database problem must not break the page. */
    public static function forPage(string $page): self
    {
        try {
            return static::where('page', $page)->first() ?? new static(['page' => $page]);
        } catch (Throwable $e) {
            return new static(['page' => $page]);
        }
    }

    /** SEO of the page being visited; null on pages with their own SEO (property, blog post, job opening). */
    public static function forRequest(Request $request): ?self
    {
        $route = $request->route()?->getName();

        if ($route === 'property.search') {
            $category = $request->query('category');
            $category = is_string($category) ? strtolower($category) : '';

            $status = $request->query('status');
            $status = is_array($status) ? ($status[0] ?? null) : $status;
            $status = is_string($status) ? strtolower($status) : '';

            // Most specific first: category + status, then category, then the all-properties page.
            foreach (["search-{$category}-{$status}", "search-{$category}"] as $key) {
                if (isset(self::PAGES[$key])) {
                    return static::forPage($key);
                }
            }

            return static::forPage('search');
        }

        return isset(self::PAGES[$route]) ? static::forPage($route) : null;
    }

    public function getLabelAttribute(): string
    {
        return self::PAGES[$this->page]['label'];
    }

    public function getUrlAttribute(): string
    {
        return route(self::PAGES[$this->page]['route'], self::PAGES[$this->page]['params'] ?? []);
    }

    public function getDefaultTitleAttribute(): string
    {
        return self::PAGES[$this->page]['title'];
    }

    public function getDefaultDescriptionAttribute(): string
    {
        return self::PAGES[$this->page]['description'] ?? self::DEFAULT_DESCRIPTION;
    }

    public function getDefaultKeywordsAttribute(): string
    {
        return self::PAGES[$this->page]['keywords'] ?? self::DEFAULT_KEYWORDS;
    }

    public function getImageUrlAttribute(): ?string
    {
        return $this->og_image ? asset($this->og_image) : null;
    }

    /**
     * The page's one official URL. Extra filters and sorting collapse into the page's category or
     * status URL, but plain "page 2" lists stay separate so Google still finds the properties on them.
     */
    public function canonicalFor(Request $request): string
    {
        $ownParams = self::PAGES[$this->page]['params'] ?? [];
        $page = $request->query('page');
        $extra = array_diff(array_keys($request->query()), array_keys($ownParams), ['page']);

        if (str_starts_with($this->page, 'search') && $extra === [] && is_string($page) && ctype_digit($page) && (int) $page > 1) {
            return route('property.search', $ownParams + ['page' => (int) $page]);
        }

        return $this->url;
    }
}

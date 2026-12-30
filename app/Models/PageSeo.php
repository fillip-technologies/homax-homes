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
            $key = 'search-' . (is_string($category) ? strtolower($category) : '');

            return static::forPage(isset(self::PAGES[$key]) ? $key : 'search');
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
     * The page's one official URL. Search filters and sorting collapse into their category page,
     * but plain "page 2" lists stay separate so Google still finds the properties on them.
     */
    public function canonicalFor(Request $request): string
    {
        $page = $request->query('page');
        $plain = array_diff(array_keys($request->query()), ['category', 'page']) === [];

        if (str_starts_with($this->page, 'search') && $plain && is_string($page) && ctype_digit($page) && (int) $page > 1) {
            return route('property.search', (self::PAGES[$this->page]['params'] ?? []) + ['page' => (int) $page]);
        }

        return $this->url;
    }
}

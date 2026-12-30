<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Throwable;

/** A landing page for one area (/locations/kharghar) that lists the matching properties. */
class LocationPage extends Model
{
    public const CATEGORIES = ['Residential', 'Commercial'];

    protected $fillable = [
        'name', 'slug', 'category', 'heading', 'intro',
        'meta_title', 'meta_description', 'meta_keywords', 'faqs', 'is_active', 'sort_order',
    ];

    protected $casts = [
        'faqs' => 'array',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function scopeVisible($query)
    {
        return $query->where('is_active', true)->orderBy('sort_order')->orderBy('id');
    }

    /** Links for the site footer. Never fails: a database problem must not break every page. */
    public static function footerLinks(): Collection
    {
        try {
            return static::visible()->get(['id', 'name', 'slug', 'category', 'heading']);
        } catch (Throwable $e) {
            return collect();
        }
    }

    /** Live properties whose locality, city or address mentions this location. */
    public function properties(): Builder
    {
        $term = '%' . $this->name . '%';

        return Property::query()->where('is_active', true)
            ->when($this->category, fn ($q) => $q->where('category', $this->category))
            ->where(fn ($q) => $q->where('location', 'like', $term)
                ->orWhere('city', 'like', $term)
                ->orWhere('address', 'like', $term));
    }

    public function getUrlAttribute(): string
    {
        return route('locations.show', $this->slug);
    }

    /** e.g. "Residential Projects in Kharghar"; also the page title when none is set. */
    public function getDefaultHeadingAttribute(): string
    {
        return trim($this->category . ' Projects in ' . $this->name);
    }

    public function getTitleAttribute(): string
    {
        return $this->heading ?: $this->default_heading;
    }

    public function getDefaultMetaDescriptionAttribute(): string
    {
        return 'Explore ' . strtolower((string) $this->category) . ($this->category ? ' ' : '') . "projects in {$this->name} with Homax Homes. Compare prices, configurations, amenities and possession dates.";
    }

    /** A slug no other location page uses. */
    public static function uniqueSlug(string $source, ?int $ignoreId = null): string
    {
        $base = Str::limit(Str::slug($source) ?: 'location', 100, '');
        $slug = $base;
        $i = 2;
        while (static::where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = $base . '-' . $i++;
        }

        return $slug;
    }
}

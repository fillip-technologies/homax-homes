<?php

namespace App\Http\Controllers;

use App\Models\BlogPost;
use App\Models\JobOpening;
use App\Models\LocationPage;
use App\Models\PageSeo;
use App\Models\Property;

/** /sitemap.xml: every public page, built live so new listings and posts appear by themselves. */
class SitemapController extends Controller
{
    public function __invoke()
    {
        $hidden = PageSeo::where('noindex', true)->pluck('page')->all();

        $urls = collect(array_keys(PageSeo::PAGES))
            ->diff($hidden)
            ->map(fn ($page) => ['loc' => (new PageSeo(['page' => $page]))->url, 'lastmod' => null]);

        $properties = Property::where('is_active', true)->orderBy('id')->get(['id', 'slug', 'updated_at'])
            ->map(fn ($p) => ['loc' => route('property.show', $p->slug ?: $p->id), 'lastmod' => $p->updated_at]);
        $posts = BlogPost::visible()->orderBy('id')->get(['id', 'slug', 'updated_at'])
            ->map(fn ($p) => ['loc' => $p->url, 'lastmod' => $p->updated_at]);
        $jobs = JobOpening::visible()->get(['id', 'slug', 'updated_at'])
            ->map(fn ($j) => ['loc' => $j->url, 'lastmod' => $j->updated_at]);

        // Pages with nothing to list are noindex, so they stay out of the sitemap too.
        $locations = LocationPage::visible()->get()->filter(fn ($l) => $l->properties()->exists())
            ->map(fn ($l) => ['loc' => $l->url, 'lastmod' => $l->updated_at]);

        return response()
            ->view('sitemap', ['urls' => $urls->concat($locations)->concat($properties)->concat($posts)->concat($jobs)])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }
}

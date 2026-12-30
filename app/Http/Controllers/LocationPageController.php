<?php

namespace App\Http\Controllers;

use App\Models\LocationPage;
use App\Support\Faqs;
use App\Support\HtmlSanitizer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

/** Landing pages per area: public /locations/{slug} and Admin > Location Pages. */
class LocationPageController extends Controller
{
    public function show(string $slug)
    {
        $location = LocationPage::where('slug', $slug)->firstOrFail();

        // Hidden pages are 404 for visitors; a signed-in admin may preview them.
        if (!$location->is_active && !Auth::guard('admin')->check()) {
            abort(404);
        }

        $properties = $location->properties()->with(['images', 'details'])
            ->orderByDesc('created_at')->orderByDesc('id')->paginate(10);

        return view('pages.location', compact('location', 'properties'));
    }

    public function index()
    {
        return view('admin.locations.index', [
            'locations' => LocationPage::orderBy('sort_order')->orderBy('id')->get(),
        ]);
    }

    public function create()
    {
        return view('admin.locations.form', ['location' => new LocationPage(['category' => 'Residential'])]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['slug'] = LocationPage::uniqueSlug($request->input('slug') ?: $data['name']);
        $data['sort_order'] ??= (int) LocationPage::max('sort_order') + 1;

        $location = LocationPage::create($data);

        return redirect()->route('admin.locations.edit', $location)->with('success', 'Location page added.');
    }

    public function edit(LocationPage $location)
    {
        return view('admin.locations.form', compact('location'));
    }

    public function update(Request $request, LocationPage $location)
    {
        $data = $this->validated($request);
        $data['slug'] = LocationPage::uniqueSlug($request->input('slug') ?: $location->slug, $location->id);
        $data['sort_order'] ??= $location->sort_order;

        $location->update($data);

        return redirect()->route('admin.locations.edit', $location)->with('success', 'Location page saved.');
    }

    public function toggle(LocationPage $location)
    {
        $location->update(['is_active' => !$location->is_active]);

        return back()->with('success', $location->is_active ? 'Location page is now live.' : 'Location page hidden from the website.');
    }

    public function destroy(LocationPage $location)
    {
        $location->delete();

        return back()->with('success', 'Location page deleted.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            // Used in a LIKE search, so no wildcards.
            'name' => ['required', 'string', 'min:3', 'max:100', 'not_regex:/[%_\\\\]/'],
            'slug' => 'nullable|string|max:100',
            'category' => ['nullable', Rule::in(LocationPage::CATEGORIES)],
            'heading' => 'nullable|string|max:150',
            'intro' => 'nullable|string|max:20000',
            'meta_title' => 'nullable|string|max:100',
            'meta_description' => 'nullable|string|max:300',
            'meta_keywords' => 'nullable|string|max:500',
            'sort_order' => 'nullable|integer|min:0|max:9999',
        ] + Faqs::RULES, Faqs::MESSAGES);

        unset($data['slug']);
        $intro = HtmlSanitizer::clean($data['intro'] ?? null);
        // An emptied editor still submits "<p><br></p>".
        $data['intro'] = trim(strip_tags($intro)) === '' ? null : $intro;
        $data['faqs'] = Faqs::clean($data['faqs'] ?? null);
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}

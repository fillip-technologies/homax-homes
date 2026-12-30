<?php

namespace App\Http\Controllers;

use App\Models\PageSeo;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/** Admin > Page SEO: titles, descriptions, share image and FAQs of the fixed public pages. */
class PageSeoController extends Controller
{
    public function index()
    {
        $saved = PageSeo::all()->keyBy('page');

        return view('admin.page_seo.index', [
            'pages' => collect(array_keys(PageSeo::PAGES))
                ->map(fn ($page) => $saved[$page] ?? new PageSeo(['page' => $page])),
        ]);
    }

    public function edit(string $page)
    {
        return view('admin.page_seo.edit', ['seo' => PageSeo::firstOrNew(['page' => $page])]);
    }

    public function update(Request $request, string $page)
    {
        $data = $request->validate([
            'meta_title' => 'nullable|string|max:100',
            'meta_description' => 'nullable|string|max:300',
            'meta_keywords' => 'nullable|string|max:500',
            'og_image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'faqs' => 'nullable|array|max:30',
            'faqs.*' => 'array',
            'faqs.*.question' => 'nullable|required_with:faqs.*.answer|string|max:255',
            'faqs.*.answer' => 'nullable|required_with:faqs.*.question|string|max:2000',
        ], [
            'faqs.*.question.required_with' => 'Every FAQ answer needs a question.',
            'faqs.*.answer.required_with' => 'Every FAQ question needs an answer.',
        ]);

        $seo = PageSeo::firstOrNew(['page' => $page]);

        // Rows arrive in the order shown on screen; fully empty ones are dropped.
        $data['faqs'] = collect($data['faqs'] ?? [])
            ->filter(fn ($faq) => filled($faq['question'] ?? null))
            ->map(fn ($faq) => ['question' => $faq['question'], 'answer' => $faq['answer']])
            ->values()->all() ?: null;
        $data['noindex'] = $request->boolean('noindex');

        unset($data['og_image']);
        if ($request->hasFile('og_image')) {
            $old = $seo->og_image;
            $data['og_image'] = $this->storeImage($request->file('og_image'));
            $this->deleteImage($old);
        } elseif ($request->boolean('remove_image')) {
            $this->deleteImage($seo->og_image);
            $data['og_image'] = null;
        }

        $seo->fill($data)->save();

        return redirect()->route('admin.page_seo.edit', $page)->with('success', "SEO for \"{$seo->label}\" saved.");
    }

    private function storeImage(UploadedFile $image): string
    {
        $directory = public_path(PageSeo::IMAGE_DIR);
        if (!is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        $filename = time() . '_' . Str::random(8) . '.' . $image->guessExtension();
        $image->move($directory, $filename);

        return PageSeo::IMAGE_DIR . '/' . $filename;
    }

    private function deleteImage(?string $path): void
    {
        if ($path && is_file(public_path($path))) {
            @unlink(public_path($path));
        }
    }
}

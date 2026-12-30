{{-- FAQs entered in Admin > Page SEO, shown under the page content with matching structured data. --}}
@php
    $faqSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'FAQPage',
        'mainEntity' => array_map(fn ($faq) => [
            '@type' => 'Question',
            'name' => $faq['question'],
            'acceptedAnswer' => ['@type' => 'Answer', 'text' => nl2br(e($faq['answer']), false)],
        ], $faqs),
    ];
@endphp
<style>
    /* Plain CSS: the Tailwind build only contains classes it has already seen. */
    .page-faqs { background: #f9fafb; padding: 3.5rem 1rem; }
    .page-faqs__inner { max-width: 56rem; margin: 0 auto; }
    .page-faqs h2 { color: #000080; font-size: 1.75rem; line-height: 1.3; font-weight: 700; text-align: center; margin-bottom: 1.75rem; }
    .page-faqs details { background: #fff; border: 1px solid #e5e7eb; border-radius: .5rem; margin-bottom: .75rem; }
    .page-faqs summary { cursor: pointer; padding: 1rem 1.25rem; font-weight: 600; color: #1f2937; }
    .page-faqs summary:focus-visible { outline: 2px solid #DAA520; outline-offset: 2px; }
    .page-faqs details[open] summary { color: #000080; }
    .page-faqs details p { padding: 0 1.25rem 1.1rem; color: #4b5563; line-height: 1.7; }
</style>
<section class="page-faqs" id="faqs">
    <div class="page-faqs__inner">
        <h2>Frequently Asked Questions</h2>
        @foreach ($faqs as $faq)
            <details @if ($loop->first) open @endif>
                <summary>{{ $faq['question'] }}</summary>
                <p>{!! nl2br(e($faq['answer'])) !!}</p>
            </details>
        @endforeach
    </div>
</section>
<script type="application/ld+json">{!! json_encode($faqSchema, JSON_HEX_TAG | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
@php
    // Fixed pages take their SEO from Admin > Page SEO; properties, posts and job openings set the
    // sections below themselves. yieldContent() returns escaped text, so everything here is printed raw.
    $seo = \App\Models\PageSeo::forRequest(request());
    $metaTitle = $seo ? e($seo->meta_title ?: $seo->default_title) : $__env->yieldContent('title', 'Homax Homes');
    $metaDescription = $seo ? e($seo->meta_description ?: $seo->default_description) : $__env->yieldContent('description', \App\Models\PageSeo::DEFAULT_DESCRIPTION);
    $metaKeywords = $seo ? e($seo->meta_keywords ?: $seo->default_keywords) : $__env->yieldContent('keywords', \App\Models\PageSeo::DEFAULT_KEYWORDS);
    $metaRobots = $seo?->noindex ? 'noindex, follow' : $__env->yieldContent('robots');
    $canonical = e($seo ? $seo->canonicalFor(request()) : '') ?: $__env->yieldContent('canonical', url()->current());
    $ogTitle = $__env->yieldContent('og_title') ?: $metaTitle;
    $ogDescription = $__env->yieldContent('og_description') ?: $metaDescription;
    $ogImage = e($seo?->image_url) ?: $__env->yieldContent('og_image', asset('assets/og-default.jpg'));
@endphp
  <title>{!! $metaTitle !!}</title>
  <meta name="description" content="{!! $metaDescription !!}" />
  @if ($metaKeywords !== '')<meta name="keywords" content="{!! $metaKeywords !!}" />@endif

  <meta name="author" content="@yield('author', 'Homax Homes')" />
  <meta property="og:site_name" content="Homax Homes" />
  <meta property="og:title" content="{!! $ogTitle !!}" />
  <meta property="og:description" content="{!! $ogDescription !!}" />
  <meta property="og:image" content="{!! $ogImage !!}" />
  <meta property="og:url" content="{!! $canonical !!}" />
  <meta property="og:type" content="@yield('og_type', 'website')" />
  <meta name="twitter:card" content="summary_large_image" />
  <meta name="twitter:title" content="{!! $ogTitle !!}" />
  <meta name="twitter:description" content="{!! $ogDescription !!}" />
  <meta name="twitter:image" content="{!! $ogImage !!}" />
  <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any" />
  <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32.png') }}" />
  <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('favicon-16.png') }}" />
  <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}" />
  <meta name="theme-color" content="#DAA520" />

  @if ($metaRobots !== '')<meta name="robots" content="{!! $metaRobots !!}" />@endif

  <link rel="canonical" href="{!! $canonical !!}" />

  @vite(['resources/css/app.css'])
  {{-- Icons (fa-*) used on the contact, join-us, project and search pages and the enquiry modal. --}}
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
  {{-- Optional: <link href="{{ asset('css/app.css') }}" rel="stylesheet"> --}}
  <style>
    :root {
      --font-display: "Mulish", sans-serif;
      --font-body: "Mulish", sans-serif;
    }

    body,
    .font-sans,
    button,
    input,
    select,
    textarea {
      font-family: var(--font-body);
    }

    h1,
    h2,
    h3,
    .font-serif,
    .font-display {
      font-family: var(--font-display);
      font-weight: 600;
    }

    h4,
    h5,
    h6 {
      font-family: var(--font-body);
      font-weight: 700;
    }
  </style>
  @yield('head')
    @include('includes.fonts')
</head>
<body>

  @include('includes.header')
    @yield('content')
  @if ($seo?->faqs)
    @include('includes.page-faqs', ['faqs' => $seo->faqs])
  @endif
  @include('includes.footer')
  @include('includes.chatbot')

  {{-- Pages @push('scripts') (e.g. the reCAPTCHA loader on the property
       enquiry form); without this stack those scripts were never emitted. --}}
  @stack('scripts')

</body>
</html>

@extends('layout.layout')

@php
    $pageNo = $properties->currentPage();
    $heading = $location->title;
@endphp
@section('title', $location->meta_title ?: $heading . ' | Homax Homes')
@section('description', $location->meta_description ?: $location->default_meta_description)
@section('keywords', (string) $location->meta_keywords)
@section('canonical', $pageNo > 1 ? $location->url . '?page=' . $pageNo : $location->url)
{{-- A page with nothing to list is no use in search results; it returns by itself once a property matches. --}}
@if (!$location->is_active || $properties->isEmpty())
    @section('robots', 'noindex, follow')
@endif

@section('content')
<style>
    /* Plain CSS: the Tailwind build only contains classes it has already seen. */
    .loc-wrap { max-width: 64rem; margin: 0 auto; padding: 3rem 1rem; }
    .loc-intro { color: #4b5563; line-height: 1.75; margin-bottom: 2.5rem; }
    .loc-intro > * + * { margin-top: 1rem; }
    .loc-intro h2, .loc-intro h3 { color: #000080; font-weight: 700; font-size: 1.35rem; }
    .loc-intro ul { list-style: disc; padding-left: 1.5rem; }
    .loc-intro ol { list-style: decimal; padding-left: 1.5rem; }
    .loc-intro a { color: #000080; text-decoration: underline; }
    .loc-count { font-size: 1.5rem; font-weight: 600; margin-bottom: 1rem; }
    .loc-list > * + * { margin-top: 1.5rem; }
    .loc-empty { text-align: center; padding: 2rem; }
    .loc-empty a { color: #000080; font-weight: 600; text-decoration: underline; }
</style>

<section class="bg-[#000080] text-white py-20 text-center px-4">
    <h1 class="text-4xl md:text-5xl font-bold">{{ $heading }}</h1>
</section>

<div class="loc-wrap">
    @if (filled($location->intro) && $pageNo === 1)
        <div class="loc-intro">{!! $location->intro !!}</div>
    @endif

    @if ($properties->isEmpty())
        <div class="loc-empty">
            <p>No projects are listed in {{ $location->name }} right now.</p>
            <p><a href="{{ route('property.search') }}">See all projects</a></p>
        </div>
    @else
        <h2 class="loc-count">{{ $properties->total() }} {{ \Illuminate\Support\Str::plural('project', $properties->total()) }} in {{ $location->name }}</h2>
        <div class="loc-list">
            @foreach ($properties as $property)
                @include('includes.property-card', ['property' => $property])
            @endforeach
        </div>
        <div class="flex justify-center my-12">{{ $properties->links() }}</div>
    @endif
</div>

@if ($location->faqs)
    @include('includes.page-faqs', ['faqs' => $location->faqs])
@endif
@endsection

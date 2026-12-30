@extends('admin.layout')

@section('content')
<div class="content-wrapper">
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6"><h1>Page SEO</h1></div>
                <div class="col-sm-6 text-sm-right">
                    <a href="{{ route('sitemap') }}" target="_blank" rel="noopener" class="btn btn-outline-secondary">View sitemap</a>
                </div>
            </div>
        </div>
    </section>

    @include('admin.partials.alerts')

    <section class="content">
        <div class="container-fluid">
            <div class="card">
                <div class="card-body p-0">
                    <p class="text-muted px-3 pt-3">
                        What Google and social networks show for each page. Pages marked &ldquo;Default&rdquo; use the built-in text.
                        SEO for a single property or blog post is on its own edit form.
                    </p>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>Page</th>
                                    <th>Title</th>
                                    <th>Description</th>
                                    <th>FAQs</th>
                                    <th>Google</th>
                                    <th class="text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($pages as $seo)
                                    <tr>
                                        <td>
                                            <strong>{{ $seo->label }}</strong>
                                            <div class="small"><a href="{{ $seo->url }}" target="_blank" rel="noopener" class="text-muted">{{ $seo->url }}</a></div>
                                        </td>
                                        <td>
                                            {{ $seo->meta_title ?: $seo->default_title }}
                                            @unless ($seo->meta_title) <span class="badge badge-secondary">Default</span> @endunless
                                        </td>
                                        <td>
                                            {{ \Illuminate\Support\Str::limit($seo->meta_description ?: $seo->default_description, 80) }}
                                            @unless ($seo->meta_description) <span class="badge badge-secondary">Default</span> @endunless
                                        </td>
                                        <td>{{ count($seo->faqs ?? []) }}</td>
                                        <td>
                                            @if ($seo->noindex)
                                                <span class="badge badge-warning">Hidden</span>
                                            @else
                                                <span class="badge badge-success">Shown</span>
                                            @endif
                                        </td>
                                        <td class="text-right text-nowrap">
                                            <a href="{{ $seo->url }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary" title="View"><i class="fas fa-external-link-alt"></i></a>
                                            <a href="{{ route('admin.page_seo.edit', $seo->page) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection

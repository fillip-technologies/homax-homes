@extends('admin.layout')

@php
    $faqs = old('faqs', $errors->any() ? [] : ($seo->faqs ?? []));
@endphp

@section('content')
<div class="content-wrapper">
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6"><h1>SEO: {{ $seo->label }}</h1></div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Home</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('admin.page_seo.index') }}">Page SEO</a></li>
                        <li class="breadcrumb-item active">{{ $seo->label }}</li>
                    </ol>
                </div>
            </div>
        </div>
    </section>

    @include('admin.partials.alerts')

    <section class="content">
        <div class="container-fluid">
            <form action="{{ route('admin.page_seo.update', $seo->page) }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')

                <div class="row">
                    <div class="col-lg-8">
                        <div class="card card-primary">
                            <div class="card-header"><h3 class="card-title">Search result</h3></div>
                            <div class="card-body">
                                @include('admin.partials.seo-fields', [
                                    'model' => $seo,
                                    'defaultTitle' => $seo->default_title,
                                    'defaultDescription' => $seo->default_description,
                                    'defaultKeywords' => $seo->default_keywords,
                                    'previewUrl' => $seo->url,
                                ])
                            </div>
                        </div>

                        <div class="card">
                            <div class="card-header"><h3 class="card-title">FAQs</h3></div>
                            <div class="card-body">
                                <p class="text-muted">Shown at the bottom of the page, in this order. With no FAQs the section is hidden.</p>
                                <div id="faqList">
                                    @foreach ($faqs as $i => $faq)
                                        @include('admin.page_seo.faq-row', ['i' => $i, 'faq' => $faq])
                                    @endforeach
                                </div>
                                <button type="button" id="faqAdd" class="btn btn-outline-primary"><i class="fas fa-plus mr-1"></i> Add FAQ</button>
                                <template id="faqTemplate">
                                    @include('admin.page_seo.faq-row', ['i' => '__i__', 'faq' => []])
                                </template>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-4">
                        <div class="card">
                            <div class="card-header"><h3 class="card-title">Sharing &amp; visibility</h3></div>
                            <div class="card-body">
                                <div class="form-group">
                                    <label for="og_image">Social share image</label>
                                    <img src="{{ $seo->image_url ?: asset('assets/og-default.jpg') }}" alt="Current share image" class="img-fluid rounded border mb-2 d-block">
                                    <input type="file" id="og_image" name="og_image" accept=".jpg,.jpeg,.png,.webp" class="form-control-file">
                                    <small class="text-muted">Shown when the page is shared on WhatsApp, Facebook etc. Best size 1200 x 630, up to 2 MB.</small>
                                    @if ($seo->og_image)
                                        <div class="custom-control custom-checkbox mt-2">
                                            <input type="checkbox" class="custom-control-input" id="remove_image" name="remove_image" value="1">
                                            <label class="custom-control-label" for="remove_image">Remove and use the default image</label>
                                        </div>
                                    @endif
                                </div>
                                <div class="custom-control custom-checkbox">
                                    <input type="checkbox" class="custom-control-input" id="noindex" name="noindex" value="1"
                                        @checked($errors->any() ? old('noindex') : $seo->noindex)>
                                    <label class="custom-control-label" for="noindex">Hide this page from Google</label>
                                </div>
                                <small class="text-muted">Adds a &ldquo;noindex&rdquo; tag and removes the page from the sitemap.</small>
                            </div>
                            <div class="card-footer">
                                <button type="submit" class="btn btn-primary btn-block">Save changes</button>
                                <a href="{{ $seo->url }}" target="_blank" rel="noopener" class="btn btn-outline-secondary btn-block">View page</a>
                                <a href="{{ route('admin.page_seo.index') }}" class="btn btn-link btn-block">Back to all pages</a>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </section>
</div>
@endsection

@section('scripts')
<script>
    (function () {
        const list = document.getElementById('faqList');
        let next = {{ count($faqs) ? max(array_map('intval', array_keys($faqs))) + 1 : 0 }};

        document.getElementById('faqAdd').addEventListener('click', () => {
            list.insertAdjacentHTML('beforeend', document.getElementById('faqTemplate').innerHTML.replaceAll('__i__', next++));
            list.lastElementChild.querySelector('input').focus();
        });

        list.addEventListener('click', (e) => {
            const button = e.target.closest('[data-faq]');
            if (!button) return;
            const row = button.closest('.faq-row');
            if (button.dataset.faq === 'remove') row.remove();
            if (button.dataset.faq === 'up' && row.previousElementSibling) row.previousElementSibling.before(row);
            if (button.dataset.faq === 'down' && row.nextElementSibling) row.nextElementSibling.after(row);
        });
    })();
</script>
@endsection

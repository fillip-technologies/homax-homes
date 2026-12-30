@extends('admin.layout')

@php $editing = $location->exists; @endphp

@section('content')
<div class="content-wrapper">
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6"><h1>{{ $editing ? 'Edit Location Page' : 'Add Location Page' }}</h1></div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Home</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('admin.locations.index') }}">Location Pages</a></li>
                        <li class="breadcrumb-item active">{{ $editing ? $location->name : 'Add' }}</li>
                    </ol>
                </div>
            </div>
        </div>
    </section>

    @include('admin.partials.alerts')

    <section class="content">
        <div class="container-fluid">
            <form action="{{ $editing ? route('admin.locations.update', $location) : route('admin.locations.store') }}" method="POST">
                @csrf
                @if ($editing) @method('PUT') @endif

                <div class="row">
                    <div class="col-lg-8">
                        <div class="card card-primary">
                            <div class="card-header"><h3 class="card-title">Page</h3></div>
                            <div class="card-body">
                                <div class="form-group">
                                    <label for="name">Location name <span class="text-danger">*</span></label>
                                    <input type="text" id="name" name="name" maxlength="100" required placeholder="e.g. Kharghar"
                                        class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $location->name) }}">
                                    <small class="text-muted">The page lists every active property whose locality, city or address contains this name.</small>
                                </div>
                                <div class="form-group">
                                    <label for="slug">URL slug</label>
                                    <div class="input-group">
                                        <div class="input-group-prepend"><span class="input-group-text">/locations/</span></div>
                                        <input type="text" id="slug" name="slug" maxlength="100" class="form-control"
                                            placeholder="auto-generated from the name" value="{{ old('slug', $location->slug) }}">
                                    </div>
                                    <small class="text-muted">Changing it changes the page's link, so avoid it once the page is in Google.</small>
                                </div>
                                <div class="form-group">
                                    <label for="heading">Page heading</label>
                                    <input type="text" id="heading" name="heading" maxlength="150" class="form-control"
                                        placeholder="{{ $editing ? $location->default_heading : 'e.g. Residential Projects in Kharghar' }}" value="{{ old('heading', $location->heading) }}">
                                </div>
                                <div class="form-group mb-0">
                                    <label for="intro">Introduction</label>
                                    <textarea id="intro" name="intro" class="form-control">{{ old('intro', $location->intro) }}</textarea>
                                    <small class="text-muted">Write something specific to this area (connectivity, schools, prices). Google may ignore pages that repeat the same text.</small>
                                </div>
                            </div>
                        </div>

                        <div class="card">
                            <div class="card-header"><h3 class="card-title">Search result</h3></div>
                            <div class="card-body">
                                @include('admin.partials.seo-fields', [
                                    'model' => $location,
                                    'defaultTitle' => $editing ? $location->title . ' | Homax Homes' : 'Defaults to the page heading',
                                    'defaultDescription' => $editing ? $location->default_meta_description : 'Defaults to a short description of the location',
                                    'previewUrl' => $editing ? $location->url : url('/locations'),
                                ])
                            </div>
                        </div>

                        @include('admin.partials.faq-editor', ['saved' => $location->faqs])
                    </div>

                    <div class="col-lg-4">
                        <div class="card">
                            <div class="card-header"><h3 class="card-title">Details</h3></div>
                            <div class="card-body">
                                <div class="form-group">
                                    <label for="category">Properties to list</label>
                                    <select id="category" name="category" class="form-control">
                                        <option value="">Residential and commercial</option>
                                        @foreach (\App\Models\LocationPage::CATEGORIES as $category)
                                            <option value="{{ $category }}" @selected(old('category', $location->category) === $category)>{{ $category }} only</option>
                                        @endforeach
                                    </select>
                                    @if ($editing)
                                        <small class="text-muted">{{ $location->properties()->count() }} matching now.</small>
                                    @endif
                                </div>
                                <div class="form-group">
                                    <label for="sort_order">Order</label>
                                    <input type="number" id="sort_order" name="sort_order" min="0" max="9999" class="form-control"
                                        placeholder="auto" value="{{ old('sort_order', $location->sort_order) }}">
                                </div>
                                <div class="custom-control custom-checkbox">
                                    <input type="checkbox" class="custom-control-input" id="is_active" name="is_active" value="1"
                                        @checked($errors->any() ? old('is_active') : $location->is_active)>
                                    <label class="custom-control-label" for="is_active">Show on website</label>
                                </div>
                            </div>
                            <div class="card-footer">
                                <button type="submit" class="btn btn-primary btn-block">{{ $editing ? 'Save changes' : 'Add location' }}</button>
                                @if ($editing)
                                    <a href="{{ $location->url }}" target="_blank" rel="noopener" class="btn btn-outline-secondary btn-block">{{ $location->is_active ? 'View page' : 'Preview' }}</a>
                                @endif
                                <a href="{{ route('admin.locations.index') }}" class="btn btn-link btn-block">Back to all locations</a>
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
    $(function () {
        $('#intro').summernote({
            height: 220,
            toolbar: [
                ['style', ['style']],
                ['font', ['bold', 'italic', 'underline', 'clear']],
                ['para', ['ul', 'ol']],
                ['insert', ['link']],
                ['view', ['codeview']]
            ],
            styleTags: ['p', 'h2', 'h3']
        });
    });
</script>
@endsection

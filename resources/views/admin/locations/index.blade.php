@extends('admin.layout')

@section('content')
<div class="content-wrapper">
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6"><h1>Location Pages</h1></div>
                <div class="col-sm-6 text-sm-right">
                    <a href="{{ route('admin.locations.create') }}" class="btn btn-primary"><i class="fas fa-plus mr-1"></i> Add location</a>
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
                        One page per area, listing its properties automatically. Live pages are linked in the site footer.
                        A page with no matching property is kept out of Google until one is added.
                    </p>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th style="width:60px">Order</th>
                                    <th>Page</th>
                                    <th>Category</th>
                                    <th>Properties</th>
                                    <th>FAQs</th>
                                    <th>Status</th>
                                    <th class="text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($locations as $location)
                                    @php $count = $location->properties()->count(); @endphp
                                    <tr>
                                        <td>{{ $location->sort_order }}</td>
                                        <td>
                                            <strong>{{ $location->title }}</strong>
                                            <div class="small text-muted">/locations/{{ $location->slug }}</div>
                                        </td>
                                        <td>{{ $location->category ?: 'All' }}</td>
                                        <td>{{ $count }}</td>
                                        <td>{{ count($location->faqs ?? []) }}</td>
                                        <td>
                                            @if (!$location->is_active)
                                                <span class="badge badge-secondary">Hidden</span>
                                            @elseif ($count === 0)
                                                <span class="badge badge-warning">Live, not in Google</span>
                                            @else
                                                <span class="badge badge-success">Live</span>
                                            @endif
                                        </td>
                                        <td class="text-right text-nowrap">
                                            <a href="{{ $location->url }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary" title="{{ $location->is_active ? 'View' : 'Preview' }}"><i class="fas fa-external-link-alt"></i></a>
                                            <form method="POST" action="{{ route('admin.locations.toggle', $location) }}" class="d-inline">
                                                @csrf
                                                @method('PUT')
                                                <button type="submit" class="btn btn-sm btn-outline-info">{{ $location->is_active ? 'Hide' : 'Publish' }}</button>
                                            </form>
                                            <a href="{{ route('admin.locations.edit', $location) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                                            <form method="POST" action="{{ route('admin.locations.destroy', $location) }}" class="d-inline"
                                                  onsubmit="return confirm('Delete this location page? Its properties are not affected.')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="7" class="text-center text-muted py-4">No location pages yet.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection

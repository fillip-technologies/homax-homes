{{-- Horizontal property card: search results and location pages. Needs $property with images + details. --}}
@php
    $propertyUrl = route('property.show', $property->slug ?: $property->id);
    $cleanDescription = $property->description 
        ? \Illuminate\Support\Str::limit(trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags(str_replace(['</p>', '<br>', '<br/>', '<br />', '</div>', '</li>'], ' ', $property->description)), ENT_QUOTES, 'UTF-8'))), 200)
        : '';
@endphp
<!-- Property Card -->
<div
    class="property-card group relative w-full bg-white rounded-lg overflow-hidden shadow-[0_4px_20px_rgba(0,0,128,0.15)] hover:shadow-[0_8px_30px_rgba(0,0,128,0.22)] hover:-translate-y-0.5 transition-all duration-300 text-gray-800 flex flex-col md:flex-row cursor-pointer"
    onclick="if (!event.target.closest('a[href^=\'tel:\']')) { window.location.href = '{{ $propertyUrl }}'; }">

    <!-- Stretched Link to make whole card natively clickable & accessible -->
    <a href="{{ $propertyUrl }}" class="absolute inset-0 z-10" aria-label="{{ $property->title }}"></a>

    <!-- Image Section -->
    <div class="md:w-1/3 relative overflow-hidden bg-gray-100">
        <div class="relative w-full h-64 md:h-full">
            @php
                $cardImage = $property->main_image 
                    ? asset($property->main_image) 
                    : ($property->images->isNotEmpty() ? asset($property->images->first()->image_path) : null);
            @endphp
            @if ($cardImage)
                <img src="{{ $cardImage }}"
                    class="absolute inset-0 w-full h-full object-cover"
                    alt="{{ $property->title }}" />
            @else
                <div class="w-full h-full bg-[#F2F4FF] flex items-center justify-center text-[#687386] text-sm">
                    No Image Available
                </div>
            @endif
        </div>

        <!-- Badge -->
        @if ($property->project_status)
            <div
                class="absolute top-0 left-0 bg-[#000080] text-white text-xs font-bold px-2 py-1 rounded-br-lg z-20 pointer-events-none">
                {{ $property->project_status }}
            </div>
        @endif
    </div>

    <!-- Content Section -->
    <div class="md:w-2/3 flex flex-col">
        <!-- Property Title -->
        <div class="px-4 pt-4">
            <h2 class="font-bold text-lg text-gray-900 group-hover:text-[#000080] transition-colors">
                {{ $property->title }}
            </h2>
            <p class="flex items-center text-[#000080] font-semibold mt-1">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 mr-1 text-[#000080] shrink-0"
                    fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M12 11c1.105 0 2-.895 2-2s-.895-2-2-2-2 .895-2 2 .895 2 2 2z" />
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M12 22s8-4.5 8-11a8 8 0 10-16 0c0 6.5 8 11 8 11z" />
                </svg>
                <span class="truncate">{{ $property->address }}, {{ $property->city }} {{ $property->zip_code }}</span>
            </p>
        </div>

        <!-- Property Details Grid -->
        <div class="grid grid-cols-2 md:grid-cols-3 gap-2 px-4 py-3 text-sm">
            <div>
                <p class="text-gray-500">SUPER AREA</p>
                <p class="font-medium">
                    {{ $property->super_area ? $property->super_area . ' sqft' : 'N/A' }}</p>
            </div>
            <div>
                <p class="text-gray-500">CATEGORY</p>
                <p class="font-medium">{{ $property->category ?? 'N/A' }}</p>
            </div>
            <div>
                <p class="text-gray-500">STATUS</p>
                <p class="font-medium">{{ $property->project_status ?? 'N/A' }}</p>
            </div>
            @if ($property->category === 'Commercial')
                <div>
                    <p class="text-gray-500">FURNISHING</p>
                    <p class="font-medium">{{ $property->furnishing ?? 'N/A' }}</p>
                </div>
                <div>
                    <p class="text-gray-500">BATHROOM</p>
                    <p class="font-medium">{{ $property->bathrooms ?? 'N/A' }}</p>
                </div>
            @else
                @php
                    // Every configuration in the project, e.g. "1 BHK, 2 BHK, 3 BHK"
                    $apartmentTypes = $property->details
                        ->map(fn($d) => $d->unit_type ?: ($d->bedrooms ? $d->bedrooms . ' BHK' : null))
                        ->filter()
                        ->unique()
                        ->sortBy(fn($t) => (float) $t)
                        ->implode(', ');
                    if ($apartmentTypes === '' && $property->bedrooms) {
                        $apartmentTypes = $property->bedrooms . ' BHK';
                    }
                    // Balcony counts across the project's units, e.g. "1, 2"
                    $balconies = $property->details->pluck('balconies')
                        ->filter(fn($b) => $b > 0)
                        ->unique()
                        ->sort()
                        ->implode(', ');
                    if ($balconies === '' && $property->balconies > 0) {
                        $balconies = (string) $property->balconies;
                    }
                @endphp
                <div>
                    <p class="text-gray-500">POSSESSION DATE</p>
                    <p class="font-medium">{{ $property->possession_date ? $property->possession_date->format('M Y') : 'N/A' }}</p>
                </div>
                <div>
                    <p class="text-gray-500">APARTMENT</p>
                    <p class="font-medium">{{ $apartmentTypes ?: 'N/A' }}</p>
                </div>
                <div>
                    <p class="text-gray-500">BALCONY</p>
                    <p class="font-medium">{{ $balconies ?: 'N/A' }}</p>
                </div>
            @endif
        </div>

        <!-- Description -->
        <div class="px-4 py-2 text-sm border-t border-gray-200 flex-grow text-gray-600">
            <p>{{ $cleanDescription }}</p>
        </div>

        <!-- Price Section -->
        <div class="px-4 py-3 bg-gray-50 flex justify-between items-center">
            <div>
                <p class="font-bold text-lg text-gray-900">
                    {{ $property->display_price ?? (($property->price_unit ?? '₹') . $property->price) }}</p>
                @if ($property->super_area && is_numeric($property->price))
                    <p class="text-sm text-gray-500">
                        {{ number_format($property->price / $property->super_area) }} per sqft</p>
                @endif
            </div>
            @if ($property->possession_date && $property->category === 'Commercial')
                <div class="text-xs text-[#000080] font-medium">
                    <p>Possession: {{ \Carbon\Carbon::parse($property->possession_date)->format('F Y') }}</p>
                </div>
            @endif
        </div>

        <!-- Action Buttons -->
        <div class="grid grid-cols-2 md:grid-cols-3 divide-x divide-gray-200 border-t border-gray-200 text-sm">
            <div class="py-3 hidden md:block text-center font-medium text-[#000080]">
             ID: {{ $property->property_id }}
            </div>
            <a href="{{ $propertyUrl }}"
                class="relative z-20 py-3 text-center font-medium text-[#000080] hover:text-[#000066] hover:bg-gray-100 transition">
                Get Info
            </a>
            <a href="tel:+919920685877"
                onclick="event.stopPropagation();"
                class="relative z-20 py-3 text-center font-medium text-[#000080] hover:text-[#000066] hover:bg-gray-100 transition">
                Call Now
            </a>
        </div>

    </div>
</div>

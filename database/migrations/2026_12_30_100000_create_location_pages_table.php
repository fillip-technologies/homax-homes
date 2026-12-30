<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Admin > Location Pages: landing pages per area, shown at /locations/{slug}. Starts with three
 * hidden drafts (FAQs from the SEO content document) to be reviewed and published from admin.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('location_pages', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('slug', 120)->unique();
            $table->string('category', 20)->nullable(); // null lists both
            $table->string('heading', 150)->nullable();
            $table->text('intro')->nullable();
            $table->string('meta_title', 100)->nullable();
            $table->string('meta_description', 300)->nullable();
            $table->string('meta_keywords', 500)->nullable();
            $table->json('faqs')->nullable();
            $table->boolean('is_active')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        $drafts = [
            'Kamothe' => [
                ['Where can I find the best Residential Projects in Kamothe?',
                    'Explore residential developments in Kamothe, including Dharmanandan Century 16, and discover thoughtfully designed homes with modern amenities and comfortable living spaces.'],
                ['What types of Property in Kamothe are available for homebuyers?',
                    'You can explore residential apartments with different configurations, amenities, and price ranges to find a property that matches your lifestyle and budget.'],
                ['What residential options are available for people looking for Flats in Kamothe?',
                    'You can explore projects such as Dharmanandan Century 16 and compare available configurations, project specifications and possession timelines.'],
            ],
            'Kharghar' => [
                ['What are the best locations to explore Flats in Kharghar?',
                    'Kharghar offers residential opportunities across developing neighbourhoods, with options suited to different budgets, lifestyles and family requirements.'],
                ['Where can I find 2 BHK Flats in Kharghar and 3 BHK Flats in Kharghar?',
                    'Explore residential developments in Kharghar through Homax Homes to discover available 2 BHK and 3 BHK configurations, compare project features, and find a home that suits your needs.'],
            ],
            'Panvel' => [
                ['Where can I explore Flats for Sale in Panvel?',
                    'Homax Homes helps you discover residential developments in Panvel, offering different apartment configurations and property options to suit your requirements.'],
                ['Why should I consider Flats in Panvel for my next home?',
                    'Panvel offers an evolving residential landscape, developing infrastructure and diverse housing opportunities for families and homebuyers.'],
            ],
        ];

        $order = 0;
        foreach ($drafts as $name => $faqs) {
            DB::table('location_pages')->insert([
                'name' => $name,
                'slug' => strtolower($name),
                'category' => 'Residential',
                'meta_title' => "Residential Projects in $name | Flats for Sale",
                'faqs' => json_encode(array_map(fn ($faq) => ['question' => $faq[0], 'answer' => $faq[1]], $faqs)),
                'is_active' => false,
                'sort_order' => ++$order,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('location_pages');
    }
};

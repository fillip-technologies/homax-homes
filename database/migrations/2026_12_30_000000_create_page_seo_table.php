<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Admin > Page SEO: one row per public page (see PageSeo::PAGES), the SEO fields on
 * the property form, and the permission flag for the section.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('page_seo', function (Blueprint $table) {
            $table->id();
            $table->string('page', 50)->unique();
            $table->string('meta_title', 100)->nullable();
            $table->string('meta_description', 300)->nullable();
            $table->string('meta_keywords', 500)->nullable();
            $table->string('og_image')->nullable();
            $table->boolean('noindex')->default(false);
            $table->json('faqs')->nullable();
            $table->timestamps();
        });

        // TEXT, not VARCHAR: the property table is already wide and MySQL caps the row size.
        Schema::table('full_property_schema', function (Blueprint $table) {
            $table->text('meta_title')->nullable();
            $table->text('meta_description')->nullable();
            $table->text('meta_keywords')->nullable();
        });

        Schema::table('user_permission', function (Blueprint $table) {
            $table->boolean('page_seo')->default(false);
        });

        // Admins who can manage users are full admins; give them the new section.
        DB::table('user_permission')->where('manage_users', 1)->update(['page_seo' => 1]);
    }

    public function down(): void
    {
        Schema::table('user_permission', function (Blueprint $table) {
            $table->dropColumn('page_seo');
        });

        Schema::table('full_property_schema', function (Blueprint $table) {
            $table->dropColumn(['meta_title', 'meta_description', 'meta_keywords']);
        });

        Schema::dropIfExists('page_seo');
    }
};

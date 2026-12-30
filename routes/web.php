<?php

use App\Http\Controllers\AboutMemberController;
use App\Http\Controllers\AccountPasswordController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\BlogCategoryController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\BlogPostController;
use App\Http\Controllers\CareerController;
use App\Http\Controllers\ChatbotController;
use App\Http\Controllers\JobApplicationController;
use App\Http\Controllers\JobOpeningController;
use App\Http\Controllers\LocationPageController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PageSeoController;
use App\Http\Controllers\PropertyDetailsController;
use App\Http\Controllers\PropertyInquiryController;
use App\Http\Controllers\PropertyListingController;
use App\Http\Controllers\OurTeamController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\SiteSettingController;
use App\Http\Controllers\TestimonialController;
use App\Http\Controllers\UserPermissionController;
use Illuminate\Support\Facades\Route;

        

Route::get('/', [PropertyListingController::class, 'indexwelcome'])->name('home');
Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');
Route::get('/site/hero', [SiteSettingController::class, 'hero'])->name('site.hero');
Route::get('/search', [PropertyListingController::class, 'search'])->name('property.search');
Route::post('/properties/{property}/inquiry', [PropertyInquiryController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('property.inquiry.store');
Route::post('/chatbot', ChatbotController::class)
    ->middleware('throttle:chatbot')
    ->name('chatbot');
Route::get('/contact', [PageController::class, 'contact'])->name('contact');
Route::post('/contact', [PropertyInquiryController::class, 'storeContact'])
    ->middleware('throttle:5,1')
    ->name('contact.store');
Route::get('/careers', [CareerController::class, 'index'])->name('careers');
Route::post('/careers/apply', [JobApplicationController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('careers.apply');
Route::get('/careers/{slug}', [CareerController::class, 'show'])
    ->where('slug', '^[a-zA-Z0-9\-_]+$')
    ->name('careers.show');
// The old "Join Us" page now lives at /careers.
Route::permanentRedirect('/join-us', '/careers')->name('joinus');
Route::post('/join-us', [JobApplicationController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('joinus.store');
Route::get('/associates-us', [PageController::class, 'associatewithus'])->name('associatewithus');
Route::post('/associates-us', [PropertyInquiryController::class, 'storeAssociate'])
    ->middleware('throttle:5,1')
    ->name('associatewithus.store');
Route::get('/about-us', [AboutMemberController::class, 'show'])->name('about');
Route::get('/our-team', [PageController::class, 'ourteam'])->name('ourteam');
Route::get('/blog', [BlogController::class, 'index'])->name('blog');
Route::get('/blog/{slug}', [BlogController::class, 'show'])->name('blog.show');
Route::get('/locations/{slug}', [LocationPageController::class, 'show'])->name('locations.show');

// Admin routes
Route::group(['prefix' => 'admin'], function () {
    // Routes for guests (login)
    Route::group(['middleware' => 'admin.guest'], function () {
        Route::get('login', [AdminController::class, 'index'])->name('admin.login');
        Route::post('login', [AdminController::class, 'authenticate'])
            ->middleware('throttle:10,1')
            ->name('admin.authenticate');
    });

    // Routes for authenticated admins
    Route::group(['middleware' => 'admin.auth'], function () {
        Route::get('dashboard', [AdminController::class, 'dashboard'])->name('admin.dashboard');
        Route::get('logout', [AdminController::class, 'logout'])->name('admin.logout');

        // Update a password (own account, or another admin's for admins who manage users); checked in the controller.
        Route::get('users/{user}/password', [AccountPasswordController::class, 'edit'])->name('admin.password.edit');
        Route::put('users/{user}/password', [AccountPasswordController::class, 'update'])->name('admin.password.update');

        Route::get('site-settings', [SiteSettingController::class, 'edit'])->name('admin.settings.edit');
        Route::post('site-settings', [SiteSettingController::class, 'update'])->name('admin.settings.update');
        Route::delete('site-settings', [SiteSettingController::class, 'reset'])->name('admin.settings.reset');

        // Home page "About Homax Homes" section text
        Route::post('site-settings/about', [SiteSettingController::class, 'updateAbout'])->name('admin.about.update');
        Route::delete('site-settings/about', [SiteSettingController::class, 'resetAbout'])->name('admin.about.reset');

        // Footer "About Homax Homes Commercial Real Estate" text block
        Route::post('site-settings/footer-about', [SiteSettingController::class, 'updateFooterAbout'])->name('admin.footer.update');
        Route::delete('site-settings/footer-about', [SiteSettingController::class, 'resetFooterAbout'])->name('admin.footer.reset');

        // About Us page people
        Route::get('about-members', [AboutMemberController::class, 'index'])->name('admin.about_members.index');
        Route::post('about-members', [AboutMemberController::class, 'store'])->name('admin.about_members.store');
        Route::put('about-members/{member}', [AboutMemberController::class, 'update'])->name('admin.about_members.update');
        Route::delete('about-members/{member}', [AboutMemberController::class, 'destroy'])->name('admin.about_members.destroy');

        // Home page "What Our Clients Say" cards
        Route::post('site-settings/testimonials', [TestimonialController::class, 'store'])->name('admin.testimonials.store');
        Route::put('site-settings/testimonials/{testimonial}', [TestimonialController::class, 'update'])->name('admin.testimonials.update');
        Route::delete('site-settings/testimonials/{testimonial}', [TestimonialController::class, 'destroy'])->name('admin.testimonials.destroy');

        // Add new property
        Route::middleware('check.permission:add_now')->group(function () {
            Route::get('propertylisting', [PropertyListingController::class, 'index'])->name('admin.propertylisting');
            Route::post('propertylisting/store', [PropertyListingController::class, 'store'])->name('admin.propertylisting.store');
        });

        // All properties
        Route::middleware('check.permission:all_property')->group(function () {
            Route::get('properties', [PropertyListingController::class, 'list'])->name('admin.properties.list');
        });

        // Featured properties
        Route::middleware('check.permission:featured_image')->group(function () {
            Route::get('propertiesfeatured', [PropertyListingController::class, 'indexfeatured'])->name('admin.properties.indexfeatured');
            Route::get('propertiesfetured', [PropertyListingController::class, 'indexfetured'])->name('admin.properties.indexfetured');
        });

        // Edit / update / delete a property (reachable from both property lists)
        Route::middleware('check.permission:all_property,featured_image')->group(function () {
            Route::get('properties/{property}/edit', [PropertyListingController::class, 'edit'])->name('admin.properties.edit');
            Route::put('properties/{property}/toggle', [PropertyListingController::class, 'toggleStatus'])->name('admin.properties.toggleStatus');
            Route::put('properties/{property}', [PropertyListingController::class, 'update'])->name('admin.properties.update');
            Route::post('properties/{property}/images', [PropertyListingController::class, 'addImages'])->name('admin.properties.addImages');
            Route::post('properties/images/{image}/replace', [PropertyListingController::class, 'replaceImage'])->name('admin.properties.replaceImage');
            Route::delete('properties/images/{image}', [PropertyListingController::class, 'deleteImage'])->name('admin.properties.deleteImage');
            Route::delete('properties/{property}', [PropertyListingController::class, 'destroy'])->name('admin.properties.destroy');
        });

        // Inquiries
        Route::middleware('check.permission:property_image')->group(function () {
            Route::get('inquiryformlist', [PropertyInquiryController::class, 'inquiryForm'])->name('admin.inquiryformlist');
            Route::get('enquiryformlist', [PropertyInquiryController::class, 'enquiryForm'])->name('admin.enquiryformlist');
        });

        // User permissions
        Route::middleware('check.permission:manage_users')->group(function () {
            Route::get('/user-permission', [UserPermissionController::class, 'index'])->name('user_permission.index');
            Route::get('/user-permission/create', [UserPermissionController::class, 'create'])->name('user_permission.create');
            Route::post('/user-permission/store', [UserPermissionController::class, 'store'])->name('user_permission.store');
            Route::get('/user-permission/{user}/edit', [UserPermissionController::class, 'edit'])->name('user_permission.edit');
            Route::put('/user-permission/{user}', [UserPermissionController::class, 'update'])->name('user_permission.update');
        });

        // Blog posts and categories
        Route::middleware('check.permission:blog')->prefix('blog')->name('admin.blog.')->group(function () {
            Route::get('posts', [BlogPostController::class, 'index'])->name('posts.index');
            Route::get('posts/create', [BlogPostController::class, 'create'])->name('posts.create');
            Route::post('posts', [BlogPostController::class, 'store'])->name('posts.store');
            Route::post('posts/upload-image', [BlogPostController::class, 'uploadImage'])->name('posts.upload');
            Route::get('posts/{post}/edit', [BlogPostController::class, 'edit'])->name('posts.edit');
            Route::put('posts/{post}', [BlogPostController::class, 'update'])->name('posts.update');
            Route::put('posts/{post}/publish', [BlogPostController::class, 'togglePublish'])->name('posts.publish');
            Route::put('posts/{post}/feature', [BlogPostController::class, 'toggleFeatured'])->name('posts.feature');
            Route::delete('posts/{post}', [BlogPostController::class, 'destroy'])->name('posts.destroy');

            Route::get('categories', [BlogCategoryController::class, 'index'])->name('categories.index');
            Route::post('categories', [BlogCategoryController::class, 'store'])->name('categories.store');
            Route::put('categories/{category}', [BlogCategoryController::class, 'update'])->name('categories.update');
            Route::delete('categories/{category}', [BlogCategoryController::class, 'destroy'])->name('categories.destroy');
        });

        // Careers: job openings shown on /careers
        Route::middleware('check.permission:careers')->prefix('careers')->name('admin.careers.')->group(function () {
            Route::get('/', [JobOpeningController::class, 'index'])->name('index');
            Route::get('applications', [JobApplicationController::class, 'index'])->name('applications.index');
            Route::get('applications/{application}/{file}', [JobApplicationController::class, 'download'])
                ->whereIn('file', array_keys(\App\Models\JobApplication::FILES))
                ->name('applications.file');
            Route::delete('applications/{application}', [JobApplicationController::class, 'destroy'])->name('applications.destroy');
            Route::get('create', [JobOpeningController::class, 'create'])->name('create');
            Route::post('/', [JobOpeningController::class, 'store'])->name('store');
            Route::get('{opening}/edit', [JobOpeningController::class, 'edit'])->name('edit');
            Route::put('{opening}', [JobOpeningController::class, 'update'])->name('update');
            Route::put('{opening}/toggle', [JobOpeningController::class, 'toggle'])->name('toggle');
            Route::delete('{opening}', [JobOpeningController::class, 'destroy'])->name('destroy');
        });

        // Landing pages per area (same permission as Page SEO)
        Route::middleware('check.permission:page_seo')->prefix('locations')->name('admin.locations.')->group(function () {
            Route::get('/', [LocationPageController::class, 'index'])->name('index');
            Route::get('create', [LocationPageController::class, 'create'])->name('create');
            Route::post('/', [LocationPageController::class, 'store'])->name('store');
            Route::get('{location}/edit', [LocationPageController::class, 'edit'])->name('edit');
            Route::put('{location}', [LocationPageController::class, 'update'])->name('update');
            Route::put('{location}/toggle', [LocationPageController::class, 'toggle'])->name('toggle');
            Route::delete('{location}', [LocationPageController::class, 'destroy'])->name('destroy');
        });

        // SEO of the fixed public pages
        Route::middleware('check.permission:page_seo')->prefix('page-seo')->name('admin.page_seo.')->group(function () {
            Route::get('/', [PageSeoController::class, 'index'])->name('index');
            Route::get('{page}', [PageSeoController::class, 'edit'])
                ->whereIn('page', array_keys(\App\Models\PageSeo::PAGES))->name('edit');
            Route::put('{page}', [PageSeoController::class, 'update'])
                ->whereIn('page', array_keys(\App\Models\PageSeo::PAGES))->name('update');
        });

        // Our team
        Route::middleware('check.permission:our_team')->group(function () {
            Route::get('/our_team', [OurTeamController::class, 'index'])->name('our_team.index');
            Route::get('/our_team/create', [OurTeamController::class, 'create'])->name('our_team.create');
            Route::post('/our_team', [OurTeamController::class, 'store'])->name('our_team.store');
            Route::get('/our_team/{our_team}/edit', [OurTeamController::class, 'edit'])->name('our_team.edit');
            Route::put('/our_team/{our_team}', [OurTeamController::class, 'update'])->name('our_team.update');
            Route::delete('/our_team/{our_team}', [OurTeamController::class, 'destroy'])->name('our_team.destroy');
        });
    });
});

Route::get('/{slug}', [PropertyDetailsController::class, 'index'])
    ->where('slug', '^[a-zA-Z0-9\-_]+$')
    ->name('property.show');

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| The website's tables, matching what the React site reads and writes.
| Ids are UUIDs so rows imported from Supabase keep their ids.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admin_users', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id')->unique();
            $table->timestamp('created_at')->nullable()->useCurrent();
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });

        Schema::create('projects', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('title_ar');
            $table->string('title_en');
            $table->text('short_description_ar')->nullable();
            $table->text('short_description_en')->nullable();
            $table->longText('description_ar')->nullable();
            $table->longText('description_en')->nullable();
            $table->string('category')->nullable();
            $table->string('status')->default('ongoing');
            $table->text('cover_image_url')->nullable();
            $table->string('location_ar')->nullable();
            $table->string('location_en')->nullable();
            $table->decimal('funding_goal', 14, 2)->default(0);
            $table->decimal('amount_raised', 14, 2)->default(0);
            $table->string('currency', 10)->default('USD');
            $table->integer('expected_beneficiaries')->default(0);
            $table->text('donation_url')->nullable();
            $table->boolean('donation_enabled')->default(false);
            $table->date('start_date')->nullable();
            $table->date('target_date')->nullable();
            $table->boolean('featured')->default(false);
            $table->integer('display_order')->default(0);
            $table->timestamp('created_at')->nullable()->useCurrent();
        });

        Schema::create('initiatives', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('title_ar');
            $table->string('title_en');
            $table->longText('description_ar')->nullable();
            $table->longText('description_en')->nullable();
            $table->text('cover_image_url')->nullable();
            $table->string('category')->nullable();
            $table->string('status')->default('ongoing');
            $table->integer('beneficiaries')->default(0);
            $table->date('implementation_date')->nullable();
            $table->string('location_ar')->nullable();
            $table->string('location_en')->nullable();
            $table->integer('display_order')->default(0);
            $table->boolean('featured')->default(false);
            $table->timestamp('created_at')->nullable()->useCurrent();
        });

        Schema::create('initiative_images', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('initiative_id')->index();
            $table->text('image_url');
            $table->text('caption_ar')->nullable();
            $table->text('caption_en')->nullable();
            $table->integer('display_order')->default(0);
            $table->timestamp('created_at')->nullable()->useCurrent();
            $table->foreign('initiative_id')->references('id')->on('initiatives')->cascadeOnDelete();
        });

        Schema::create('initiative_videos', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('initiative_id')->index();
            $table->text('video_url');
            $table->string('video_type')->default('youtube');
            $table->string('title_ar')->nullable();
            $table->string('title_en')->nullable();
            $table->text('description_ar')->nullable();
            $table->text('description_en')->nullable();
            $table->text('thumbnail_url')->nullable();
            $table->integer('display_order')->default(0);
            $table->timestamp('created_at')->nullable()->useCurrent();
            $table->foreign('initiative_id')->references('id')->on('initiatives')->cascadeOnDelete();
        });

        Schema::create('gallery_images', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->text('image_url');
            $table->text('caption_ar')->nullable();
            $table->text('caption_en')->nullable();
            $table->integer('display_order')->default(0);
            $table->timestamp('created_at')->nullable()->useCurrent();
        });

        Schema::create('services', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->integer('number')->default(0);
            $table->string('title_ar');
            $table->string('title_en');
            $table->text('description_ar')->nullable();
            $table->text('description_en')->nullable();
            $table->string('accent_color')->nullable();
            $table->string('icon_name')->nullable();
            $table->string('category_slug')->nullable();
            $table->integer('display_order')->default(0);
            $table->timestamp('created_at')->nullable()->useCurrent();
        });

        Schema::create('partners', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type')->default('organization');
            $table->string('name_ar')->nullable();
            $table->string('name_en')->nullable();
            $table->string('role_ar')->nullable();
            $table->string('role_en')->nullable();
            $table->text('image_url')->nullable();
            $table->text('website_url')->nullable();
            $table->integer('display_order')->default(0);
            $table->boolean('enabled')->default(true);
            $table->timestamp('created_at')->nullable()->useCurrent();
        });

        Schema::create('impact_stats', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('label_ar');
            $table->string('label_en');
            $table->bigInteger('value')->default(0);
            $table->string('suffix')->nullable();
            $table->integer('display_order')->default(0);
            $table->boolean('enabled')->default(true);
            $table->timestamp('created_at')->nullable()->useCurrent();
        });

        Schema::create('site_settings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('key')->unique();
            $table->longText('value')->nullable();
            $table->timestamp('created_at')->nullable()->useCurrent();
        });

        Schema::create('contact_messages', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('email');
            $table->string('phone')->nullable();
            $table->text('message');
            $table->string('status')->default('new');
            $table->timestamp('created_at')->nullable()->useCurrent();
        });

        Schema::create('newsletter_subscribers', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('email')->unique();
            $table->timestamp('created_at')->nullable()->useCurrent();
        });
    }

    public function down(): void
    {
        foreach ([
            'newsletter_subscribers', 'contact_messages', 'site_settings', 'impact_stats',
            'partners', 'services', 'gallery_images', 'initiative_videos', 'initiative_images',
            'initiatives', 'projects', 'admin_users',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }
};

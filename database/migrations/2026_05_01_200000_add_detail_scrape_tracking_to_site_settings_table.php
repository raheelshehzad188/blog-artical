<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('site_settings', function (Blueprint $table) {
            $table->unsignedBigInteger('detail_scrape_last_post_id')->nullable()->after('last_processed_post_id');
            $table->string('detail_scrape_last_title')->nullable()->after('detail_scrape_last_post_id');
            $table->string('detail_scrape_last_slug')->nullable()->after('detail_scrape_last_title');
            $table->text('detail_scrape_last_source_url')->nullable()->after('detail_scrape_last_slug');
            $table->timestamp('detail_scrape_last_at')->nullable()->after('detail_scrape_last_source_url');
        });
    }

    public function down(): void
    {
        Schema::table('site_settings', function (Blueprint $table) {
            $table->dropColumn([
                'detail_scrape_last_post_id',
                'detail_scrape_last_title',
                'detail_scrape_last_slug',
                'detail_scrape_last_source_url',
                'detail_scrape_last_at',
            ]);
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('site_settings', function (Blueprint $table) {
            $table->id();
            $table->string('site_name')->default('Arabic Blog');
            $table->string('logo_url')->nullable();
            $table->string('primary_color')->default('#0f766e');
            $table->string('accent_color')->default('#f59e0b');
            $table->string('text_color')->default('#111827');
            $table->string('background_color')->default('#f8fafc');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('site_settings');
    }
};

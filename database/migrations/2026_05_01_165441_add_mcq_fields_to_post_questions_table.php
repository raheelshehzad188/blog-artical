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
        Schema::table('post_questions', function (Blueprint $table) {
            $table->foreignId('post_id')->after('id')->constrained()->cascadeOnDelete();
            $table->text('question')->after('post_id');
            $table->string('option_a')->after('question');
            $table->string('option_b')->after('option_a');
            $table->string('option_c')->after('option_b');
            $table->string('option_d')->after('option_c');
            $table->enum('correct_option', ['a', 'b', 'c', 'd'])->after('option_d');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('post_questions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('post_id');
            $table->dropColumn([
                'question',
                'option_a',
                'option_b',
                'option_c',
                'option_d',
                'correct_option',
            ]);
        });
    }
};

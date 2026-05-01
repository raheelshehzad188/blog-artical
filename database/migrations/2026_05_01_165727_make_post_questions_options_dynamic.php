<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('post_questions', function (Blueprint $table) {
            $table->json('options')->nullable()->after('question');
            $table->string('correct_option')->change();
        });

        DB::table('post_questions')->orderBy('id')->chunkById(100, function ($questions): void {
            foreach ($questions as $question) {
                $options = array_values(array_filter([
                    $question->option_a ?? null,
                    $question->option_b ?? null,
                    $question->option_c ?? null,
                    $question->option_d ?? null,
                ]));

                $correctMap = ['a' => 0, 'b' => 1, 'c' => 2, 'd' => 3];
                $correctIndex = $correctMap[$question->correct_option] ?? 0;
                $correctIndex = min($correctIndex, max(count($options) - 1, 0));

                $formattedOptions = array_map(
                    fn (string $text) => ['text' => $text],
                    $options
                );

                DB::table('post_questions')
                    ->where('id', $question->id)
                    ->update([
                        'options' => json_encode($formattedOptions),
                        'correct_option' => (string) $correctIndex,
                    ]);
            }
        });

        Schema::table('post_questions', function (Blueprint $table) {
            $table->dropColumn(['option_a', 'option_b', 'option_c', 'option_d']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('post_questions', function (Blueprint $table) {
            $table->string('option_a')->nullable();
            $table->string('option_b')->nullable();
            $table->string('option_c')->nullable();
            $table->string('option_d')->nullable();
        });

        DB::table('post_questions')->orderBy('id')->chunkById(100, function ($questions): void {
            foreach ($questions as $question) {
                $options = json_decode($question->options ?? '[]', true) ?: [];

                DB::table('post_questions')
                    ->where('id', $question->id)
                    ->update([
                        'option_a' => $options[0]['text'] ?? null,
                        'option_b' => $options[1]['text'] ?? null,
                        'option_c' => $options[2]['text'] ?? null,
                        'option_d' => $options[3]['text'] ?? null,
                        'correct_option' => match ((int) $question->correct_option) {
                            0 => 'a',
                            1 => 'b',
                            2 => 'c',
                            default => 'd',
                        },
                    ]);
            }
        });

        Schema::table('post_questions', function (Blueprint $table) {
            $table->dropColumn('options');
            $table->enum('correct_option', ['a', 'b', 'c', 'd'])->change();
        });
    }
};

<?php

declare(strict_types=1);

use Domain\Projects\Support\ProjectLetters;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Gives every project the few letters that stand before the number of its tasks, made from its name.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', static function (Blueprint $table): void {
            $table->string('short_name', 5)->nullable();
        });

        $taken = [];

        foreach (DB::table('projects')->orderBy('number')->pluck('name', 'id') as $id => $name) {
            $letters = ProjectLetters::of($name, $taken);
            $taken[] = $letters;

            DB::table('projects')->where('id', $id)->update(['short_name' => $letters]);
        }

        Schema::table('projects', static function (Blueprint $table): void {
            $table->string('short_name', 5)->nullable(false)->change();
            $table->unique('short_name');
        });
    }

    public function down(): void
    {
        Schema::table('projects', static function (Blueprint $table): void {
            $table->dropColumn('short_name');
        });
    }
};

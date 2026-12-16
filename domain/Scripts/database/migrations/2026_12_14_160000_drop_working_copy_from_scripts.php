<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Drops the draft a script kept on the server. A draft that differs from the script is kept as a version first, followed
 * by the script's own text again, so nothing is lost and what runs does not change.
 */
return new class extends Migration
{
    /**
     * @return void
     */
    public function up(): void
    {
        $drafts = DB::table('scripts')->whereNotNull('working_copy')->whereColumn('working_copy', '!=', 'source')->get();

        foreach ($drafts as $script) {
            $newest = DB::table('script_revisions')->where('script_id', $script->id)->orderByDesc('number')->first();
            $number = (int) ($newest->number ?? 0);
            $compiled = $newest->compiled ?? null;

            $this->addRevision($script, $number + 1, $script->working_copy, null);
            $this->addRevision($script, $number + 2, $script->source, $compiled);
        }

        Schema::table('scripts', function (Blueprint $table): void {
            $table->dropColumn('working_copy');
        });
    }

    /**
     * @param  stdClass  $script
     * @param  int  $number
     * @param  string  $source
     * @param  string|null  $compiled
     * @return void
     */
    private function addRevision(object $script, int $number, string $source, string|null $compiled = null): void
    {
        DB::table('script_revisions')->insert([
            'id' => strtolower((string) Str::ulid()),
            'script_id' => $script->id,
            'actor_id' => $script->actor_id,
            'number' => $number,
            'source' => $source,
            'compiled' => $compiled,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
};

<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\Expression;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Gives each version of a text the time somebody wrote in it last. The newest version of a text takes the time its
 * record was changed last, and every earlier one the time it was made.
 */
final class RevisionTimeMigration extends Migration
{
    /**
     * @param  string  $revisions  the table with the versions
     * @param  string  $texts  the table with the records the versions are of
     * @param  string  $textId  the column of a version that names its record
     */
    public function __construct(
        private readonly string $revisions,
        private readonly string $texts,
        private readonly string $textId,
    ) {}

    /**
     * Adds the time and fills it for the versions there are.
     */
    public function up(): void
    {
        Schema::table($this->revisions, static function (Blueprint $table): void {
            $table->timestampTz('updated_at')->nullable();
        });

        DB::table($this->revisions)->update(['updated_at' => new Expression('created_at')]);

        DB::table("{$this->revisions} as revision")
            ->join("{$this->texts} as written", 'written.id', '=', "revision.{$this->textId}")
            ->whereNotExists(fn (Builder $newer): Builder => $newer->from("{$this->revisions} as newer")
                ->whereColumn("newer.{$this->textId}", "revision.{$this->textId}")
                ->whereColumn('newer.number', '>', 'revision.number'))
            ->updateFrom(['updated_at' => new Expression('written.updated_at')]);

        Schema::table($this->revisions, static function (Blueprint $table): void {
            $table->timestampTz('updated_at')->nullable(false)->change();
        });
    }

    /**
     * Takes the time off again.
     */
    public function down(): void
    {
        Schema::table($this->revisions, static function (Blueprint $table): void {
            $table->dropColumn('updated_at');
        });
    }
}

<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use Illuminate\Database\Migrations\Migration;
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

    public function up(): void
    {
        Schema::table($this->revisions, static function (Blueprint $table): void {
            $table->timestampTz('updated_at')->nullable();
        });

        DB::statement(<<<SQL
            update {$this->revisions} revision set updated_at = case
                when exists (
                    select from {$this->revisions} newer
                    where newer.{$this->textId} = revision.{$this->textId} and newer.number > revision.number
                ) then revision.created_at
                else text.updated_at
            end
            from {$this->texts} text where text.id = revision.{$this->textId}
            SQL);

        Schema::table($this->revisions, static function (Blueprint $table): void {
            $table->timestampTz('updated_at')->nullable(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table($this->revisions, static function (Blueprint $table): void {
            $table->dropColumn('updated_at');
        });
    }
}

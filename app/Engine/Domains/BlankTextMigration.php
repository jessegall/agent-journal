<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Lets the texts of a domain's tables be null, on a journal that was installed while a missing one was stored as blank.
 */
abstract class BlankTextMigration extends Migration
{
    /**
     * The pattern of a text with at least one character.
     */
    private const string ANY_CHARACTERS = '_%';

    /**
     * The columns that hold a text that may be missing, by their table.
     *
     * @return array<string, list<string>>
     */
    abstract protected function columns(): array;

    /**
     * Makes each column nullable, without a default, and empties it where it holds a blank text.
     */
    public function up(): void
    {
        foreach ($this->columns() as $table => $columns) {
            $types = array_column(Schema::getColumns($table), 'type', 'name');
            $changedTypes = array_intersect_key($types, array_flip($columns));

            Schema::table($table, static function (Blueprint $blueprint) use ($changedTypes): void {
                foreach ($changedTypes as $column => $type) {
                    $blueprint->rawColumn($column, $type)->nullable()->change();
                }
            });

            foreach ($columns as $column) {
                $this->emptyBlanks($table, $column);
            }
        }
    }

    /**
     * Empties the column of the table where it holds a blank text.
     */
    private function emptyBlanks(string $table, string $column): void
    {
        DB::table($table)->whereNotLike($column, self::ANY_CHARACTERS)->update([$column => null]);
    }
}

<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Gives the tables, their indexes and foreign keys the new name of the extension, and keeps their rows.
 */
return new class extends Migration
{
    private const array TABLES = [
        'box_org_teams' => 'box_organization_teams',
    ];

    public function up(): void
    {
        foreach (self::TABLES as $old => $new) {
            $this->rename($old, $new);
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $old => $new) {
            $this->rename($new, $old);
        }
    }

    private function rename(string $from, string $to): void
    {
        Schema::rename($from, $to);

        foreach (Schema::getForeignKeys($to) as $key) {
            if (str_starts_with($key['name'], "{$from}_")) {
                $name = $to.substr($key['name'], strlen($from));

                DB::statement("alter table \"{$to}\" rename constraint \"{$key['name']}\" to \"{$name}\"");
            }
        }

        foreach (Schema::getIndexes($to) as $index) {
            if (str_starts_with($index['name'], "{$from}_")) {
                $name = $to.substr($index['name'], strlen($from));

                Schema::table($to, static fn (Blueprint $table) => $table->renameIndex($index['name'], $name));
            }
        }
    }
};

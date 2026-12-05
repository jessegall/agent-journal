<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Stored records name the problems models by the Problems domain's aliases, and a granted policy by its domain class.
 */
return new class extends Migration
{
    private const string CORE_PREFIX = 'core.problems.';

    private const string DOMAIN_PREFIX = 'problems.';

    public function up(): void
    {
        $this->renamePrefix(self::CORE_PREFIX, self::DOMAIN_PREFIX);
        $this->renamePolicies('App\\\\Problems\\\\', 'Domain\\\\Problems\\\\');
    }

    public function down(): void
    {
        $this->renamePrefix(self::DOMAIN_PREFIX, self::CORE_PREFIX);
        $this->renamePolicies('Domain\\\\Problems\\\\', 'App\\\\Problems\\\\');
    }

    /**
     * Renames the alias prefix in every column that names a record's type.
     */
    private function renamePrefix(string $from, string $to): void
    {
        $columns = DB::table('information_schema.columns')
            ->whereRaw('table_schema = current_schema()')
            ->where('column_name', 'like', '%\\_type')
            ->whereIn('data_type', ['character varying', 'text'])
            ->get(['table_name', 'column_name']);

        foreach ($columns as $column) {
            $table = $column->table_name;
            $name = $column->column_name;

            DB::update(
                "update \"{$table}\" set \"{$name}\" = ? || substr(\"{$name}\", ?) where \"{$name}\" like ?",
                [$to, strlen($from) + 1, $from.'%'],
            );
        }
    }

    /**
     * Renames the namespace of the problems policy a profile grants, as its stored JSON spells it.
     */
    private function renamePolicies(string $from, string $to): void
    {
        $pattern = '%'.str_replace('\\', '\\\\', $from).'%';

        DB::update(
            'update profile_revisions set "authorization" = replace(cast("authorization" as text), ?, ?)::json '
            .'where cast("authorization" as text) like ?',
            [$from, $to, $pattern],
        );
    }
};

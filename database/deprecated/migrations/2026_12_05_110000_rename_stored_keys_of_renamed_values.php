<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Stored values say the names their classes use now: a budget's temporary bytes, a receipt's segments, the origins a
 * turn holds back and the dock entry policy a profile grants.
 */
return new class extends Migration
{
    /**
     * @var list<array{table: string, column: string, from: string, to: string}>
     */
    private const array RENAMES = [
        ['table' => 'profile_revisions', 'column' => 'start_policy', 'from' => 'tmp_bytes', 'to' => 'temporary_bytes'],
        ['table' => 'session_policies', 'column' => 'execution_policy', 'from' => 'tmp_bytes', 'to' => 'temporary_bytes'],
        ['table' => 'shell_receipts', 'column' => 'result', 'from' => 'parts', 'to' => 'segments'],
        ['table' => 'agent_stacks', 'column' => 'frames', 'from' => 'parked', 'to' => 'held'],
    ];

    public function up(): void
    {
        foreach (self::RENAMES as $rename) {
            $this->renameKey($rename['table'], $rename['column'], $rename['from'], $rename['to']);
        }

        DB::update(
            'update profile_revisions set "authorization" = replace(cast("authorization" as text), ?, ?)::json where cast("authorization" as text) like ?',
            ['DockPlacementPolicy', 'DockEntryPolicy', '%DockPlacementPolicy%'],
        );
    }

    private function renameKey(string $table, string $column, string $from, string $to): void
    {
        $records = DB::table($table)->select(['id', $column])->whereNotNull($column)->lazyById(100);

        foreach ($records as $record) {
            $stored = (string) $record->{$column};

            if (! str_contains($stored, "\"{$from}\"")) {
                continue;
            }

            $value = json_decode($stored, flags: JSON_THROW_ON_ERROR);
            $renamed = $this->renamedIn($value, $from, $to);
            $encoded = json_encode($renamed, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

            DB::table($table)->where('id', $record->id)->update([$column => $encoded]);
        }
    }

    private function renamedIn(mixed $value, string $from, string $to): mixed
    {
        if (is_array($value)) {
            return array_map(fn (mixed $item) => $this->renamedIn($item, $from, $to), $value);
        }

        if (! $value instanceof stdClass) {
            return $value;
        }

        $renamed = new stdClass();

        foreach (get_object_vars($value) as $key => $item) {
            $name = $key === $from ? $to : $key;
            $renamed->{$name} = $this->renamedIn($item, $from, $to);
        }

        return $renamed;
    }
};

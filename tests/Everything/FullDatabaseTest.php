<?php

declare(strict_types=1);

namespace Tests\Everything;

use Illuminate\Support\Facades\DB;
use Tests\Everything\Database\JournalShapes;
use Tests\Support\Attributes\WalkerTest;
use Tests\Support\QueryPlans\GrowingTables;

/**
 * The full database holds more of everything that grows than one query may give back, so a query that reads it all
 * fails.
 */
#[WalkerTest]
final class FullDatabaseTest extends FullDatabaseTestCase
{
    /**
     * The fewest records of a table that grows.
     */
    private const int FEWEST = 600;

    /**
     * The tables that grow no further than another one that stays small, each with that one.
     */
    private const array BOUND = ['described_services' => 'one for each account, of which a user connects a few'];

    public function test_it_holds_many_records_of_everything_that_grows(): void
    {
        $counts = [];

        foreach (array_diff(GrowingTables::names(), array_keys(self::BOUND)) as $table) {
            $counts[$table] = DB::table($table)->count();
        }

        $few = array_filter($counts, static fn (int $count): bool => $count <= self::FEWEST);

        $this->assertSame(
            [],
            $few,
            'Say in MakesWholeJournal how one record of these is made: the copies follow by themselves.',
        );
    }

    public function test_one_agent_has_hundreds_below_it_five_deep(): void
    {
        $levels = DB::select(<<<'SQL'
            with recursive family as (
                select id, id as top, 0 as level from agents where parent_id is null
                union all
                select a.id, f.top, f.level + 1 from agents a join family f on a.parent_id = f.id
            )
            select count(*) - 1 as below, max(level) as deepest from family group by top order by below desc limit 1
            SQL);

        $this->assertGreaterThanOrEqual(JournalShapes::AGENTS_BELOW, $levels[0]->below);
        $this->assertGreaterThanOrEqual(JournalShapes::LEVELS, $levels[0]->deepest);
    }

    public function test_one_chat_and_one_task_have_far_more_than_the_others(): void
    {
        $this->assertGreaterThanOrEqual(3000, $this->mostIn('messages', 'inbox_id'));
        $this->assertGreaterThanOrEqual(60, $this->mostIn('inbox_members', 'inbox_id'));
        $this->assertGreaterThanOrEqual(700, $this->mostIn('task_logs', 'task_id'));
        $this->assertGreaterThanOrEqual(700, $this->mostIn('comments', 'record'));
    }

    public function test_every_link_leads_to_a_record_that_is_there(): void
    {
        $links = DB::select(<<<'SQL'
            select c.conrelid::regclass as table, a.attname as column, c.confrelid::regclass as target, t.attname as key
            from pg_constraint c
            join pg_attribute a on a.attrelid = c.conrelid and a.attnum = c.conkey[1]
            join pg_attribute t on t.attrelid = c.confrelid and t.attnum = c.confkey[1]
            where c.contype = 'f' and cardinality(c.conkey) = 1
            SQL);

        $broken = [];

        foreach ($links as $link) {
            $count = DB::selectOne(<<<SQL
                select count(*) as records from {$link->table} as one
                where one."{$link->column}" is not null
                and not exists (select from {$link->target} as other where other."{$link->key}" = one."{$link->column}")
                SQL)->records;

            if ($count > 0) {
                $broken["{$link->table}.{$link->column}"] = $count;
            }
        }

        $this->assertSame([], $broken, 'A copy names a record that has no copy: see RecordCopier.');
    }

    /**
     * How many records of the table the record with the most of them has.
     */
    private function mostIn(string $table, string $column): int
    {
        return (int) DB::table($table)->selectRaw(
            'count(*) as records',
        )->groupBy($column)->orderByDesc('records')->value('records');
    }
}

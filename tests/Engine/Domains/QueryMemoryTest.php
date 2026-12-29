<?php

declare(strict_types=1);

namespace Tests\Engine\Domains;

use App\Engine\Domains\IsolationLevel;
use App\Engine\Domains\LimitedConnection;
use App\Engine\Domains\QueryLimit;
use App\Engine\Domains\QueryMemory;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use Closure;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use RuntimeException;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(QueryMemory::class)]
final class QueryMemoryTest extends EngineTestCase
{
    use CountsDatabaseQueries;

    private const string LAMPS_OF_ROOM = 'select * from "lamps" where "room" = ?';

    private const string LAMP_BY_ID = 'select * from "lamps" where "lamps"."id" = ? limit 1';

    private const string LAMPS_BY_ID = 'select * from "lamps" where "lamps"."id" in (?, ?) order by "id" asc';

    private QueryMemory $memory;

    /**
     * How often the database was asked for lamps.
     */
    private int $reads = 0;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->actor();
        $this->switchTo(true);

        $this->memory = $this->app->make(QueryMemory::class);
    }

    public function test_the_same_query_is_sent_once_while_the_answers_are_kept(): void
    {
        $queries = $this->queriesWhileKept(function (): void {
            $this->assertCount(1, self::switches()->get());
            $this->assertCount(1, self::switches()->get());
            $this->assertCount(0, self::switches()->where('id', 'nothing')->get());
        });

        $this->assertCount(2, $queries);
    }

    public function test_every_query_is_sent_once_the_answers_are_no_longer_kept(): void
    {
        $this->queriesWhileKept(static fn () => self::switches()->get());

        $queries = $this->sentBy(static function (): void {
            self::switches()->get();
            self::switches()->get();
        });

        $this->assertCount(2, $queries);
    }

    public function test_a_change_has_every_query_sent_again(): void
    {
        $this->memory->during(function (): void {
            $before = self::switches()->value('value');

            $this->switchTo(false);

            $this->assertNotSame($before, self::switches()->value('value'));
        });
    }

    public function test_what_a_transaction_took_back_is_read_again(): void
    {
        $this->memory->during(function (): void {
            $before = self::switches()->value('value');

            try {
                DB::transaction(function () use ($before): void {
                    $this->switchTo(false);

                    $this->assertNotSame($before, self::switches()->value('value'));

                    throw new RuntimeException('Taken back.');
                });
            } catch (RuntimeException) {
                $this->assertSame($before, self::switches()->value('value'));
            }
        });
    }

    public function test_a_row_that_is_locked_is_read_each_time(): void
    {
        $queries = $this->queriesWhileKept(static function (): void {
            self::switches()->lockForUpdate()->get();
            self::switches()->lockForUpdate()->get();
        });

        $this->assertCount(2, $queries);
    }

    public function test_what_one_reader_changes_in_a_row_does_not_reach_the_next(): void
    {
        $this->memory->during(function (): void {
            $record = self::switches()->first();
            $value = $record->value;
            $record->value = 'changed';

            $this->assertSame($value, self::switches()->first()->value);
        });
    }

    public function test_the_same_question_goes_to_the_database_once(): void
    {
        $this->memory->during(function (): void {
            $first = $this->ask(self::LAMPS_OF_ROOM, ['hall'], ['a', 'b']);
            $again = $this->ask(self::LAMPS_OF_ROOM, ['hall'], ['a', 'b']);

            $this->assertEquals($first, $again);
            $this->assertSame(1, $this->reads);

            $this->ask(self::LAMPS_OF_ROOM, ['attic'], []);
            $this->ask(self::LAMPS_OF_ROOM, ['attic'], []);

            $this->assertSame(2, $this->reads);
        });
    }

    public function test_a_row_that_was_read_whole_is_found_by_its_id(): void
    {
        $this->memory->during(function (): void {
            $this->ask(self::LAMPS_OF_ROOM, ['hall'], ['b', 'a']);

            $this->assertSame(['a'], $this->idsOf($this->ask(self::LAMP_BY_ID, ['a'], [])));
            $this->assertSame(['a', 'b'], $this->idsOf($this->ask(self::LAMPS_BY_ID, ['b', 'a'], [])));
            $this->assertSame(1, $this->reads);

            $this->ask(self::LAMPS_BY_ID, ['a', 'c'], ['a', 'c']);

            $this->assertSame(2, $this->reads);
        });
    }

    #[TestWith(['insert into "lamps" ("id") values (?)', 2])]
    #[TestWith(['update "lamps" set "room" = ? where "id" = ?', 2])]
    #[TestWith(['delete from "rooms" where "id" = ?', 2])]
    #[TestWith(['with moved as (update "lamps" set "room" = ? returning id) select * from moved', 2])]
    #[TestWith(['update "rooms" set "name" = ? where "id" = ?', 1])]
    public function test_a_question_is_asked_again_once_a_write_can_change_its_answer(string $write, int $reads): void
    {
        $this->memory->during(function () use ($write): void {
            $this->ask(self::LAMPS_OF_ROOM, ['hall'], ['a']);

            $this->memory->noteStatement($write);

            $this->ask(self::LAMPS_OF_ROOM, ['hall'], ['a']);
        });

        $this->assertSame($reads, $this->reads);
    }

    public function test_a_row_is_read_again_after_a_change_and_stays_known_after_another_is_added(): void
    {
        $this->memory->during(function (): void {
            $this->ask(self::LAMPS_OF_ROOM, ['hall'], ['a']);

            $this->memory->noteStatement('insert into "lamps" ("id") values (?)');
            $this->ask(self::LAMP_BY_ID, ['a'], ['a']);

            $this->assertSame(1, $this->reads);

            $this->memory->noteStatement('insert into "lamps" ("id") values (?) on conflict ("id") do update set "room" = 1');
            $this->ask(self::LAMP_BY_ID, ['a'], ['a']);

            $this->assertSame(2, $this->reads);
        });
    }

    #[TestWith(['select nextval(?) as number'])]
    #[TestWith(['select * from "lamps" order by random() limit ?'])]
    #[TestWith(['select pg_try_advisory_lock(?) from "lamps"'])]
    public function test_a_query_that_does_something_or_answers_otherwise_each_time_is_always_sent(string $query): void
    {
        $this->memory->during(function () use ($query): void {
            $this->ask($query, [1], ['a']);
            $this->ask($query, [1], ['a']);
        });

        $this->assertSame(2, $this->reads);
    }

    public function test_nothing_is_kept_outside_a_transaction_or_for_the_next_one(): void
    {
        $this->ask('select * from "lamps" where "is_on" = ? and "room" = ?', [false, null], []);

        $this->reads = 0;

        $this->ask(self::LAMPS_OF_ROOM, ['hall'], ['a']);
        $this->ask(self::LAMPS_OF_ROOM, ['hall'], ['a']);

        $this->assertSame(2, $this->reads);

        foreach ([3, 4] as $reads) {
            $this->memory->during(fn (): array => $this->ask(self::LAMPS_OF_ROOM, ['hall'], ['a']));

            $this->assertSame($reads, $this->reads);
        }
    }

    public function test_who_changes_a_row_it_got_changes_it_for_nobody_else(): void
    {
        $this->memory->during(function (): void {
            foreach ([1, 2] as $time) {
                $rows = $this->ask(self::LAMPS_OF_ROOM, ['hall'], ['a']);

                $this->assertSame(['a'], $this->idsOf($rows));

                $rows[0]->id = 'changed';
            }
        });
    }

    public function test_a_transaction_inside_a_page_knows_nothing_of_it_and_the_page_goes_on_after_it(): void
    {
        $connection = DB::connection();

        $this->assertInstanceOf(LimitedConnection::class, $connection);

        $queries = $this->queriesWhileKept(static function () use ($connection): void {
            self::switches()->get();

            $connection->transactionAgainst(IsolationLevel::RowsRead, static function (): void {
                self::switches()->get();
                self::switches()->get();
            });

            self::switches()->get();
            self::switches()->get();
        });

        $this->assertCount(3, $queries);
    }

    public function test_a_query_that_is_answered_from_memory_is_still_a_question(): void
    {
        $asked = $this->queriesOn('setting_values', fn (): mixed => $this->memory->during(static function (): void {
            self::switches()->get();
            self::switches()->get();
        }));

        $this->assertCount(2, $asked);
    }

    public function test_a_long_answer_is_not_kept_and_a_full_memory_begins_anew(): void
    {
        $ids = array_map(strval(...), range(1, 49));

        $this->memory->during(function () use ($ids): void {
            $this->ask(self::LAMPS_OF_ROOM, ['hall'], [...$ids, '50']);
            $this->ask(self::LAMPS_OF_ROOM, ['hall'], [...$ids, '50']);

            $this->assertSame(2, $this->reads);

            $mostRooms = intdiv(QueryMemory::MOST_RECORDS, count($ids) + 1);

            foreach (range(0, $mostRooms) as $room) {
                $this->ask(self::LAMPS_OF_ROOM, [$room], $ids);
            }

            $this->reads = 0;

            $this->ask(self::LAMPS_OF_ROOM, [$mostRooms], $ids);
            $this->assertSame(0, $this->reads);

            $this->ask(self::LAMPS_OF_ROOM, [0], $ids);
            $this->assertSame(1, $this->reads);
        });
    }

    public function test_every_write_and_each_one_taken_back_counts_as_a_change(): void
    {
        $before = $this->memory->changes();

        self::switches()->get();

        $this->assertSame($before, $this->memory->changes());

        $this->memory->noteStatement('update "lamps" set "room" = ? where "id" = ?');
        $this->memory->noteStatement('delete from "lamps"');
        $this->memory->forget();

        $this->assertSame($before + 3, $this->memory->changes());
    }

    /**
     * The queries on the settings the work sends to the database.
     *
     * @param  Closure(): mixed  $work
     * @return list<string>
     */
    private function sentBy(Closure $work): array
    {
        $sent = [];

        DB::listen(static function (QueryExecuted $query) use (&$sent): void {
            if (str_contains($query->sql, '"setting_values"')) {
                $sent[] = $query->sql;
            }
        });

        $work();

        return $sent;
    }

    /**
     * Asks for the lamps with these ids, which the database gives when it is asked.
     *
     * @param  string  $query
     * @param  list<mixed>  $values
     * @param  list<string>  $ids
     * @return array<array-key, object>
     */
    private function ask(string $query, array $values, array $ids): array
    {
        foreach ($this->memory->recall($query, $values) as $known) {
            return $known;
        }

        $this->reads++;

        $lamps = array_map(static fn (string $id): object => (object) ['id' => $id], $ids);

        $this->memory->keep($query, $values, $lamps);

        return $lamps;
    }

    /**
     * @param  array<array-key, object>  $rows
     * @return list<string>
     */
    private function idsOf(array $rows): array
    {
        return array_column($rows, 'id');
    }

    /**
     * The queries on the settings the work sends while the answers are kept.
     *
     * @param  Closure(): mixed  $work
     * @return list<string>
     */
    private function queriesWhileKept(Closure $work): array
    {
        return $this->sentBy(fn (): mixed => $this->memory->during($work));
    }

    /**
     * Turns the limit on the records of a query on or off, as any change of a row.
     */
    private function switchTo(bool $isOn): void
    {
        $this->dispatch(new UpdateSettingCommand(QueryLimit::SWITCH, $isOn));
    }

    /**
     * The stored value of that switch.
     */
    private static function switches(): Builder
    {
        return DB::table('setting_values')->where('key', QueryLimit::SWITCH);
    }
}

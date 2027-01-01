<?php

declare(strict_types=1);

namespace Tests\Engine\Health;

use App\Engine\Health\CommandStartCounter;
use App\Engine\Health\Dto\CommandPlace;
use App\Engine\Health\Dto\CommandStartCount;
use App\Engine\Health\Dto\CountedStart;
use App\Engine\Options\Some;
use Illuminate\Support\Facades\DB;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CommandStartCounter::class)]
final class CommandStartCounterTest extends EngineTestCase
{
    private const string ACTOR_ID = '01M9MCQ7XKAE84GJKJ86Z3DTC1';

    public function test_sixty_starts_in_ten_seconds_are_counted_once_each_without_a_query(): void
    {
        $this->travelTo('2026-12-31 12:00:01');

        $starts = array_map(
            fn (int $number): CountedStart => $this->start('segment', $number / 100),
            range(1, 60),
        );

        DB::enableQueryLog();

        $this->counter()->count($starts);
        $this->counter()->count($starts);

        $this->assertSame([], DB::getQueryLog());

        $this->travel(10)->seconds();

        $this->assertSame([60], $this->collected());
    }

    public function test_a_start_is_collected_once_its_ten_seconds_are_over(): void
    {
        $this->travelTo('2026-12-31 12:00:01');

        $this->counter()->count([$this->start('segment', 1)]);

        $this->assertSame([], $this->collected());

        $this->travel(10)->seconds();

        $collected = $this->counter()->collect();

        $this->counter()->markCollected($collected->until);

        $this->assertCount(1, $collected->counts);
        $this->assertSame([], $this->collected());
    }

    public function test_a_later_start_of_the_same_ten_seconds_gives_the_whole_count_again(): void
    {
        $this->travelTo('2026-12-31 12:00:01');

        $this->counter()->count([$this->start('first', 1)]);
        $this->travel(10)->seconds();

        $this->counter()->markCollected($this->counter()->collect()->until);
        $this->counter()->count([$this->start('second', -9)]);

        $this->travel(10)->seconds();

        $this->assertSame([2], $this->collected());
    }

    public function test_a_command_runs_where_it_was_started_or_else_where_its_agent_runs(): void
    {
        $this->travelTo('2026-12-31 12:00:01');

        $this->counter()->keepActorPlace(self::ACTOR_ID, new CommandPlace(isOnJournal: true));
        $this->counter()->keepCommandPlace('moved', new CommandPlace(new Some('machine')));
        $this->counter()->count([$this->start('here', 1), $this->start('moved', 1)]);

        $this->travel(10)->seconds();

        $words = array_map(
            static fn (CommandStartCount $count): string => $count->place->word(),
            $this->counter()->collect()->counts,
        );

        $this->assertEqualsCanonicalizing(['journal', 'machine'], $words);
    }

    public function test_a_start_older_than_eight_minutes_is_left_out(): void
    {
        $this->travelTo('2026-12-31 12:00:01');

        $this->counter()->count([$this->start('segment', -600)]);
        $this->travel(10)->seconds();

        $this->assertSame([], $this->collected());
    }

    /**
     * @return CommandStartCounter
     */
    private function counter(): CommandStartCounter
    {
        return $this->app->make(CommandStartCounter::class);
    }

    /**
     * A start so many seconds from now.
     */
    private function start(string $segmentId, float $seconds): CountedStart
    {
        $at = now()->getTimestamp() + $seconds;

        return new CountedStart($segmentId, self::ACTOR_ID, $at, (string) $at);
    }

    /**
     * @return list<int>
     */
    private function collected(): array
    {
        return array_map(
            static fn (CommandStartCount $count): int => $count->starts,
            $this->counter()->collect()->counts,
        );
    }
}

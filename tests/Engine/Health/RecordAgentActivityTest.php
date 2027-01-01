<?php

declare(strict_types=1);

namespace Tests\Engine\Health;

use App\Engine\Health\Commands\RecordAgentActivity\RecordAgentActivityCommand;
use App\Engine\Health\CommandStartCounter;
use App\Engine\Health\Dto\ActivityShare;
use App\Engine\Health\Dto\CommandPlace;
use App\Engine\Health\Dto\CountedStart;
use App\Engine\Health\Events\AgentActivityRecorded;
use App\Engine\Health\Models\AgentActivity;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(RecordAgentActivityCommand::class)]
final class RecordAgentActivityTest extends EngineTestCase
{
    use CountsDatabaseQueries;

    public function test_the_round_reads_and_writes_the_rows_of_forty_agents_once_each(): void
    {
        $this->travelTo('2026-12-31 12:00:01');

        $actorIds = array_map(static fn (): string => (string) Str::ulid(), range(1, 40));

        $this->startFor($actorIds);
        $this->round();
        $this->startFor($actorIds);

        $queries = $this->queriesOn('agent_activity', $this->round(...));

        $this->assertCount(2, $queries);
        $this->assertSame(40, AgentActivity::query()->count());
    }

    public function test_a_row_holds_the_starts_of_the_minute_and_shows_none_in_the_next(): void
    {
        $this->travelTo('2026-12-31 12:00:01');

        $actorId = $this->actor()->actorId();

        $this->startFor([$actorId], 3);
        $this->travelTo('2026-12-31 12:01:01');
        $this->recordEvents();
        $this->dispatch(new RecordAgentActivityCommand());

        $this->assertRaised(
            AgentActivityRecorded::class,
            static fn (AgentActivityRecorded $event): bool => self::startsOf($event) === [3],
        );

        $this->travelTo('2026-12-31 12:02:01');
        $this->recordEvents();
        $this->dispatch(new RecordAgentActivityCommand());

        $this->assertRaised(
            AgentActivityRecorded::class,
            static fn (AgentActivityRecorded $event): bool => self::startsOf($event) === [0],
        );
    }

    public function test_commands_of_the_journals_own_machine_have_no_owner(): void
    {
        $this->travelTo('2026-12-31 12:00:01');

        $actorId = $this->actor()->actorId();

        $this->app->make(CommandStartCounter::class)->keepActorPlace($actorId, new CommandPlace(isOnJournal: true));

        $this->startFor([$actorId]);

        $this->round();

        $row = AgentActivity::query()->firstOrFail();

        $this->assertTrue($row->owner_id->isEmpty());
    }

    public function test_a_round_without_news_reads_nothing(): void
    {
        $this->travelTo('2026-12-31 12:00:01');
        $this->round();

        $this->assertSame([], $this->queriesOn('agent_activity', $this->round(...)));
    }

    /**
     * @param  list<string>  $actorIds
     * @param  int  $times
     */
    private function startFor(array $actorIds, int $times = 1): void
    {
        $at = (float) now()->getTimestamp();
        $starts = [];

        foreach ($actorIds as $actorId) {
            for ($time = 0; $time < $times; $time++) {
                $starts[] = new CountedStart((string) Str::ulid(), $actorId, $at, (string) $time);
            }
        }

        $this->app->make(CommandStartCounter::class)->count($starts);
    }

    /**
     * A round of the meter once the ten seconds of the last start are over.
     */
    private function round(): void
    {
        $this->travel(10)->seconds();

        $this->dispatch(new RecordAgentActivityCommand());
    }

    /**
     * @param  AgentActivityRecorded  $event
     * @return list<int>
     */
    private static function startsOf(AgentActivityRecorded $event): array
    {
        return array_map(static fn (ActivityShare $share): int => $share->starts, $event->shares);
    }
}

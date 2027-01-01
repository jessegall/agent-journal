<?php

declare(strict_types=1);

namespace Tests\Engine\Health;

use App\Engine\Health\AgentActivityReader;
use App\Engine\Health\Commands\RecordAgentActivity\RecordAgentActivityCommand;
use App\Engine\Health\CommandStartCounter;
use App\Engine\Health\Dto\AgentStarts;
use App\Engine\Health\Dto\CommandPlace;
use App\Engine\Health\Dto\CountedStart;
use App\Engine\Options\Some;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(AgentActivityReader::class)]
final class AgentActivityReaderTest extends EngineTestCase
{
    public function test_a_user_sees_the_agents_on_their_own_machines_and_nobody_else_does(): void
    {
        $this->travelTo('2026-12-31 12:00:01');

        $agent = $this->actor()->actorId();
        $machineId = (string) Str::ulid();

        $this->start($agent, new CommandPlace(new Some($machineId)), 3);
        $this->travelTo('2026-12-31 12:01:01');
        $this->dispatch(new RecordAgentActivityCommand());

        $reader = $this->app->make(AgentActivityReader::class);

        $this->assertSame([[$agent, 3]], $this->numbersOf($reader->ofUser($agent)));
        $this->assertSame([[$agent, 3]], $this->numbersOf($reader->ofMachine($machineId, $agent)));
        $this->assertSame([], $reader->ofMachine($machineId, (string) Str::ulid()));
        $this->assertSame([], $reader->ofUser((string) Str::ulid()));
    }

    public function test_an_agent_on_the_journals_machine_is_shown_to_an_owner_of_the_journal_alone(): void
    {
        $this->travelTo('2026-12-31 12:00:01');

        $owner = $this->actingOwner()->actorId();
        $agent = (string) Str::ulid();

        $this->start($agent, new CommandPlace(isOnJournal: true), 1);
        $this->travelTo('2026-12-31 12:01:01');
        $this->dispatch(new RecordAgentActivityCommand());

        $reader = $this->app->make(AgentActivityReader::class);

        $this->assertSame([[$agent, 1]], $this->numbersOf($reader->ofUser($owner)));
        $this->assertSame([], $reader->ofUser($this->actor()->actorId()));
    }

    public function test_a_number_is_unknown_once_nothing_was_collected_for_two_minutes(): void
    {
        $this->travelTo('2026-12-31 12:00:01');

        $agent = $this->actor()->actorId();

        $this->start($agent, new CommandPlace(), 1);
        $this->travelTo('2026-12-31 12:01:01');
        $this->dispatch(new RecordAgentActivityCommand());
        $this->travelTo('2026-12-31 12:04:00');

        $shown = $this->app->make(AgentActivityReader::class)->ofUser($agent);

        $this->assertTrue($shown[0]->starts->isEmpty());
    }

    /**
     * @return void
     */
    private function start(string $actorId, CommandPlace $place, int $times): void
    {
        $counter = $this->app->make(CommandStartCounter::class);

        $counter->keepActorPlace($actorId, $place);

        $at = (float) now()->getTimestamp();

        $counter->count(array_map(
            static fn (int $time): CountedStart => new CountedStart((string) Str::ulid(), $actorId, $at, (string) $time),
            range(1, $times),
        ));
    }

    /**
     * @param  list<AgentStarts>  $agents
     * @return list<array{string, int}>
     */
    private function numbersOf(array $agents): array
    {
        return array_map(static fn (AgentStarts $agent): array => [$agent->actorId, $agent->starts->get()], $agents);
    }
}

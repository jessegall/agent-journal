<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Support;

use App\Engine\States\CurrentWalk;
use Domain\Core\Agents\Commands\UpdateAgent\UpdateAgentCommand;
use Domain\Core\Agents\Data\UpdateAgentData;
use Domain\Core\Agents\Support\WalkedAgentReader;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(WalkedAgentReader::class)]
final class WalkedAgentReaderTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsAccounts;

    public function test_the_states_of_one_walk_read_the_agent_once(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $actorId = $agent->actorId();
        $reader = $this->app->make(WalkedAgentReader::class);

        $queries = $this->queriesOn('agents', function () use ($reader, $actorId): void {
            $this->app->make(CurrentWalk::class)->during(static function () use ($reader, $actorId): void {
                $reader->agentOf($actorId);
                $reader->agentOf($actorId);
            });
        });

        $this->assertCount(1, $queries);
    }

    public function test_the_states_of_one_walk_read_the_open_run_once(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $runId = $this->workInRun($agent, 'chat')->id;
        $reader = $this->app->make(WalkedAgentReader::class);
        $seen = [];

        $queries = $this->queriesOn('driver_runs', function () use ($reader, $agent, &$seen): void {
            $this->app->make(CurrentWalk::class)->during(static function () use ($reader, $agent, &$seen): void {
                $seen[] = $reader->openRunOf($agent->actorId())->get()->id;
                $seen[] = $reader->openRunOf($agent->actorId())->get()->id;
            });
        });

        $this->assertSame([$runId, $runId], $seen);
        $this->assertCount(1, $queries);
    }

    public function test_the_next_walk_and_a_read_between_walks_see_what_changed(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $actorId = $agent->actorId();
        $reader = $this->app->make(WalkedAgentReader::class);
        $walk = $this->app->make(CurrentWalk::class);
        $names = [];

        $read = static function () use ($reader, $actorId, &$names): void {
            $names[] = $reader->agentOf($actorId)->get()->name;
        };

        $walk->during($read);

        $this->dispatch(new UpdateAgentCommand($agent->id, UpdateAgentData::new(name: 'Ada')));

        $read();

        $this->dispatch(new UpdateAgentCommand($agent->id, UpdateAgentData::new(name: 'Grace')));

        $walk->during($read);

        $this->assertSame(['Ada', 'Grace'], array_slice($names, 1));
    }

    public function test_a_walk_inside_another_reads_for_itself(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $actorId = $agent->actorId();
        $reader = $this->app->make(WalkedAgentReader::class);
        $walk = $this->app->make(CurrentWalk::class);
        $names = [];

        $walk->during(function () use ($reader, $walk, $agent, $actorId, &$names): void {
            $reader->agentOf($actorId);

            $this->dispatch(new UpdateAgentCommand($agent->id, UpdateAgentData::new(name: 'Ada')));

            $walk->during(static function () use ($reader, $actorId, &$names): void {
                $names[] = $reader->agentOf($actorId)->get()->name;
            });

            $names[] = $reader->agentOf($actorId)->get()->name;
        });

        $this->assertSame(['Ada', 'Ada'], $names);
    }

    public function test_work_that_goes_on_in_a_walk_shares_what_it_read_until_the_walk_is_closed(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $actorId = $agent->actorId();
        $reader = $this->app->make(WalkedAgentReader::class);
        $walk = $this->app->make(CurrentWalk::class);
        $name = static fn (): string => $reader->agentOf($actorId)->get()->name;

        $walk->during(static function () use ($name): void {
            $name();
        });

        $before = $walk->goOn($name);

        $this->dispatch(new UpdateAgentCommand($agent->id, UpdateAgentData::new(name: 'Ada')));

        $this->assertSame($before, $walk->goOn($name));

        $walk->close();

        $this->assertSame('Ada', $walk->goOn($name));
    }
}

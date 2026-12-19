<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Commands;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Events\AgentCreated;
use Illuminate\Validation\ValidationException;
use Spatie\LaravelData\Optional;

#[CommandTest(CreateAgentCommand::class)]
final class CreateAgentTest extends EngineTestCase
{
    public function test_a_numbered_agent_is_created_with_an_actor_of_its_own(): void
    {
        $this->recordEvents();

        $one = $this->dispatch(
            new CreateAgentCommand(
                $this->accountId(),
                CreateAgentData::new(StreamJsonDriver::class, 'haiku', 'low', '  Ada '),
            ),
        );

        $two = $this->dispatch(
            new CreateAgentCommand(
                $this->accountId(),
                CreateAgentData::new(StreamJsonDriver::class, 'haiku', 'low', 'Ada'),
            ),
        );

        $this->assertSame('Ada', $one->name);
        $this->assertNotSame($one->actorId, $two->actorId);
        $this->assertSame($one->number + 1, $two->number);

        $this->assertDatabaseHas('agents', [
            'id' => $one->id,
            'actor_id' => $one->actorId,
            'name' => 'Ada',
        ]);

        $this->assertSame('Ada', $this->app->make(ActorResolver::class)->actorOf($one->actorId)->name());
        $this->assertRaised(AgentCreated::class, fn (AgentCreated $event) => $event->agentId === $two->id);
    }

    public function test_an_agent_given_no_name_is_named_agent_and_its_number(): void
    {
        $agent = $this->dispatch(
            new CreateAgentCommand(
                $this->accountId(),
                CreateAgentData::new(StreamJsonDriver::class, 'haiku', 'low', new Optional()),
            ),
        );

        $number = (string) $agent->number;

        $this->assertStringEndsWith($number, $agent->name);
        $this->assertStringStartsNotWith($number, $agent->name);
    }

    public function test_a_blank_name_is_refused(): void
    {
        $this->recordEvents();

        $this->assertThrows(fn () => $this->dispatch(new CreateAgentCommand(
            $this->accountId(),
            CreateAgentData::new(StreamJsonDriver::class, 'haiku', 'low', '   '),
        )), ValidationException::class);

        $this->assertDatabaseCount('agents', 0);
        $this->assertNotRaised(AgentCreated::class);
    }
}

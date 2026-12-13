<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Commands;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Actors\ActorsApi;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Events\AgentCreated;
use Domain\Core\Agents\Exceptions\AgentRefused;
use Illuminate\Validation\ValidationException;
use PhpOption\None;
use Spatie\LaravelData\Optional;

#[Tests(CreateAgentCommand::class)]
final class CreateAgentTest extends EngineTestCase
{
    public function test_an_actor_becomes_a_numbered_agent(): void
    {
        $this->recordEvents();

        $first = $this->participant();
        $second = $this->participant();

        $one = $this->dispatch(new CreateAgentCommand($first->getKey(), $this->accountId(), CreateAgentData::from([
            'name' => '  Ada ',
            'driver' => StreamJsonDriver::class,
            'model' => 'haiku',
            'effort' => 'low',
        ]), None::create()));

        $two = $this->dispatch(new CreateAgentCommand($second->getKey(), $this->accountId(), CreateAgentData::from([
            'name' => 'Ada',
            'driver' => StreamJsonDriver::class,
            'model' => 'haiku',
            'effort' => 'low',
        ]), None::create()));

        $this->assertSame(['Ada', $first->getKey()], [$one->name, $one->actorId]);
        $this->assertSame($one->number + 1, $two->number);
        $this->assertDatabaseHas('agents', ['id' => $one->id, 'actor_id' => $first->getKey(), 'name' => 'Ada']);
        $this->assertSame('Ada', $this->domain(ActorsApi::class)->findOrFail($first->getKey())->name());
        $this->assertRaised(AgentCreated::class, fn (AgentCreated $event) => $event->agentId === $two->id);
    }

    public function test_an_agent_given_no_name_is_named_agent_and_its_number(): void
    {
        $participant = $this->participant();

        $agent = $this->dispatch(new CreateAgentCommand($participant->getKey(), $this->accountId(), CreateAgentData::from([
            'name' => new Optional(),
            'driver' => StreamJsonDriver::class,
            'model' => 'haiku',
            'effort' => 'low',
        ]), None::create()));

        $number = (string) $agent->number;

        $this->assertStringEndsWith($number, $agent->name);
        $this->assertStringStartsNotWith($number, $agent->name);
    }

    public function test_an_actor_is_one_agent_at_most(): void
    {
        $participant = $this->participant();

        $command = new CreateAgentCommand($participant->getKey(), $this->accountId(), CreateAgentData::from([
            'name' => 'Ada',
            'driver' => StreamJsonDriver::class,
            'model' => 'haiku',
            'effort' => 'low',
        ]), None::create());

        $this->dispatch($command);

        $this->assertThrows(fn () => $this->dispatch($command), AgentRefused::class);
        $this->assertDatabaseCount('agents', 1);
    }

    public function test_a_blank_name_is_refused(): void
    {
        $this->recordEvents();

        $command = new CreateAgentCommand($this->participant()->getKey(), $this->accountId(), CreateAgentData::from([
            'name' => '   ',
            'driver' => StreamJsonDriver::class,
            'model' => 'haiku',
            'effort' => 'low',
        ]), None::create());

        $this->assertThrows(fn () => $this->dispatch($command), ValidationException::class);
        $this->assertDatabaseCount('agents', 0);
        $this->assertNotRaised(AgentCreated::class);
    }

    private function participant(): Actor
    {
        $actor = $this->domain(ActorsApi::class)->create();

        return $this->domain(ActorsApi::class)->findOrFail($actor->id);
    }
}

<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Listeners;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Actors\ActorsStore;
use Domain\Core\Actors\Models\Actor;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Listeners\UpdateActorName;
use PhpOption\None;

#[Tests(UpdateActorName::class)]
final class UpdateActorNameTest extends EngineTestCase
{
    public function test_an_agents_actor_goes_by_the_agents_name(): void
    {
        $participant = $this->domain(ActorsStore::class)->create();

        $data = CreateAgentData::from([
            'name' => 'Ada',
            'driver' => StreamJsonDriver::class,
            'model' => 'haiku',
            'effort' => 'low',
        ]);

        $this->dispatch(new CreateAgentCommand($participant->id, $this->accountId(), $data, None::create()));

        $this->assertSame('Ada', Actor::query()->findOrFail($participant->id)->name());
    }
}

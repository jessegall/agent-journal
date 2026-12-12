<?php

declare(strict_types=1);

namespace EngineTests;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Actors\ActorNameReader;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use App\Models\User;
use Domain\Core\Actors\ActorsStore;
use Domain\Core\Agents\AgentsStore;
use Domain\Core\Agents\Data\CreateAgentData;

#[EngineTest(ActorNameReader::class)]
final class ActorNameReaderTest extends EngineTestCase
{
    public function test_people_and_agents_are_named_and_an_unknown_actor_is_left_out(): void
    {
        $person = User::createFirst('Ada', 'Lovelace', 'ada@example.com', 'secret-words');
        $actor = $this->actor();
        $actors = $this->domain(ActorsStore::class);
        $participant = $actors->findOrFail($actors->create()->id);
        $this->domain(AgentsStore::class)->create($participant, $this->accountId(), new CreateAgentData('Grace', driver: StreamJsonDriver::class, model: 'haiku', effort: 'low'));

        $names = $this->app->make(ActorNameReader::class)->namesOf([$person->getKey(), $participant->getKey(), 'unknown']);

        $this->assertSame([$person->getKey() => 'Ada Lovelace', $participant->getKey() => 'Grace'], $names);
    }
}

<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Actors\ActorNameReader;
use App\Engine\Actors\Commands\CreateFirstUser\CreateFirstUserCommand;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Actors\ActorsApi;
use Domain\Core\Agents\AgentsApi;

#[EngineTest(ActorNameReader::class)]
final class ActorNameReaderTest extends EngineTestCase
{
    public function test_users_and_agents_are_named_and_an_unknown_actor_is_left_out(): void
    {
        $user = $this->dispatch(new CreateFirstUserCommand('Ada', 'Lovelace', 'ada@example.com', 'secret-words'));
        $actor = $this->actor();
        $actors = $this->domain(ActorsApi::class);
        $participant = $actors->findOrFail($actors->create()->id);

        $this->domain(AgentsApi::class)->create(
            $participant,
            $this->accountId(),
            StreamJsonDriver::class,
            'haiku',
            'low',
            'Grace',
        );

        $names = $this->app->make(ActorNameReader::class)->namesOf([
            $user->getKey(),
            $participant->getKey(),
            'unknown',
        ]);

        $this->assertSame([
            $user->getKey() => $user->name,
            $participant->getKey() => 'Grace',
        ], $names);
    }

    public function test_one_actor_is_named_or_else_given_by_its_id(): void
    {
        $user = $this->dispatch(new CreateFirstUserCommand('Ada', 'Lovelace', 'ada@example.com', 'secret-words'));
        $names = $this->app->make(ActorNameReader::class);

        $this->assertSame($user->name, $names->nameOf($user->getKey()));
        $this->assertSame('unknown', $names->nameOf('unknown'));
    }
}

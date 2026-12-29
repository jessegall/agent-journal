<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Actors\ActorNameReader;
use App\Engine\Actors\Commands\CreateFirstUser\CreateFirstUserCommand;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Data\CreateAgentData;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ActorNameReader::class)]
final class ActorNameReaderTest extends EngineTestCase
{
    public function test_users_and_agents_are_named_and_an_unknown_actor_is_left_out(): void
    {
        $user = $this->dispatch(new CreateFirstUserCommand('Ada', 'Lovelace', 'ada@example.com', 'secret-words'));
        $actor = $this->actor();

        $participant = $this->dispatch(
            new CreateAgentCommand(
                $this->accountId(),
                CreateAgentData::new(driver: StreamJsonDriver::class, model: 'haiku', effort: 'low', name: 'Grace'),
            ),
        );

        $names = $this->app->make(ActorNameReader::class)->namesOf([
            $user->actorId(),
            $participant->actorId(),
            'unknown',
        ]);

        $this->assertSame([
            $user->actorId() => $user->name,
            $participant->actorId() => 'Grace',
        ], $names);
    }

    public function test_one_actor_is_named_or_else_given_by_its_id(): void
    {
        $user = $this->dispatch(new CreateFirstUserCommand('Ada', 'Lovelace', 'ada@example.com', 'secret-words'));
        $names = $this->app->make(ActorNameReader::class);

        $this->assertSame($user->name, $names->nameOf($user->actorId()));
        $this->assertSame('unknown', $names->nameOf('unknown'));
    }

    public function test_a_screen_shows_a_word_in_place_of_the_id_of_a_deleted_actor(): void
    {
        $user = $this->dispatch(new CreateFirstUserCommand('Ada', 'Lovelace', 'ada@example.com', 'secret-words'));
        $names = $this->app->make(ActorNameReader::class);

        $this->assertSame([
            'unknown' => __('core.actors.gone'),
            $user->actorId() => $user->name,
        ], $names->namesOrGone(['unknown', $user->actorId()]));
        $this->assertSame(__('core.actors.gone'), $names->nameOrGone('unknown'));
    }
}

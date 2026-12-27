<?php

declare(strict_types=1);

namespace Tests\Engine\Actors;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Actors\Models\Actor;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(Actor::class)]
final class ActorTest extends EngineTestCase
{
    public function test_a_user_is_created_with_an_actor_of_the_same_id_and_name(): void
    {
        $user = $this->newActor();

        $actor = $this->app->make(ActorResolver::class)->actorOf($user->id);

        $this->assertSame([$user->id, $user->name], [$actor->actorId(), $actor->name()]);
        $this->assertSame([$user->id, $user->name], [$user->actorId(), $user->name()]);
    }

    public function test_the_actor_of_a_user_goes_by_the_new_name_of_the_user(): void
    {
        $user = $this->newActor();

        $user->name = 'Grace';

        $user->save();

        $this->assertSame('Grace', $this->app->make(ActorResolver::class)->actorOf($user->id)->name());
        $this->assertDatabaseCount('actors', 2);
    }

    public function test_an_actor_that_does_not_exist_is_refused(): void
    {
        $actors = $this->app->make(ActorResolver::class);

        $this->assertTrue($actors->findActor('nobody')->isEmpty());

        $this->expectException(ModelNotFoundException::class);

        $actors->actorOf('nobody');
    }

    #[WritesRecords('a user of an older version, from before users had an actor')]
    public function test_a_user_of_an_installed_journal_gets_an_actor(): void
    {
        $user = $this->newActor();

        Actor::query()->whereKey($user->id)->delete();

        $migration = require app_path('Engine/Actors/migrations/2026_12_14_125000_give_users_an_actor.php');

        $migration->up();
        $migration->up();

        $this->assertSame($user->name, $this->app->make(ActorResolver::class)->actorOf($user->id)->name());
        $this->assertDatabaseCount('actors', 2);
    }
}

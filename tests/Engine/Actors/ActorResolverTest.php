<?php

declare(strict_types=1);

namespace Tests\Engine\Actors;

use App\Engine\Actors\ActorResolver;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(ActorResolver::class)]
final class ActorResolverTest extends EngineTestCase
{
    use CountsDatabaseQueries;

    public function test_an_actor_is_read_once_until_it_changes(): void
    {
        $actorId = $this->newActor()->actorId();
        $actors = new ActorResolver();

        $readTwice = static fn (): array => [$actors->findActor($actorId), $actors->findActor($actorId)];

        $this->assertCount(1, $this->queriesOn('actors', $readTwice));

        $actors->forget($actorId);

        $this->assertCount(1, $this->queriesOn('actors', $readTwice));
    }

    #[WritesRecords('an actor with an id that was asked for before it was made')]
    public function test_an_actor_made_after_it_was_asked_for_is_found(): void
    {
        $actorId = (string) Str::ulid();
        $actors = new ActorResolver();

        $this->assertTrue($actors->findActor($actorId)->isEmpty());

        DB::table('actors')->insert(['id' => $actorId]);

        $this->assertTrue($actors->findActor($actorId)->isDefined());
    }
}

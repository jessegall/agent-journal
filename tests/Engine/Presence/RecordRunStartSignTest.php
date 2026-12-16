<?php

declare(strict_types=1);

namespace Tests\Engine\Presence;

use App\Engine\Presence\Listeners\RecordRunStartSign;
use App\Engine\Presence\Models\ActorPresence;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Events\DriverRunStarted;
use App\Engine\Testing\Attributes\ListenerTest;
use App\Engine\Testing\EngineTestCase;
use PhpOption\None;

#[ListenerTest(RecordRunStartSign::class)]
final class RecordRunStartSignTest extends EngineTestCase
{
    public function test_a_started_run_brings_its_actor_online(): void
    {
        $actorId = $this->actor()->getKey();

        $this->app->make(RecordRunStartSign::class)->handle(new DriverRunStarted('run', $actorId, 'inbox:chat', DriverRunType::Turn, None::create()));

        $this->assertDatabaseHas('actor_presences', ['actor_id' => $actorId, 'is_online' => true]);
    }

    public function test_a_later_run_moves_the_last_sign_on(): void
    {
        $actorId = $this->actor()->getKey();
        $listener = $this->app->make(RecordRunStartSign::class);

        $listener->handle(new DriverRunStarted('first', $actorId, 'inbox:chat', DriverRunType::Turn, None::create()));

        $this->travel(5)->minutes();

        $listener->handle(new DriverRunStarted('second', $actorId, 'inbox:chat', DriverRunType::Terminal, None::create()));

        $presence = ActorPresence::query()->ofActor($actorId)->firstOrFail();

        $this->assertSame(now()->getTimestamp(), $presence->last_sign_at->getTimestamp());
    }
}

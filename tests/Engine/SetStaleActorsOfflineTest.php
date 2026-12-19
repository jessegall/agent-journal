<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Presence\Commands\RecordActorPresence\RecordActorPresenceCommand;
use App\Engine\Presence\Jobs\SetStaleActorsOffline;
use App\Engine\Presence\PresenceReader;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;

#[EngineTest(SetStaleActorsOffline::class)]
final class SetStaleActorsOfflineTest extends EngineTestCase
{
    private const string EVERY_MINUTE = '* * * * *';

    public function test_the_schedule_takes_an_actor_offline_after_the_minutes_of_the_setting(): void
    {
        $actor = $this->onlineActor();

        $this->travel(14)->minutes();

        $this->runSchedule();

        $isOnlineBefore = $this->isOnline($actor);

        $this->travel(2)->minutes();
        $this->runSchedule();

        $this->assertTrue($isOnlineBefore);
        $this->assertFalse($this->isOnline($actor));
    }

    private function onlineActor(): Actor
    {
        $actor = $this->actor();

        $this->dispatch(new RecordActorPresenceCommand($actor->actorId()));

        return $actor;
    }

    private function runSchedule(): void
    {
        $events = array_filter(
            $this->app->make(Schedule::class)->events(),
            static fn (Event $event): bool => $event->description === 'set-stale-actors-offline',
        );

        $this->assertCount(1, $events);

        foreach ($events as $event) {
            $this->assertSame(self::EVERY_MINUTE, $event->expression);

            $event->run($this->app);
        }
    }

    private function isOnline(Actor $actor): bool
    {
        return $this->app->make(PresenceReader::class)->isOnline($actor->actorId());
    }
}

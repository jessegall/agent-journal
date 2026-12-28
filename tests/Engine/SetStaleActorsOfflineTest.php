<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Contracts\DriverLauncher;
use App\Engine\Presence\Commands\RecordActorPresence\RecordActorPresenceCommand;
use App\Engine\Presence\Jobs\SetStaleActorsOffline;
use App\Engine\Presence\PresenceReader;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Models\DriverRun;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(SetStaleActorsOffline::class)]
final class SetStaleActorsOfflineTest extends EngineTestCase
{
    private const string EVERY_MINUTE = '* * * * *';

    private const string INBOX_ID = '01jbbbbbbbbbbbbbbbbbbbbbb7';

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

    #[TestWith([true])]
    #[TestWith([false])]
    public function test_an_agent_stays_online_only_while_its_container_is_at_work(bool $isAtWork): void
    {
        $actor = $this->onlineActor();
        $tokenHash = DriverRun::hashOf(Str::random());

        $this->dispatch(new CreateDriverRunCommand(
            $actor->actorId(),
            self::INBOX_ID,
            $tokenHash,
            StreamJsonDriver::class,
            DriverRunType::Turn,
        ));

        $launcher = $this->createStub(DriverLauncher::class);

        $launcher->method('isAgentContainerAtWork')->willReturn($isAtWork);

        $this->app->instance(DriverLauncher::class, $launcher);

        $this->travel(20)->minutes();
        $this->runSchedule();

        $this->assertSame($isAtWork, $this->isOnline($actor));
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

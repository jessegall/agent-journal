<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Sessions;

use App\Deprecated\Sessions\Commands\MarkSessionDriverReady\MarkSessionDriverReadyCommand;
use App\Deprecated\Sessions\Commands\StartSessionDriver\StartSessionDriverCommand;
use App\Deprecated\Sessions\Commands\StopSessionDriver\StopSessionDriverCommand;
use App\Deprecated\Sessions\Enums\DriverLifecycle;
use Illuminate\Support\Facades\Queue;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * Only the session's current generation is stopped; a stop of an older one changes nothing.
 */
#[TestsCommand(StopSessionDriverCommand::class)]
final class StopSessionDriverTest extends TestCase
{
    private const string GENERATION = '00000000-0000-4000-8000-000000000003';

    private const string OLD_GENERATION = '00000000-0000-4000-8000-000000000004';

    use RefreshHookDatabase;

    public function test_only_the_current_generation_stops(): void
    {
        $session = $this->journal->owner()->agent('Writer')->sessionOf('Writer');
        $this->journal->asSystem(new StartSessionDriverCommand($session->id, self::GENERATION));

        $this->journal->asSystem(new StopSessionDriverCommand($session->id, self::OLD_GENERATION));
        $isStillStarting = $session->driver()->firstOrFail()->lifecycle === DriverLifecycle::Starting;
        $this->journal->asSystem(new StopSessionDriverCommand($session->id, self::GENERATION));

        $driver = $session->driver()->firstOrFail();
        $this->assertSame([true, DriverLifecycle::Stopping], [$isStillStarting, $driver->lifecycle]);
    }

    public function test_an_idle_stop_ends_only_a_driver_still_idle_at_its_deadline(): void
    {
        Queue::fake();
        $session = $this->journal->owner()->agent('Writer')->sessionOf('Writer');
        $this->journal->asSystem(new StartSessionDriverCommand($session->id, self::GENERATION));
        $this->journal->asSystem(new MarkSessionDriverReadyCommand($session->id, 'resume', self::GENERATION));
        $deadline = $session->driver()->firstOrFail()->idle_due_at;
        $stop = new StopSessionDriverCommand($session->id, self::GENERATION, $deadline->toIso8601String());
        $later = $deadline->addMinute()->toIso8601String();
        $stale = new StopSessionDriverCommand($session->id, self::GENERATION, $later);

        $this->travelTo($deadline->subSecond());
        $this->journal->asSystem($stop);
        $isReadyBefore = $session->driver()->firstOrFail()->lifecycle === DriverLifecycle::Ready;
        $this->travelTo($deadline);
        $this->journal->asSystem($stale);
        $isReadyForStale = $session->driver()->firstOrFail()->lifecycle === DriverLifecycle::Ready;
        $this->journal->asSystem($stop);

        $driver = $session->driver()->firstOrFail();
        $this->assertSame([true, true], [$isReadyBefore, $isReadyForStale]);
        $this->assertSame([DriverLifecycle::Stopping, null], [$driver->lifecycle, $driver->idle_since]);
    }
}

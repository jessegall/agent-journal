<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Sessions;

use App\Deprecated\Sessions\Commands\MarkSessionDriverReady\MarkSessionDriverReadyCommand;
use App\Deprecated\Sessions\Commands\StartSessionDriver\StartSessionDriverCommand;
use App\Deprecated\Sessions\Commands\StopIdleDrivers\StopIdleDriversCommand;
use App\Deprecated\Sessions\Enums\DriverLifecycle;
use Illuminate\Support\Facades\Queue;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * The sweep stops each kept driver that idled to its deadline, even when its delayed stop never ran, and leaves the
 * drivers whose deadline has not come.
 */
#[TestsCommand(StopIdleDriversCommand::class)]
final class StopIdleDriversTest extends TestCase
{
    private const string GENERATION = '00000000-0000-4000-8000-000000000003';

    private const string LATER_GENERATION = '00000000-0000-4000-8000-000000000004';

    use RefreshHookDatabase;

    public function test_only_a_driver_idle_to_its_deadline_is_stopped(): void
    {
        Queue::fake();
        $this->journal->owner()->agent('Writer')->agent('Reader');
        $writer = $this->journal->sessionOf('Writer');
        $reader = $this->journal->sessionOf('Reader');
        $this->journal->asSystem(new StartSessionDriverCommand($writer->id, self::GENERATION));
        $this->journal->asSystem(new MarkSessionDriverReadyCommand($writer->id, 'resume', self::GENERATION));
        $this->travel(5)->minutes();
        $this->journal->asSystem(new StartSessionDriverCommand($reader->id, self::LATER_GENERATION));
        $this->journal->asSystem(new MarkSessionDriverReadyCommand($reader->id, 'resume', self::LATER_GENERATION));

        $this->travelTo($writer->driver()->firstOrFail()->idle_due_at);
        $this->journal->asSystem(new StopIdleDriversCommand(), 'idle drivers');

        $lifecycles = [$writer->driver()->firstOrFail()->lifecycle, $reader->driver()->firstOrFail()->lifecycle];
        $this->assertSame([DriverLifecycle::Stopping, DriverLifecycle::Ready], $lifecycles);
    }
}

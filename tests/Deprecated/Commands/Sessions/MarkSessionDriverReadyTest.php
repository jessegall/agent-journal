<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Sessions;

use App\Deprecated\Sessions\Commands\MarkSessionDriverReady\MarkSessionDriverReadyCommand;
use App\Deprecated\Sessions\Commands\StartSessionDriver\StartSessionDriverCommand;
use App\Deprecated\Sessions\Enums\DriverLifecycle;
use App\Deprecated\Sessions\Jobs\StopIdleDriver;
use Illuminate\Support\Facades\Queue;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * The starting generation becomes ready with the id of the session its provider resumes; a generation that is no
 * longer the session's changes nothing.
 */
#[TestsCommand(MarkSessionDriverReadyCommand::class)]
final class MarkSessionDriverReadyTest extends TestCase
{
    private const string GENERATION = '00000000-0000-4000-8000-000000000003';

    private const string OLD_GENERATION = '00000000-0000-4000-8000-000000000004';

    use RefreshHookDatabase;

    public function test_only_the_sessions_starting_generation_becomes_ready(): void
    {
        Queue::fake();
        $session = $this->journal->owner()->agent('Writer')->sessionOf('Writer');
        $this->journal->asSystem(new StartSessionDriverCommand($session->id, self::GENERATION));

        $this->journal->asSystem(new MarkSessionDriverReadyCommand($session->id, 'old-resume', self::OLD_GENERATION));
        $this->journal->asSystem(new MarkSessionDriverReadyCommand($session->id, 'resume', self::GENERATION));

        $driver = $session->driver()->firstOrFail();
        $this->assertSame([DriverLifecycle::Ready, 'resume'], [$driver->lifecycle, $driver->resume_id]);
        $this->assertNotNull($driver->idle_due_at);
        Queue::assertPushed(StopIdleDriver::class, fn (StopIdleDriver $stop) => $stop->delay == $driver->idle_due_at);
    }
}

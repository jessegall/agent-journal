<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Sessions;

use App\Deprecated\Sessions\Commands\MarkSessionDriverReady\MarkSessionDriverReadyCommand;
use App\Deprecated\Sessions\Commands\StartSessionDriver\StartSessionDriverCommand;
use App\Deprecated\Sessions\Commands\StopSessionDriver\StopSessionDriverCommand;
use App\Deprecated\Sessions\Enums\DriverLifecycle;
use App\Deprecated\Sessions\Exceptions\DriverNotReady;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * A session's first kept driver starts its first generation; a later start makes a new generation of the same driver
 * that keeps the session its provider resumes.
 */
#[TestsCommand(StartSessionDriverCommand::class)]
final class StartSessionDriverTest extends TestCase
{
    private const string FIRST_GENERATION = '00000000-0000-4000-8000-000000000001';

    private const string SECOND_GENERATION = '00000000-0000-4000-8000-000000000002';

    use RefreshHookDatabase;

    public function test_a_later_generation_keeps_the_drivers_resume_id(): void
    {
        $session = $this->journal->owner()->agent('Writer')->sessionOf('Writer');

        $this->journal->asSystem(new StartSessionDriverCommand($session->id, self::FIRST_GENERATION));
        $this->journal->asSystem(new MarkSessionDriverReadyCommand($session->id, 'resume', self::FIRST_GENERATION));
        $this->journal->asSystem(new StartSessionDriverCommand($session->id, self::SECOND_GENERATION));

        $driver = $session->driver()->firstOrFail();
        $this->assertSame(
            [self::SECOND_GENERATION, DriverLifecycle::Starting, 'resume'],
            [$driver->generation, $driver->lifecycle, $driver->resume_id],
        );
    }

    public function test_no_generation_starts_while_the_previous_one_is_still_stopping(): void
    {
        $session = $this->journal->owner()->agent('Writer')->sessionOf('Writer');
        $this->journal->asSystem(new StartSessionDriverCommand($session->id, self::FIRST_GENERATION));
        $this->journal->asSystem(new StopSessionDriverCommand($session->id, self::FIRST_GENERATION));

        $start = new StartSessionDriverCommand($session->id, self::SECOND_GENERATION);

        $this->assertThrows(fn () => $this->journal->asSystem($start), DriverNotReady::class);
        $this->assertSame(self::FIRST_GENERATION, $session->driver()->firstOrFail()->generation);
    }
}

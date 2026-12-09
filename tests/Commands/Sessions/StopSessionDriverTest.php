<?php

declare(strict_types=1);

namespace Tests\Commands\Sessions;

use App\Sessions\Commands\StartSessionDriver\StartSessionDriverCommand;
use App\Sessions\Commands\StopSessionDriver\StopSessionDriverCommand;
use App\Sessions\Enums\DriverLifecycle;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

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
        $this->assertSame([true, DriverLifecycle::Stopped], [$isStillStarting, $driver->lifecycle]);
    }
}

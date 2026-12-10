<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Agents;

use App\Agents\Commands\StartNewProviderSession\StartNewProviderSessionCommand;
use App\Agents\Exceptions\StartRefused;
use App\Sessions\Commands\MarkSessionDriverReady\MarkSessionDriverReadyCommand;
use App\Sessions\Commands\StartSessionDriver\StartSessionDriverCommand;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * The owner starts a new provider session after its provider refused the last one: the driver forgets the session it
 * resumed and records the choice; an agent with no live session is refused.
 */
#[TestsCommand(StartNewProviderSessionCommand::class)]
final class StartNewProviderSessionTest extends TestCase
{
    private const string GENERATION = '00000000-0000-4000-8000-000000000007';

    private const string RESUME_ID = 'resume-7';

    use RefreshHookDatabase;

    public function test_the_driver_forgets_its_provider_session_and_records_the_choice(): void
    {
        $session = $this->journal->owner()->agent('Writer')->sessionOf('Writer');
        $this->journal->asSystem(new StartSessionDriverCommand($session->id, self::GENERATION));
        $this->journal->asSystem(new MarkSessionDriverReadyCommand($session->id, self::RESUME_ID, self::GENERATION));

        $this->journal->asOwner(new StartNewProviderSessionCommand($session->agent_id));

        $driver = $session->driver()->firstOrFail();
        $this->assertSame(null, $driver->resume_id);
        $this->assertNotNull($driver->recovery_chosen_at);
    }

    public function test_an_agent_with_no_live_session_is_refused(): void
    {
        $agent = $this->journal->owner()->idleAgent('Idle')->agentCalled('Idle');

        $this->expectException(StartRefused::class);

        $this->journal->asOwner(new StartNewProviderSessionCommand($agent->id));
    }
}

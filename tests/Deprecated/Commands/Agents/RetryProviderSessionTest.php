<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Agents;

use App\Agents\Commands\RetryProviderSession\RetryProviderSessionCommand;
use App\Agents\Exceptions\StartRefused;
use App\Sessions\Commands\MarkSessionDriverReady\MarkSessionDriverReadyCommand;
use App\Sessions\Commands\StartSessionDriver\StartSessionDriverCommand;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * The owner resumes the same provider session after its provider refused it: the driver keeps the session it resumes
 * and records the choice; an agent with no live session is refused.
 */
#[TestsCommand(RetryProviderSessionCommand::class)]
final class RetryProviderSessionTest extends TestCase
{
    private const string GENERATION = '00000000-0000-4000-8000-000000000007';

    private const string RESUME_ID = 'resume-7';

    use RefreshHookDatabase;

    public function test_the_driver_keeps_its_provider_session_and_records_the_choice(): void
    {
        $session = $this->journal->owner()->agent('Writer')->sessionOf('Writer');
        $this->journal->asSystem(new StartSessionDriverCommand($session->id, self::GENERATION));
        $this->journal->asSystem(new MarkSessionDriverReadyCommand($session->id, self::RESUME_ID, self::GENERATION));

        $this->journal->asOwner(new RetryProviderSessionCommand($session->agent_id));

        $driver = $session->driver()->firstOrFail();
        $this->assertSame(self::RESUME_ID, $driver->resume_id);
        $this->assertNotNull($driver->recovery_chosen_at);
    }

    public function test_an_agent_with_no_live_session_is_refused(): void
    {
        $agent = $this->journal->owner()->idleAgent('Idle')->agentCalled('Idle');

        $this->expectException(StartRefused::class);

        $this->journal->asOwner(new RetryProviderSessionCommand($agent->id));
    }
}

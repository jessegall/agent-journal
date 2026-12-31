<?php

declare(strict_types=1);

namespace Domain\TestExtension\Tests;

use App\Engine\Drivers\Enums\StartStep;
use Domain\Core\Agents\Dto\StartObservation;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Agents\Tests\Support\SeedsStarts;
use Domain\TestExtension\Listeners\NoteAgentWaiting;
use Domain\TestExtension\Models\Note;
use Domain\TestExtension\TestExtensionDomain;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * An extension sees that an agent waits for a free place to run.
 */
#[TestSubject(NoteAgentWaiting::class)]
final class NoteAgentWaitingTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsStarts;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('migrate', [
            '--path' => new TestExtensionDomain()->migrations(),
            '--realpath' => true,
        ]);
    }

    public function test_a_start_that_waits_for_a_free_place_leaves_a_note(): void
    {
        $agent = $this->agentStartingAt(StartStep::MakeContainer, $this->actor());

        $this->assertSame([], Note::query()->pluck('title')->all());

        $this->startFor($agent, $this->startOf($agent)->inbox_id, StartObservation::running([StartStep::WaitForPlace]));

        $line = __('test_extension.note_of_agent_waiting', ['name' => 'Ada']);

        $this->assertSame([$line], Note::query()->pluck('title')->all());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function extraDomains(): array
    {
        return [TestExtensionDomain::class];
    }
}

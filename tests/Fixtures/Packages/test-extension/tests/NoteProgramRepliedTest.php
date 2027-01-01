<?php

declare(strict_types=1);

namespace Domain\TestExtension\Tests;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Some;
use Domain\TestExtension\Listeners\NoteProgramReplied;
use Domain\TestExtension\TestExtensionDomain;
use Domain\Toolkits\Events\AgentProgramAnswered;
use Domain\Toolkits\ToolkitsDomain;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(NoteProgramReplied::class)]
#[RequiresOptionalDomain(ToolkitsDomain::class)]
final class NoteProgramRepliedTest extends EngineTestCase
{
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

    public function test_it_creates_a_note_of_what_came_of_a_program(): void
    {
        $allowedByActorId = $this->actor()->actorId();

        event(new AgentProgramAnswered('an-agent', 'demo', $allowedByActorId, new Some('No Docker.')));

        $this->assertDatabaseHas('test_extension_notes', ['title' => 'demo: No Docker.']);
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

<?php

declare(strict_types=1);

namespace Domain\TestExtension\Tests;

use Domain\TestExtension\Http\Pages\Setup\NotesReadingSetupPage;
use Domain\TestExtension\TestExtensionDomain;
use Inertia\Testing\AssertableInertia;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * The step of the setup about reading notes.
 */
#[TestSubject(NotesReadingSetupPage::class)]
final class NotesReadingSetupPageTest extends EngineTestCase
{
    public function test_an_owner_finds_it_as_step_2_of_2(): void
    {
        $this->actingOwner();

        $this->get(route('test-notes.setup.reading'))->assertInertia(static fn (AssertableInertia $page) => $page
            ->component('test-notes/Setup')
            ->where('header.stage', 2)
            ->where('header.stageCount', 2)
            ->etc());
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

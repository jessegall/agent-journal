<?php

declare(strict_types=1);

namespace Domain\TestExtension\Tests;

use Domain\TestExtension\Http\Pages\NotesIndexPage;
use Domain\TestExtension\TestExtensionDomain;
use Inertia\Testing\AssertableInertia;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(NotesIndexPage::class)]
final class NotesIndexPageTest extends EngineTestCase
{
    public function test_the_extension_opens_its_notes_list(): void
    {
        $this->actor();

        $this->get(route('test-notes.index'))->assertInertia(static fn (AssertableInertia $page) => $page
            ->component('list/Index')
            ->has('results.items', 0)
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

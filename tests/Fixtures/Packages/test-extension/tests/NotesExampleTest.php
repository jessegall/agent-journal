<?php

declare(strict_types=1);

namespace Domain\TestExtension\Tests;

use Domain\TestExtension\Examples\NotesExample;
use Domain\TestExtension\Models\Note;
use Domain\TestExtension\TestExtensionDomain;
use Inertia\Testing\AssertableInertia;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\ChecksPageExamples;
use Tests\Support\EngineTestCase;
use Tests\Support\MigratesFixtures;

#[TestSubject(NotesExample::class)]
final class NotesExampleTest extends EngineTestCase
{
    use ChecksPageExamples;
    use MigratesFixtures;

    /**
     * Makes the table of the package, which the database of the other tests has not.
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->migrateFixtures(new TestExtensionDomain()->migrations());
    }

    public function test_the_example_fits_the_notes_page(): void
    {
        $this->actor();

        $this->assertExampleFitsItsPage($this->app->make(NotesExample::class));
    }

    public function test_the_empty_page_leads_to_made_up_notes_that_nothing_saves(): void
    {
        $this->actor();

        $this->get('/test-notes')->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('frame.exampleHref', '/examples/test-notes'));

        $this->get('/examples/test-notes')->assertInertia(static fn (AssertableInertia $page) => $page
            ->component('list/Index')
            ->has('results.items', 3)
            ->where('results.items.0.key', 'example:paint')
            ->where('example.closeHref', '/test-notes'));

        $this->assertSame(0, Note::query()->count());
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

<?php

declare(strict_types=1);

namespace Domain\TestExtension\Tests;

use App\Http\Pages\Help\HelpJournalPage;
use Domain\TestExtension\TestExtensionDomain;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * With an extension that fills the first page of the help, the journal's own help stands one step behind it.
 */
#[TestSubject(HelpJournalPage::class)]
final class HelpJournalPageTest extends EngineTestCase
{
    public function test_the_first_page_is_the_extensions_and_leads_to_the_journals(): void
    {
        $this->actor();

        $this->get('/help')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('fronts.0.title', __('test_extension.help.title'))
            ->has('fronts.0.subjects', 1)
            ->has('subjects', 0)
            ->where('journalLink.href', route('help.journal')));

        $this->get('/help/journal')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('subjects', static fn (Collection $subjects): bool => $subjects->contains('label', 'Tasks'))
            ->has('areas', 2));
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

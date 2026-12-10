<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Routes;

use Domain\Documents\Commands\CreateReport\CreateReportCommand;
use Domain\Documents\DocumentsDomain;
use Domain\Documents\Http\Layouts\Documents\DocumentsPageLayout;
use Domain\Documents\Tests\Fixtures\DocumentFixtureBuilder;
use Inertia\Testing\AssertableInertia;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;
use Tests\Deprecated\Support\TestProjectFactory;

/**
 * The owner opens the library of documents and reports.
 */
#[TestsRoute('GET', 'documents.library')]
final class DocumentsControllerLibraryGetTest extends GuardedRouteEntryTestCase
{
    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(...DomainBoot::withRequirements(DocumentsDomain::class));
    }

    public function test_the_page_lays_out_documents_and_reports_as_one_list_newest_first(): void
    {
        $journal = $this->journal->owner()->installProfiles();
        $document = $journal->fixtures(DocumentFixtureBuilder::class)
            ->publishedDocument('Design', 'Owner', 'The text')
            ->documentCalled('Design');
        $report = $journal->runAs(
            'Owner',
            new CreateReportCommand(
                title: 'Trace',
                abstract: 'The cause.',
                body: "# Trace\nFound it.",
                projectId: TestProjectFactory::local()->id,
            ),
        )->get();

        $this->actingAs($journal->ownerUser())->get(route('documents.library'))->assertInertia(
            fn (AssertableInertia $page) => $page->component(DocumentsPageLayout::COMPONENT)
                ->where('results.total', 2)
                ->where('results.items.0.label', "report {$report->number} · Trace")
                ->where('results.items.1.label', "doc {$document->number} · Design")
                ->where('filters.search.label', null)
                ->where('filters.choices.0.isCurrent', true)
                ->etc(),
        );
    }

    public function test_a_search_from_outside_finds_records_by_their_text_and_says_where(): void
    {
        $journal = $this->journal->owner()->installProfiles();
        $journal->fixtures(DocumentFixtureBuilder::class)->publishedDocument('Design', 'Owner', 'The text');
        $report = $journal->runAs(
            'Owner',
            new CreateReportCommand(
                title: 'Trace',
                abstract: 'The cause.',
                body: "# Trace\nFound it.",
                projectId: TestProjectFactory::local()->id,
            ),
        )->get();

        $this->actingAs($journal->ownerUser())->get(route('documents.library', ['q' => 'Found']))->assertInertia(
            fn (AssertableInertia $page) => $page
                ->where('results.total', 1)
                ->where('results.items.0.key', "report-{$report->number}")
                ->where('results.items.0.line', fn (string $line) => str_starts_with($line, 'report: '))
                ->where('filters.search.label', null)
                ->where('filters.search.words', 'Found')
                ->etc(),
        );
    }

    public function test_the_settled_filter_leaves_out_records_that_still_request_for_attention(): void
    {
        $journal = $this->journal->owner()->installProfiles();
        $journal->fixtures(DocumentFixtureBuilder::class)->publishedDocument('Design', 'Owner', 'The text');

        $this->actingAs($journal->ownerUser())->get(route('documents.library', ['filter' => 'settled']))->assertInertia(
            fn (AssertableInertia $page) => $page->where('results.total', 0)->etc(),
        );
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->installProfiles();

        return RouteCall::as(Caller::User);
    }
}

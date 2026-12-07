<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Routes;

use Domain\Documents\Commands\CreateReport\CreateReportCommand;
use Domain\Documents\DocumentsDomain;
use Domain\Documents\Http\Layouts\Documents\DocumentsPageLayout;
use Inertia\Testing\AssertableInertia;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;
use Tests\Support\TestProjectFactory;

/**
 * The owner opens a report's page.
 */
#[TestsRoute('GET', 'documents.report')]
final class DocumentsControllerReportGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_report_opens_on_its_page_with_its_text_as_html(): void
    {
        $call = $this->arrangedCall();
        $this->journal->installProfiles();

        $this->actingAs($this->journal->ownerUser())
            ->get(route('documents.report', $call->parameters))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component(DocumentsPageLayout::COMPONENT)
                ->where('target.report.title', 'Trace')
                ->where('tab', 'text')
                ->where('target.bodyHtml', fn (string $html) => str_contains($html, 'Found it.'))
                ->has('text.comments')
                ->has('comments.items')
                ->missing('details')
                ->etc());
    }

    protected static function bootedDomains(): array
    {
        return \Tests\Support\DomainBoot::withRequirements(\Domain\Profiles\ProfilesDomain::class, ...DomainBoot::withRequirements(DocumentsDomain::class));
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->installProfiles();

        $report = $journal->run(
            new CreateReportCommand(
                title: 'Trace',
                abstract: 'The cause.',
                body: "# Trace\nFound it.",
                projectId: TestProjectFactory::local()->id,
            ),
        )->get();

        return RouteCall::as(Caller::User)
            ->parameters(['report' => $report->number]);
    }
}

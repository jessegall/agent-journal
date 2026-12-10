<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Routes;

use Domain\Documents\Commands\CreateReport\CreateReportCommand;
use Domain\Documents\DocumentsDomain;
use Domain\Documents\Http\Layouts\Documents\DocumentsPageLayout;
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
                ->where('record.page.title', 'Trace')
                ->where('tab', 'text')
                ->where('text', fn (string $html) => str_contains($html, 'Found it.'))
                ->has('commentContext.target')
                ->where('publicShare', false)
                ->has('comments.items')
                ->missing('details')
                ->etc());
    }

    public function test_opening_sharing_loads_the_public_share_and_leaves_text_comments_and_feedback_idle(): void
    {
        $call = $this->arrangedCall();
        $this->journal->installProfiles();

        $this->actingAs($this->journal->ownerUser())
            ->get(route('documents.report', $call->parameters))
            ->assertInertia(fn (AssertableInertia $page) => $page->reloadOnly('publicShare', fn (AssertableInertia $reload) => $reload
                ->where('publicShare', false)
                ->missing('text')
                ->missing('comments')
                ->missing('commentContext')
                ->missing('feedbackChoices')
                ->missing('record')
                ->etc()));
    }

    public function test_the_text_renders_only_when_it_is_selected(): void
    {
        $call = $this->arrangedCall();
        $this->journal->installProfiles();

        $this->actingAs($this->journal->ownerUser())
            ->get(route('documents.report', $call->parameters))
            ->assertInertia(function (AssertableInertia $page) use ($call): void {
                $page->reloadOnly('text', fn (AssertableInertia $reload) => $reload
                    ->where('text', fn (string $html) => str_contains($html, 'Found it.'))
                    ->missing('record')
                    ->missing('comments')
                    ->etc());
                $page->reloadOnly('record', fn (AssertableInertia $reload) => $reload
                    ->where('record.number', (string) $call->parameters['report'])
                    ->missing('text')
                    ->etc());
            });
    }

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(...DomainBoot::withRequirements(DocumentsDomain::class));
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

<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Routes;

use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\DocumentsDomain;
use Domain\Documents\Http\Controllers\DocumentsController;
use Inertia\Testing\AssertableInertia;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;
use Tests\Support\TestProjects;

/**
 * The owner opens a document's page.
 */
#[TestsRoute('GET', 'documents.document')]
final class DocumentsControllerDocumentGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_document_opens_on_its_page_at_its_text_with_the_other_tabs_unread(): void
    {
        $call = $this->arrangedCall();
        $this->journal->installProfiles();

        $this->actingAs($this->journal->ownerUser())
            ->get(route('documents.document', $call->parameters))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component(DocumentsController::PAGE)
                ->where('record.document.title', 'Design')
                ->where('record.tab', 'text')
                ->has('record.text.lines')
                ->has('record.actions')
                ->where('record.history', null)
                ->where('record.details', null)
                ->etc());
    }

    public function test_the_history_tab_reads_the_revisions_alone(): void
    {
        $call = $this->arrangedCall();
        $this->journal->installProfiles();

        $this->actingAs($this->journal->ownerUser())
            ->get(route('documents.document', [...$call->parameters, 'tab' => 'history']))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('record.tab', 'history')
                ->has('record.history')
                ->where('record.text', null)
                ->etc());
    }

    public function test_a_document_it_cannot_read_replies_not_found_instead_of_sending_it_back_to_itself(): void
    {
        $this->arrangedCall();

        $this->actingAs($this->journal->ownerUser())
            ->get(route('documents.document', ['document' => 99]))
            ->assertNotFound();
    }

    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(DocumentsDomain::class);
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->installProfiles();

        $document = $journal->run(
            new CreateDocumentCommand('Design', 'The plan.', "# Design\nText.", TestProjects::local()->id),
        );

        return RouteCall::as(Caller::User)
            ->parameters(['document' => $document->number]);
    }
}

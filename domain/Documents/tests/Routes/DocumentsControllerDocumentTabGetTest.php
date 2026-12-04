<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Routes;

use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\DocumentsDomain;
use Inertia\Testing\AssertableInertia;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;
use Tests\Support\TestProjects;

/**
 * The owner opens a tab of a document's page by its own address.
 */
#[TestsRoute('GET', 'documents.document-tab')]
final class DocumentsControllerDocumentTabGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_history_tab_reads_the_revisions_alone(): void
    {
        $call = $this->arrangedCall();
        $this->journal->installProfiles();

        $this->actingAs($this->journal->ownerUser())
            ->get(route('documents.document-tab', $call->parameters))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('record.tab', 'history')
                ->has('record.history')
                ->missing('record.text')
                ->etc());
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
            ->parameters(['document' => $document->number, 'tab' => 'history']);
    }
}

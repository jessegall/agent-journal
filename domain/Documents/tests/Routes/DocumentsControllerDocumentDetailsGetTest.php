<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Routes;

use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\DocumentsDomain;
use Inertia\Testing\AssertableInertia;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;
use Tests\Support\TestProjectFactory;

/**
 * The owner opens a document at its Details tab, by its own address.
 */
#[TestsRoute('GET', 'documents.document-details')]
final class DocumentsControllerDocumentDetailsGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_details_tab_reads_the_details_alone(): void
    {
        $call = $this->arrangedCall();
        $this->journal->installProfiles();

        $this->actingAs($this->journal->ownerUser())
            ->get(route('documents.document-details', $call->parameters))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('tab', 'details')
                ->has('details.settlements')
                ->has('record.attention')
                ->has('editing.status')
                ->missing('documentText')
                ->missing('comments')
                ->etc());
    }

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(...DomainBoot::withRequirements(DocumentsDomain::class));
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->installProfiles();

        $document = $journal->run(
            new CreateDocumentCommand('Design', 'The plan.', "# Design\nText.", TestProjectFactory::local()->id),
        )->get();

        return RouteCall::as(Caller::User)
            ->parameters(['document' => $document->number]);
    }
}

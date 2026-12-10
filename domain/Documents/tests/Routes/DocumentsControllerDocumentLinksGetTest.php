<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Routes;

use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\DocumentsDomain;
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
 * The owner opens a document at its Links tab, by its own address.
 */
#[TestsRoute('GET', 'documents.document-links')]
final class DocumentsControllerDocumentLinksGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_links_tab_reads_the_links_alone(): void
    {
        $call = $this->arrangedCall();
        $this->journal->installProfiles();

        $this->actingAs($this->journal->ownerUser())
            ->get(route('documents.document-links', $call->parameters))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('tab', 'links')
                ->where('links.source', "doc {$call->parameters['document']}")
                ->where('links.linkUrl', route('links.add', absolute: false))
                ->where('links.unlinkUrl', route('links.remove', absolute: false))
                ->has('record.tabs')
                ->missing('documentText')
                ->missing('commentContext')
                ->missing('comments')
                ->missing('feedbackChoices')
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

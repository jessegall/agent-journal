<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Routes;

use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\DocumentsDomain;
use Domain\Documents\Http\Pages\Revision\RevisionPage;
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
 * The owner opens a revision of a document.
 */
#[TestsRoute('GET', 'documents.revision')]
final class DocumentsControllerRevisionGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_revision_opens_on_its_page_with_its_text(): void
    {
        $call = $this->arrangedCall();
        $this->journal->installProfiles();

        $this->actingAs($this->journal->ownerUser())
            ->get(route('documents.revision', $call->parameters))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component(RevisionPage::COMPONENT)
                ->where('revision.number', '1')
                ->has('text')
                ->missing('bodyHtml'));
    }

    public function test_the_revision_text_renders_only_when_it_is_selected(): void
    {
        $call = $this->arrangedCall();
        $this->journal->installProfiles();

        $this->actingAs($this->journal->ownerUser())
            ->get(route('documents.revision', $call->parameters))
            ->assertInertia(function (AssertableInertia $page): void {
                $page->reloadOnly('text', fn (AssertableInertia $reload) => $reload
                    ->where('text', fn (string $html) => str_contains($html, 'Text.'))
                    ->missing('revision')
                    ->missing('reader')
                    ->etc());
                $page->reloadOnly('revision', fn (AssertableInertia $reload) => $reload
                    ->where('revision.number', '1')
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

        $document = $journal->run(
            new CreateDocumentCommand('Design', 'The plan.', "# Design\nText.", TestProjectFactory::local()->id),
        )->get();

        return RouteCall::as(Caller::User)
            ->parameters(['document' => $document->number, 'revision' => 1]);
    }
}

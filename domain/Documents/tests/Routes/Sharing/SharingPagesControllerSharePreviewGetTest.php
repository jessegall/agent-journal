<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Routes\Sharing;

use App\Http\Controllers\Sharing\SharingPagesController;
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
 * The owner opens the preview of what sharing a record would show.
 */
#[TestsRoute('GET', 'sharing.share-preview')]
final class SharingPagesControllerSharePreviewGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_preview_of_the_record_named_is_sent(): void
    {
        $call = $this->arrangedCall();

        $visit = $this->actingAs($this->journal->ownerUser())->get(route($this->entry()->name, $call->parameters));

        $visit->assertOk()->assertInertia(
            fn (AssertableInertia $page) => $page
                ->component(SharingPagesController::PREVIEW_PAGE)
                ->where('preview.rootTitle', 'Design')
                ->has('preview.candidates')
                ->etc(),
        );
    }

    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(DocumentsDomain::class);
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $document = $journal->owner()->installProfiles()->run(new CreateDocumentCommand('Design', 'The plan.', "# Design\nText.", TestProjects::local()->id));

        return RouteCall::as(Caller::User)
            ->parameters(['reference' => "doc {$document->number}"]);
    }
}

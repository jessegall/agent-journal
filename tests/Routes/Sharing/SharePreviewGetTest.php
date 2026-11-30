<?php

declare(strict_types=1);

namespace Tests\Routes\Sharing;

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
final class SharePreviewGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_preview_is_headed_with_before_you_share_above_its_choices(): void
    {
        $call = $this->arrangedCall();
        $this->journal->installProfiles();

        $visit = $this->actingAs($this->journal->ownerUser())->get(route($this->entry()->name, $call->parameters));

        $visit->assertOk()->assertInertia(
            fn (AssertableInertia $page) => $page
                ->component('layout/DeclaredLayout')
                ->where('page.status', 'ready')
                ->where('page.data.root.children.0.style', 'page-head')
                ->where('page.data.root.children.1.children.0.key', 'before-you-share')
                ->where('page.data.root.children.1.children.0.style', 'card')
                ->where('page.data.root.children.1.children.0.children.0.key', 'head')
                ->where('page.data.root.children.1.children.1.native.renderer', 'sharing:sharing/pages/sharing/SharePreviewPart')
                ->missing('page.data.shown'),
        );
    }

    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(DocumentsDomain::class);
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $document = $journal->owner()->run(new CreateDocumentCommand('Design', 'The plan.', "# Design\nText.", TestProjects::local()->id));

        return RouteCall::as(Caller::User)
            ->parameters(['reference' => "doc {$document->number}"]);
    }
}

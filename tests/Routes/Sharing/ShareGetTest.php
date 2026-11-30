<?php

declare(strict_types=1);

namespace Tests\Routes\Sharing;

use App\Models\Sharing\ShareGatewayConfiguration;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\DocumentsDomain;
use Domain\Documents\Models\Document;
use Inertia\Testing\AssertableInertia;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;
use Tests\Support\Sharing\FakeShareGateway;
use Tests\Support\TestProjects;

/**
 * The owner opens a share's page.
 */
#[TestsRoute('GET', 'sharing.share')]
final class ShareGetTest extends GuardedRouteEntryTestCase
{
    public function test_a_publication_body_can_change_without_rereading_the_page(): void
    {
        $this->arrange($this->journal);
        $this->journal->installProfiles();
        $share = $this->journal->shareCalled('Design');

        $this->actingAs($this->journal->ownerUser())->get(route('sharing.share', ['share' => $share->id]))->assertInertia(
            fn (AssertableInertia $page) => $page
                ->where('share_body.data.shown.choices.0.isChosen', true)
                ->reloadOnly('share_body', fn (AssertableInertia $part) => $part
                    ->missing('page')
                    ->where('share_body.data.shown.choices.0.key', 'share')),
        );
    }

    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(DocumentsDomain::class);
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $document = $journal->owner()->run(new CreateDocumentCommand('Design', 'The plan.', "# Design\nText.", TestProjects::local()->id));
        $root = Document::query()->findOrFail($document->id)->shareIdentity();
        $configuration = ShareGatewayConfiguration::create(FakeShareGateway::settings());
        $journal->shareForADay('Design', $root, $configuration);
        $share = $journal->shareCalled('Design');

        return RouteCall::as(Caller::User)
            ->parameters(['share' => $share->id]);
    }
}

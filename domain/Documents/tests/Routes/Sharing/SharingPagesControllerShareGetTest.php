<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Routes\Sharing;

use App\Http\Controllers\Sharing\SharingPagesController;
use App\Sharing\Models\ShareGatewayConfiguration;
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
final class SharingPagesControllerShareGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_share_opens_at_its_details_with_the_audit_unread(): void
    {
        $this->arrange($this->journal);
        $this->journal->installProfiles();
        $share = $this->journal->shareCalled('Design');

        $this->actingAs($this->journal->ownerUser())->get(route('sharing.share', ['share' => $share->id]))->assertInertia(
            fn (AssertableInertia $page) => $page
                ->component(SharingPagesController::SHARE_PAGE)
                ->where('number', $share->number)
                ->where('tab', 'share')
                ->has('controls')
                ->has('runtime')
                ->has('details.members')
                ->where('audit', null)
                ->etc(),
        );
    }

    public function test_the_audit_tab_reads_the_audit_alone(): void
    {
        $this->arrange($this->journal);
        $this->journal->installProfiles();
        $share = $this->journal->shareCalled('Design');

        $this->actingAs($this->journal->ownerUser())
            ->get(route('sharing.share', ['share' => $share->id, 'tab' => 'audit']))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('tab', 'audit')
                ->has('audit')
                ->where('details', null)
                ->etc());
    }

    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(DocumentsDomain::class);
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $document = $journal->owner()->installProfiles()->run(new CreateDocumentCommand('Design', 'The plan.', "# Design\nText.", TestProjects::local()->id));
        $root = Document::query()->findOrFail($document->id)->shareIdentity();
        $configuration = ShareGatewayConfiguration::create(FakeShareGateway::settings());
        $journal->shareForADay('Design', $root, $configuration);
        $share = $journal->shareCalled('Design');

        return RouteCall::as(Caller::User)
            ->parameters(['share' => $share->id]);
    }
}

<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Routes\Sharing;

use App\Http\Layouts\Share\SharePageLayout;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\DocumentsDomain;
use Domain\Documents\Models\Document;
use Inertia\Testing\AssertableInertia;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;
use Tests\Deprecated\Support\Sharing\FakeShareGateway;
use Tests\Deprecated\Support\TestProjectFactory;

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
                ->component(SharePageLayout::COMPONENT)
                ->where('target.number', $share->number)
                ->where('tab', 'share')
                ->has('controls')
                ->has('runtime')
                ->has('details.members')
                ->missing('audit')
                ->etc(),
        );
    }

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(...DomainBoot::withRequirements(DocumentsDomain::class));
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $document = $journal->owner()->installProfiles()->run(new CreateDocumentCommand('Design', 'The plan.', "# Design\nText.", TestProjectFactory::local()->id))->get();
        $root = Document::query()->findOrFail($document->id)->shareIdentity();
        $configuration = $this->journal->gatewayRevision(FakeShareGateway::settings());
        $journal->shareForADay('Design', $root, $configuration);
        $share = $journal->shareCalled('Design');

        return RouteCall::as(Caller::User)
            ->parameters(['share' => $share->id]);
    }
}

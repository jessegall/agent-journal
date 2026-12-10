<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Sharing;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Http\Pages\Share\ShareAuditPage;
use App\Deprecated\Sharing\Enums\ShareAuditType;
use Inertia\Testing\AssertableInertia;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;
use Tests\Deprecated\Support\Sharing\FakeShareGateway;
use Tests\Deprecated\Support\TestActorFactory;

/**
 * The owner opens a share's audit tab by its own address, and reads older entries without the share again.
 */
#[TestsRoute('GET', 'sharing.share-audit')]
final class SharingPagesControllerShareAuditGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_audit_tab_reads_the_audit_alone(): void
    {
        $this->arrange($this->journal);
        $share = $this->journal->shareCalled('Binder');

        $this->actingAs($this->journal->ownerUser())
            ->get(route('sharing.share-audit', ['share' => $share->id]))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('tab', 'audit')
                ->has('audit')
                ->missing('details')
                ->etc());
    }

    public function test_the_audit_reads_older_entries_without_loading_the_share_again(): void
    {
        $journal = $this->journal->owner()->installProfiles();
        $configuration = $this->journal->gatewayRevision(FakeShareGateway::settings());
        $share = $journal->shareForADay('Binder', TestActorFactory::record('binders.binder', 1), $configuration)
            ->shareCalled('Binder');
        $older = $share->createShareAudit(ShareAuditType::ReadAllowed, ActorReference::system(), null);
        $newer = $share->createShareAudit(ShareAuditType::ReadRefused, ActorReference::system(), null);
        $this->actingAs($journal->ownerUser());

        $this->get(route('sharing.share-audit', ['share' => $share->id]))->assertInertia(
            fn (AssertableInertia $page) => $page->component(ShareAuditPage::COMPONENT)
                ->where('audit.entries.0.id', $newer->id)
                ->etc(),
        );

        $this->get(route('sharing.share-audit', ['share' => $share->id, 'auditAfter' => $newer->id]))->assertInertia(
            fn (AssertableInertia $page) => $page->reloadOnly(
                'audit',
                fn (AssertableInertia $later) => $later->has('audit.entries', 1)
                    ->where('audit.entries.0.id', $older->id)
                    ->missing('target')
                    ->etc(),
            )->etc(),
        );
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->installProfiles();
        $configuration = $this->journal->gatewayRevision(FakeShareGateway::settings());
        $share = $journal->shareForADay('Binder', TestActorFactory::record('binders.binder', 1), $configuration)
            ->shareCalled('Binder');

        return RouteCall::as(Caller::User)->parameters(['share' => $share->id]);
    }

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(...parent::bootedDomains());
    }
}

<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Sharing;

use App\Bus\Contracts\CommandBus;
use App\Bus\RequestKey;
use App\Projects\Dtos\ProjectOwner;
use App\Records\Models\Link;
use App\Sharing\Commands\CreateShare\CreateShareCommand;
use App\Sharing\Commands\RefreshShareScope\RefreshShareScopeCommand;
use App\Sharing\Commands\RetryShare\RetryShareCommand;
use App\Sharing\Commands\SaveSharePreview\SaveSharePreviewCommand;
use App\Sharing\Enums\GatewayOperationType;
use App\Sharing\Enums\ShareAuditType;
use App\Sharing\Enums\ShareStatus;
use App\Sharing\Exceptions\ShareRetryRefused;
use App\Sharing\Models\Share;
use App\Sharing\Models\ShareAudit;
use App\Sharing\Models\ShareGatewayConfiguration;
use App\Sharing\Models\ShareGatewayOperation;
use App\Sharing\Support\SavedSharePreview;
use App\Sharing\Support\Share\ShareDuration;
use App\Sharing\Support\Share\ShareRecordRegistry;
use App\Sharing\Support\ShareProposal;
use App\Sharing\Support\ShareSummary;
use App\Support\Data\RecordIdentity;
use Carbon\CarbonImmutable;
use Tests\Fixtures\Domains\Binders\BinderPublication;
use Tests\Fixtures\Domains\Binders\BindersDomain;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\Support\Sharing\FakeShareGateway;
use Tests\Deprecated\Support\Sharing\RegistersShareDomains;
use Tests\Deprecated\Support\TestActorFactory;
use Tests\Deprecated\Support\TestId;
use Tests\Deprecated\Support\TestProjectFactory;
use Tests\Deprecated\Commands\Sharing\SharingTestCase;

/**
 * A retry of a failed share adds one open request and keeps its deadline; a share that expired, was revoked or is
 * only proposed is refused.
 */
#[TestsCommand(RetryShareCommand::class)]
final class RetryShareTest extends SharingTestCase
{
    use RefreshHookDatabase;
    use RegistersShareDomains;

    private RecordIdentity $root;

    private ShareGatewayConfiguration $configuration;

    private int $keys = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $this->registerShareDomain(BindersDomain::class);
        $this->app->make(ShareRecordRegistry::class)->validateRelations();
        $this->journal->owner();
        $this->app->instance(BinderPublication::class, new BinderPublication());
        $this->configuration = $this->journal->gatewayRevision(FakeShareGateway::settings());
        $this->root = TestActorFactory::record('binders.binder', 1);

        foreach ([
            101,
            102,
        ] as $number) {
            $targetId = TestId::of($number);
            Link::create(
                $this->root->type,
                $this->root->id,
                'binders.sheet',
                $targetId,
                ProjectOwner::global(),
            );
        }
    }

    public function test_a_retry_of_a_failed_share_adds_one_open_request_and_keeps_its_deadline(): void
    {
        $share = $this->share([]);
        $share->status = ShareStatus::Failed;
        $share->save();

        $summary = $this->runOwner(fn (string $key) => new RetryShareCommand($share->id, $key));

        $this->assertSame(ShareStatus::Pending, $summary->status);
        $this->assertSame(2, ShareGatewayOperation::query()->where('type', GatewayOperationType::Open->value)->count());
        $this->assertEquals($share->expires_at, Share::query()->findOrFail($share->id)->expires_at);

        $condition = ShareAudit::query()->get()->contains(
            fn (ShareAudit $audit) => $audit->type === ShareAuditType::Retried,
        );
        $this->assertTrue(
            $condition,
        );
    }

    public function test_a_retry_of_an_expired_a_revoked_or_a_proposed_share_is_refused(): void
    {
        $expired = $this->share([]);
        $this->travel(ShareDuration::STANDARD_MINUTES + 1)->minutes();
        $revoked = $this->share([]);
        $revoked->status = ShareStatus::Revoked;
        $revoked->save();

        $proposal = Share::create(
            $this->root,
            TestProjectFactory::localOwner(),
            CarbonImmutable::now()->addDays(Share::PROPOSAL_DAYS),
            new ShareProposal(TestActorFactory::agentIdentity(5)),
        );

        foreach ([
            $expired,
            $revoked,
            $proposal,
        ] as $share) {
            $this->assertThrows(
                fn () => $this->runOwner(fn (string $key) => new RetryShareCommand($share->id, $key)),
                ShareRetryRefused::class,
            );
        }

        $this->assertSame(2, ShareGatewayOperation::query()->count());
    }

    /**
     * @param  list<string>  $selectedIds
     */
    private function share(array $selectedIds): Share
    {
        $saved = $this->preview($this->root, $selectedIds);

        $summary = $this->runOwner(
            fn (string $key) => new CreateShareCommand(
                $saved->previewId,
                $saved->digest,
                ShareDuration::STANDARD_MINUTES,
                $key,
            ),
        );

        return Share::query()->findOrFail($summary->shareId);
    }

    /**
     * @param  list<string>  $selectedIds
     */
    private function preview(RecordIdentity $root, array $selectedIds): SavedSharePreview
    {
        $this->app->forgetScopedInstances();
        $this->journal->actAsUserId($this->journal->ownerUser()->id);

        return $this->app->make(CommandBus::class)->run(
            new SaveSharePreviewCommand($root, $selectedIds, $this->configuration->id),
        )->get();
    }

    /**
     * Runs an owner command under a new request key.
     *
     * @param  callable(string): (CreateShareCommand|RefreshShareScopeCommand|RetryShareCommand)  $command
     */
    private function runOwner(callable $command): ShareSummary
    {
        $key = sprintf('01JD8X0G9M3QZ6V4K2KEY%05d', ++$this->keys);
        $this->app->forgetScopedInstances();
        $this->journal->actAsUserId($this->journal->ownerUser()->id);
        $this->app->make(RequestKey::class)->set($key);

        return $this->app->make(CommandBus::class)->run($command($key))->get();
    }
}

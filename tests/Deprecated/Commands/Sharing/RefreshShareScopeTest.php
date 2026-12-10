<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Sharing;

use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Bus\RequestKey;
use App\Deprecated\Projects\Dtos\ProjectOwner;
use App\Deprecated\Records\Models\Link;
use App\Deprecated\Sharing\Commands\CreateShare\CreateShareCommand;
use App\Deprecated\Sharing\Commands\RefreshShareScope\RefreshShareScopeCommand;
use App\Deprecated\Sharing\Commands\RetryShare\RetryShareCommand;
use App\Deprecated\Sharing\Commands\SaveSharePreview\SaveSharePreviewCommand;
use App\Deprecated\Sharing\Enums\ShareAuditType;
use App\Deprecated\Sharing\Exceptions\ShareRefreshRefused;
use App\Deprecated\Sharing\Models\Share;
use App\Deprecated\Sharing\Models\ShareAudit;
use App\Deprecated\Sharing\Models\ShareGatewayConfiguration;
use App\Deprecated\Sharing\Models\ShareMember;
use App\Deprecated\Sharing\Support\SavedSharePreview;
use App\Deprecated\Sharing\Support\Share\ShareDuration;
use App\Deprecated\Sharing\Support\Share\ShareRecordRegistry;
use App\Deprecated\Sharing\Support\ShareSummary;
use App\Deprecated\Support\Data\RecordIdentity;
use Tests\Fixtures\Domains\Binders\BinderPublication;
use Tests\Fixtures\Domains\Binders\BindersDomain;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\Support\Sharing\FakeShareGateway;
use Tests\Deprecated\Support\Sharing\RegistersShareDomains;
use Tests\Deprecated\Support\TestActorFactory;
use Tests\Deprecated\Support\TestId;
use Tests\Deprecated\Commands\Sharing\SharingTestCase;

/**
 * A refresh replaces a share's members at the next scope version and keeps its token and deadline; a preview of
 * another root is refused.
 */
#[TestsCommand(RefreshShareScopeCommand::class)]
final class RefreshShareScopeTest extends SharingTestCase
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

    public function test_a_refresh_replaces_the_members_at_the_next_scope_version_and_keeps_token_and_deadline(): void
    {
        $share = $this->share([TestId::of(101)]);
        $saved = $this->preview($this->root, [TestId::of(102)]);

        $summary = $this->runOwner(
            fn (string $key) => new RefreshShareScopeCommand($share->id, $saved->previewId, $saved->digest, $key),
        );

        $refreshed = Share::query()->findOrFail($share->id);

        $this->assertSame($share->id, $summary->shareId);
        $this->assertSame(Share::FIRST_SCOPE_VERSION + 1, $refreshed->scope_version);

        $expected = [[TestId::of(102), Share::FIRST_SCOPE_VERSION + 1]];
        $actual = ShareMember::query()->get()->map(
            fn (ShareMember $member) => [
                $member->target_id,
                $member->scope_version,
            ],
        )->all();
        $this->assertSame(
            $expected,
            $actual,
        );

        $this->assertSame($share->token_digest, $refreshed->token_digest);
        $this->assertSame($share->token_ciphertext, $refreshed->token_ciphertext);
        $this->assertEquals($share->expires_at, $refreshed->expires_at);

        $condition = ShareAudit::query()->get()->contains(
            fn (ShareAudit $audit) => $audit->type === ShareAuditType::ScopeRefreshed,
        );
        $this->assertTrue(
            $condition,
        );
    }

    public function test_a_refresh_from_a_preview_of_another_root_is_refused(): void
    {
        $share = $this->share([TestId::of(101)]);
        $saved = $this->preview(TestActorFactory::record('binders.binder', 2), []);

        $expectedMessage = ShareRefreshRefused::otherRoot($share->id)->getMessage();
        $this->assertThrows(
            fn () => $this->runOwner(
                fn (string $key) => new RefreshShareScopeCommand($share->id, $saved->previewId, $saved->digest, $key),
            ),
            ShareRefreshRefused::class,
            $expectedMessage,
        );

        $this->assertSame(Share::FIRST_SCOPE_VERSION, Share::query()->findOrFail($share->id)->scope_version);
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

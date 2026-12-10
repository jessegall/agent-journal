<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Sharing;

use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Bus\RequestKey;
use App\Deprecated\Projects\Dtos\ProjectOwner;
use App\Deprecated\Records\Models\Link;
use App\Deprecated\Sharing\Commands\CreateShare\CreateShareCommand;
use App\Deprecated\Sharing\Commands\InvalidateLinkApprovals\InvalidateLinkApprovalsCommand;
use App\Deprecated\Sharing\Commands\SaveSharePreview\SaveSharePreviewCommand;
use App\Deprecated\Sharing\Models\ShareGatewayConfiguration;
use App\Deprecated\Sharing\Models\ShareMember;
use App\Deprecated\Sharing\Support\Share\ShareDuration;
use App\Deprecated\Sharing\Support\Share\ShareRecordRegistry;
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
 * A removed link ends the approval of the share members that rested on it, and leaves the others approved.
 */
#[TestsCommand(InvalidateLinkApprovalsCommand::class)]
final class InvalidateLinkApprovalsTest extends SharingTestCase
{
    use RefreshHookDatabase;
    use RegistersShareDomains;

    private const string KEY = '01JD8X0G9M3QZ6V4K2KEY00001';

    private RecordIdentity $root;

    private ShareGatewayConfiguration $configuration;

    protected function setUp(): void
    {
        parent::setUp();

        $this->registerShareDomain(BindersDomain::class);
        $this->app->make(ShareRecordRegistry::class)->validateRelations();
        $this->journal->owner();
        $this->app->instance(BinderPublication::class, new BinderPublication());
        $this->configuration = $this->journal->gatewayRevision(FakeShareGateway::settings());
        $this->root = TestActorFactory::record('binders.binder', 1);

        foreach ([101, 102] as $number) {
            Link::create($this->root->type, $this->root->id, 'binders.sheet', TestId::of($number), ProjectOwner::global());
        }
    }

    public function test_only_the_members_on_the_removed_link_lose_their_approval(): void
    {
        $this->share([TestId::of(101), TestId::of(102)]);
        $removed = ShareMember::query()->where('target_id', TestId::of(101))->sole();

        $this->journal->asSystem(new InvalidateLinkApprovalsCommand($removed->link_id));

        $invalidated = ShareMember::query()->whereNotNull('invalidated_at')->pluck('target_id')->all();
        $this->assertSame([TestId::of(101)], $invalidated);
    }

    /**
     * @param  list<string>  $selectedIds
     */
    private function share(array $selectedIds): void
    {
        $this->journal->actAsUserId($this->journal->ownerUser()->id);
        $preview = new SaveSharePreviewCommand($this->root, $selectedIds, $this->configuration->id);
        $saved = $this->app->make(CommandBus::class)->run($preview)->get();
        $this->app->make(RequestKey::class)->set(self::KEY);
        $creation = new CreateShareCommand($saved->previewId, $saved->digest, ShareDuration::STANDARD_MINUTES, self::KEY);
        $this->app->make(CommandBus::class)->run($creation);
    }
}

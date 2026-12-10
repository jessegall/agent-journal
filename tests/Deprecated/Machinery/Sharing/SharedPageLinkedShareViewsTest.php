<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Sharing;

use App\Deprecated\Projects\Dtos\ProjectOwner;
use App\Deprecated\Records\Models\Link;
use App\Deprecated\Sharing\Commands\ReadShare\ReadShareCommand;
use App\Deprecated\Sharing\Enums\ShareStatus;
use App\Deprecated\Sharing\Models\Share;
use App\Deprecated\Sharing\Models\ShareGatewayConfiguration;
use App\Deprecated\Sharing\Support\Gateways\Data\GatewayConfigurationPin;
use App\Deprecated\Sharing\Support\ReadPermitIssuer;
use App\Deprecated\Sharing\Support\Share\Data\ShareSelectedTarget;
use App\Deprecated\Sharing\Support\Share\ShareGrant;
use App\Deprecated\Sharing\Support\Share\ShareRecordRegistry;
use App\Deprecated\Sharing\Support\Share\ShareToken;
use App\Deprecated\Sharing\Support\SharedPage;
use App\Deprecated\Support\Data\RecordIdentity;
use Carbon\CarbonImmutable;
use Tests\Fixtures\Domains\Binders\BinderPublication;
use Tests\Fixtures\Domains\Binders\BindersDomain;
use Tests\Fixtures\Domains\Binders\BinderShareProvider;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\Sharing\RegistersShareDomains;
use Tests\Deprecated\Support\Sharing\SelectsShareTargets;
use Tests\Deprecated\Support\TestActorFactory;
use Tests\Deprecated\Support\TestId;
use Tests\Deprecated\TestCase;

/**
 * A shared root's linked records read only once approved for the share, and a linked record its owner no longer
 * discloses is refused while its approved sibling still reads.
 */
#[TestsMachinery(SharedPage::class)]
final class SharedPageLinkedShareViewsTest extends TestCase
{
    use CommitsHookRecords;
    use RegistersShareDomains;
    use SelectsShareTargets;

    private const array TABLES = ['share_audits', 'share_members', 'shares', 'share_gateway_configurations', 'links'];

    private const string SHEET = 'binders.sheet';

    private ShareGatewayConfiguration $configuration;

    private RecordIdentity $root;

    protected function setUp(): void
    {
        parent::setUp();

        $this->registerShareDomain(BindersDomain::class);
        $this->app->make(ShareRecordRegistry::class)->validateRelations();
        $this->app->instance(BinderPublication::class, new BinderPublication());
        $this->journal->owner();
        $this->configuration = $this->journal->gatewayRevision(
            new GatewayConfigurationPin('press', '1.0.0', 'example.test', 'https://share.example.test', 8100, []),
        );
        $this->root = TestActorFactory::record('binders.binder', 1);
    }

    public function test_a_linked_record_reads_once_it_is_approved_and_an_unapproved_step_is_refused(): void
    {
        $sheet = $this->linkedSheet(TestId::of(101));
        $token = $this->activeShare();
        $step = "records/{$sheet->record->type}/{$sheet->record->id}";

        $this->assertFalse($this->read($token, $step)->isAllowed);

        $this->approve($sheet);
        $linked = $this->read($token, $step);

        $this->assertSame([$sheet->record->id], array_map(fn ($item) => $item->id, $this->read($token)->linked));
        $this->assertTrue($linked->isAllowed);
        $this->assertStringEndsWith($sheet->record->id, $linked->title);
    }

    public function test_a_linked_record_no_longer_disclosed_is_refused_while_its_sibling_still_reads(): void
    {
        $sibling = $this->linkedSheet(TestId::of(102));
        $cancelled = $this->linkedSheet(BinderShareProvider::INELIGIBLE_ID);
        $token = $this->activeShare();
        $this->approve($sibling);
        $this->approve($cancelled);

        $refused = $this->read($token, "records/{$cancelled->record->type}/{$cancelled->record->id}");

        $this->assertFalse($refused->isAllowed);
        $this->assertSame('', $refused->body);
        $this->assertSame([$sibling->record->id], array_map(fn ($item) => $item->id, $this->read($token)->linked));
        $this->assertTrue($this->read($token, "records/{$sibling->record->type}/{$sibling->record->id}")->isAllowed);
    }

    private function linkedSheet(string $id): ShareSelectedTarget
    {
        $link = Link::create($this->root->type, $this->root->id, self::SHEET, $id, ProjectOwner::global());

        return new ShareSelectedTarget(new RecordIdentity(self::SHEET, $id), $link->id, '1');
    }

    private function approve(ShareSelectedTarget $target): void
    {
        Share::query()->sole()->createShareMembers($this->selected($this->configuration, $this->root, $target));
    }

    private function activeShare(): string
    {
        $token = ShareToken::generate();
        $share = Share::create(
            $this->root,
            ProjectOwner::global(),
            CarbonImmutable::now()->addDay(),
            new ShareGrant(
                $this->journal->ownerUser()->id,
                $this->configuration->id,
                $this->configuration->configuration_version,
                $token,
            ),
        );
        $share->status = ShareStatus::Active;
        $share->save();

        return $token->token;
    }

    private function read(string $token, string $path = ''): SharedPage
    {
        $permit = $this->app->make(ReadPermitIssuer::class)->issue($token);

        return $this->journal->asSystem(
            new ReadShareCommand($permit->reference, $path, null, false),
            'share read',
        )->get();
    }
}

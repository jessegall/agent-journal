<?php

declare(strict_types=1);

namespace Tests\Commands\Sharing;

use App\Bus\Contracts\CommandBus;
use App\Bus\Exceptions\CommandNotRegistered;
use App\Projects\Dtos\ProjectOwner;
use App\Records\Exceptions\RecordUnavailable;
use App\Records\Models\Link;
use App\Sharing\Commands\SaveSharePreview\SaveSharePreviewCommand;
use App\Sharing\Exceptions\ShareGatewayUnavailable;
use App\Sharing\Exceptions\SharePreviewRefused;
use App\Sharing\Exceptions\UnknownShareRecordType;
use App\Sharing\Models\ShareGatewayConfiguration;
use App\Sharing\Models\SharePreview;
use App\Sharing\Support\Gateways\Data\GatewayConfigurationPin;
use App\Sharing\Support\SavedSharePreview;
use App\Sharing\Support\Share\Data\ShareSelectedTarget;
use App\Sharing\Support\Share\ShareCandidateReader;
use App\Sharing\Support\Share\ShareRecordRegistry;
use App\Support\Data\RecordIdentity;
use Tests\Fixtures\Domains\Binders\BinderPublication;
use Tests\Fixtures\Domains\Binders\BindersDomain;
use Tests\Fixtures\Domains\Binders\BinderShareProvider;
use Tests\Support\CommitsHookRecords;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\Sharing\RegistersShareDomains;
use Tests\Support\TestActorFactory;
use Tests\Support\TestId;

/**
 * The owner saves a preview of a root with some of its linked candidates and gets a digest; anyone else is refused,
 * and the preview is consumed once, only while its selection still shows the same links and published versions.
 */
#[TestsCommand(SaveSharePreviewCommand::class)]
final class SaveSharePreviewTest extends SharingTestCase
{
    use CommitsHookRecords;
    use RegistersShareDomains;

    private RecordIdentity $root;

    private ShareGatewayConfiguration $configuration;

    private BinderPublication $publications;

    private const array TABLES = [
        'links',
        'comments',
        'number_groups',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->registerShareDomain(BindersDomain::class);
        $this->app->make(ShareRecordRegistry::class)->checkRelations();
        $this->journal->owner();
        $this->publications = new BinderPublication();
        $this->app->instance(BinderPublication::class, $this->publications);

        $this->configuration = $this->journal->gatewayRevision(
            new GatewayConfigurationPin('press', '1.0.0', 'example.test', 'https://share.example.test', 8100, []),
        );

        $this->root = TestActorFactory::record('binders.binder', 1);

        foreach ([
            101,
            102,
            103,
        ] as $number) {
            Link::create(
                $this->root->type,
                $this->root->id,
                'binders.sheet',
                TestId::of($number),
                ProjectOwner::global(),
            );
        }
    }

    public function test_the_owner_saves_a_preview_of_two_of_three_candidates_with_its_digest(): void
    {
        $saved = $this->save([TestId::of(101), TestId::of(103)]);

        $preview = SharePreview::query()->findOrFail($saved->previewId);

        $this->assertCount(3, $saved->candidates->linked);
        $this->assertSame($preview->checksum, $saved->digest);

        $this->assertSame(
            [TestId::of(101), TestId::of(103)],
            array_map(fn (ShareSelectedTarget $target) => $target->record->id, $preview->selection->items()),
        );

        $this->assertSame($this->configuration->configuration_version, $preview->configuration_version);
    }

    public function test_an_unregistered_or_hidden_root_fails_closed(): void
    {
        $this->journal->actAsUserId($this->journal->ownerUser()->id);
        $bus = $this->app->make(CommandBus::class);
        $unknown = new SaveSharePreviewCommand(TestActorFactory::record('binders.unknown', 1), [], $this->configuration->id);
        $hiddenRoot = new RecordIdentity('binders.binder', BinderShareProvider::HIDDEN_ROOT_ID);
        $hidden = new SaveSharePreviewCommand($hiddenRoot, [], $this->configuration->id);

        $this->assertThrows(fn () => $bus->run($unknown), UnknownShareRecordType::class);
        $this->assertThrows(fn () => $bus->run($hidden), RecordUnavailable::class);
    }

    public function test_a_user_who_is_not_the_owner_is_refused(): void
    {
        $this->journal->user('Guest')->admitInboxMember('Guest')->actAsInboxMember('Guest');

        $this->expectException(CommandNotRegistered::class);

        $this->app->make(CommandBus::class)->run(
            new SaveSharePreviewCommand($this->root, [], $this->configuration->id),
        );
    }

    public function test_without_a_default_gateway_a_preview_names_one(): void
    {
        $this->journal->actAsUserId($this->journal->ownerUser()->id);

        $this->expectExceptionObject(ShareGatewayUnavailable::noDefault());

        $this->app->make(CommandBus::class)->run(new SaveSharePreviewCommand($this->root, []));
    }

    public function test_a_preview_is_consumed_once_while_its_selection_is_unchanged(): void
    {
        $saved = $this->save([TestId::of(101)]);
        $preview = SharePreview::query()->findOrFail($saved->previewId);

        $this->assertCount(
            1,
            $preview->consumeFor($this->journal->ownerUser()->id, $saved->digest, $this->current(), $this->configuration),
        );

        $this->assertThrows(
            fn () => $preview->consumeFor($this->journal->ownerUser()->id, $saved->digest, $this->current(), $this->configuration),
            SharePreviewRefused::class,
            SharePreviewRefused::consumed($saved->previewId)->getMessage(),
        );
    }

    public function test_a_changed_publication_version_a_wrong_digest_and_another_owner_are_refused(): void
    {
        $saved = $this->save([TestId::of(101), TestId::of(102)]);

        $preview = SharePreview::query()->findOrFail($saved->previewId);

        $this->assertThrows(
            fn () => $preview->consumeFor(TestId::of(8), $saved->digest, $this->current(), $this->configuration),
            SharePreviewRefused::class,
            SharePreviewRefused::foreign($saved->previewId)->getMessage(),
        );

        $this->assertThrows(
            fn () => $preview->consumeFor($this->journal->ownerUser()->id, str_repeat('0', 64), $this->current(), $this->configuration),
            SharePreviewRefused::class,
            SharePreviewRefused::changed($saved->previewId)->getMessage(),
        );

        $this->publications->publish(TestId::of(102), '2');

        $this->assertThrows(
            fn () => $preview->consumeFor($this->journal->ownerUser()->id, $saved->digest, $this->current(), $this->configuration),
            SharePreviewRefused::class,
            SharePreviewRefused::changed($saved->previewId)->getMessage(),
        );
    }

    /**
     * @param  list<string>  $selectedIds
     */
    private function save(array $selectedIds): SavedSharePreview
    {
        $this->journal->actAsUserId($this->journal->ownerUser()->id);

        return $this->app->make(CommandBus::class)->run(
            new SaveSharePreviewCommand($this->root, $selectedIds, $this->configuration->id),
        )->get();
    }

    /**
     * The candidates the root has now, as a fresh preview finds them.
     */
    private function current(): ShareCandidateReader
    {
        return $this->save([])->candidates;
    }
}
